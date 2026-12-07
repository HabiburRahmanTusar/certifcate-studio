<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Libraries\Mailer;

class AuthController
{
    public function loginForm()
    {
        if (Auth::check()) {
            redirect('admin');
        }
        $settings = Database::getSettings();
        echo view('admin/login', [
            'metaTitle' => 'Admin Sign In — ' . ($settings['org_name'] ?? 'Certificate Studio'),
            'settings'  => $settings,
            'error'     => get_flash('error'),
            'success'   => get_flash('success'),
        ]);
    }

    public function login()
    {
        require_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            set_flash('error', 'Username and password are required.');
            redirect('login');
        }

        if (Auth::attempt($username, $password)) {
            redirect('admin');
        }

        set_flash('error', 'Invalid username or password.');
        redirect('login');
    }

    public function logout()
    {
        require_csrf();
        Auth::logout();
        set_flash('success', 'You have been signed out.');
        redirect('login');
    }

    public function passwordForm()
    {
        Auth::requireAdmin();
        $account = Auth::currentUserRecord();
        $settings = Database::getSettings();
        $content = view('admin/password', [
            'account'  => $account,
            'settings' => $settings,
            'error'    => get_flash('error'),
            'success'  => get_flash('success'),
        ]);
        echo view('layouts/admin', [
            'metaTitle'   => 'Change Password — Certificate Studio',
            'activeNav'   => 'password',
            'content'     => $content,
        ]);
    }

    public function updateRecoveryEmail()
    {
        Auth::requireAdmin();
        require_csrf();

        $email = trim((string)($_POST['email'] ?? ''));
        $res = Auth::updateEmail($email);
        if (empty($res['success'])) {
            set_flash('error', $res['error'] ?? 'Could not update recovery Gmail.');
            redirect('admin/password');
        }

        if ($email === '') {
            set_flash('success', 'Recovery email cleared.');
        } else {
            set_flash('success', 'Recovery Gmail updated to ' . $email . '.');
        }
        redirect('admin/password');
    }

    public function updatePassword()
    {
        Auth::requireAdmin();
        require_csrf();

        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($new !== $confirm) {
            set_flash('error', 'New password and confirmation do not match.');
            redirect('admin/password');
        }

        $res = Auth::changePassword($current, $new);
        if (empty($res['success'])) {
            set_flash('error', $res['error'] ?? 'Could not update password.');
            redirect('admin/password');
        }

        set_flash('success', 'Password updated successfully.');
        redirect('admin/password');
    }

    public function forgotForm()
    {
        if (Auth::check()) {
            redirect('admin');
        }
        $settings = Database::getSettings();
        $smtpConfigured = (trim((string)($settings['smtp_host'] ?? '')) !== '');
        echo view('admin/forgot-password', [
            'metaTitle'      => 'Forgot Password — ' . ($settings['org_name'] ?? 'Certificate Studio'),
            'settings'       => $settings,
            'smtpConfigured' => $smtpConfigured,
            'error'          => get_flash('error'),
            'success'        => get_flash('success'),
        ]);
    }

    public function sendReset()
    {
        require_csrf();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Please enter a valid Gmail address.');
            redirect('forgot-password');
        }

        $settings = Database::getSettings();
        if (trim((string)($settings['smtp_host'] ?? '')) === '') {
            set_flash('error', 'Gmail SMTP is not configured yet. Sign in and configure Gmail SMTP under Admin → Settings first.');
            redirect('forgot-password');
        }

        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(TRIM(email)) = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $smtpUser = strtolower(trim((string)($settings['smtp_username'] ?? '')));
            $orgEmail = strtolower(trim((string)($settings['org_email'] ?? '')));
            if ($email === $smtpUser || $email === $orgEmail) {
                $primary = $pdo->query("SELECT * FROM users ORDER BY id ASC LIMIT 1")->fetch();
                if ($primary && trim((string)($primary['email'] ?? '')) === '') {
                    $user = $primary;
                }
            }
        }

        if (!$user) {
            set_flash('success', 'If that Gmail address is linked to an admin account, a reset link and 6-digit code have been sent.');
            redirect('reset-password?email=' . rawurlencode($email));
        }

        $recentCutoff = date('Y-m-d H:i:s', time() - 60);
        $rateStmt = $pdo->prepare("SELECT id FROM password_resets WHERE user_id = ? AND used_at IS NULL AND created_at >= ? LIMIT 1");
        $rateStmt->execute([(int)$user['id'], $recentCutoff]);
        if ($rateStmt->fetch()) {
            set_flash('error', 'Please wait 1 minute before requesting another reset code.');
            redirect('forgot-password');
        }

        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + 900);

        $invStmt = $pdo->prepare("UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL");
        $invStmt->execute([$now, (int)$user['id']]);

        $token = bin2hex(random_bytes(32));
        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $tokenHash = hash('sha256', $token);
        $codeHash = password_hash($otp, PASSWORD_DEFAULT);

        $ins = $pdo->prepare("
            INSERT INTO password_resets (user_id, email, token_hash, code_hash, expires_at, used_at, created_at)
            VALUES (?, ?, ?, ?, ?, NULL, ?)
        ");
        $ins->execute([(int)$user['id'], $email, $tokenHash, $codeHash, $expiresAt, $now]);
        $resetId = (int)$pdo->lastInsertId();

        $resetUrl = base_url('reset-password?token=' . rawurlencode($token));
        $res = Mailer::sendPasswordReset($email, $user['username'], $resetUrl, $otp, $settings);

        if (!empty($res['success'])) {
            set_flash('success', "Reset link and 6-digit code sent to {$email}. Check your Gmail inbox (valid for 15 minutes).");
            redirect('reset-password?email=' . rawurlencode($email));
        }

        $delStmt = $pdo->prepare("DELETE FROM password_resets WHERE id = ?");
        $delStmt->execute([$resetId]);
        set_flash('error', 'Could not send Gmail reset email: ' . ($res['error'] ?? 'SMTP error.'));
        redirect('forgot-password');
    }

    public function resetForm()
    {
        if (Auth::check()) {
            redirect('admin');
        }
        $settings = Database::getSettings();
        $token = trim((string)($_GET['token'] ?? ''));
        $email = trim((string)($_GET['email'] ?? ''));
        $tokenValid = false;

        if ($token !== '') {
            $pdo = Database::get();
            $stmt = $pdo->prepare("SELECT id, email FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1");
            $stmt->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
            $row = $stmt->fetch();
            if ($row) {
                $tokenValid = true;
                if ($email === '') {
                    $email = (string)$row['email'];
                }
            }
        }

        echo view('admin/reset-password', [
            'metaTitle'  => 'Reset Password — ' . ($settings['org_name'] ?? 'Certificate Studio'),
            'settings'   => $settings,
            'token'      => $token,
            'tokenValid' => $tokenValid,
            'email'      => $email,
            'error'      => get_flash('error'),
            'success'    => get_flash('success'),
        ]);
    }

    public function resetPassword()
    {
        require_csrf();
        $token   = trim((string)($_POST['token'] ?? ''));
        $email   = strtolower(trim((string)($_POST['email'] ?? '')));
        $code    = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $backUrl = $token !== ''
            ? ('reset-password?token=' . rawurlencode($token))
            : ('reset-password' . ($email !== '' ? '?email=' . rawurlencode($email) : ''));

        if (strlen($new) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
            redirect($backUrl);
        }
        if ($new !== $confirm) {
            set_flash('error', 'New password and confirmation do not match.');
            redirect($backUrl);
        }

        $pdo = Database::get();
        $now = date('Y-m-d H:i:s');
        $resetRow = null;

        if ($token !== '') {
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ? LIMIT 1");
            $stmt->execute([hash('sha256', $token), $now]);
            $resetRow = $stmt->fetch();
        } else {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($code) !== 6) {
                set_flash('error', 'Enter your Gmail address and the 6-digit verification code.');
                redirect($backUrl);
            }
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE LOWER(email) = ? AND used_at IS NULL AND expires_at >= ? ORDER BY id DESC LIMIT 5");
            $stmt->execute([$email, $now]);
            $candidates = $stmt->fetchAll();
            foreach ($candidates as $cand) {
                if (password_verify($code, $cand['code_hash'])) {
                    $resetRow = $cand;
                    break;
                }
            }
        }

        if (!$resetRow) {
            set_flash('error', 'Invalid or expired reset link / verification code.');
            redirect($backUrl);
        }

        $res = Auth::resetPasswordByUserId((int)$resetRow['user_id'], $new);
        if (empty($res['success'])) {
            set_flash('error', $res['error'] ?? 'Could not reset password.');
            redirect($backUrl);
        }

        $mark = $pdo->prepare("UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL");
        $mark->execute([$now, (int)$resetRow['user_id']]);

        set_flash('success', 'Your password has been reset successfully. Sign in with your new password.');
        redirect('login');
    }
}
