<?php

namespace App\Core;

class Auth
{
    public static function check()
    {
        return !empty($_SESSION['auth_user_id']);
    }

    public static function user()
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id'           => $_SESSION['auth_user_id'],
            'username'     => $_SESSION['auth_username'] ?? 'admin',
            'display_name' => $_SESSION['auth_display_name'] ?? 'Administrator',
            'email'        => $_SESSION['auth_email'] ?? '',
        ];
    }

    public static function currentUserRecord()
    {
        if (!self::check()) {
            return null;
        }
        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_SESSION['auth_user_id']]);
        return $stmt->fetch() ?: null;
    }

    public static function requireAdmin()
    {
        if (!self::check()) {
            if (is_ajax_request()) {
                json_response(['success' => false, 'message' => 'Authentication required.'], 401);
            }
            set_flash('error', 'Please sign in to access Certificate Studio Admin.');
            redirect('login');
        }
    }

    public static function attempt($username, $password)
    {
        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([trim((string)$username)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify((string)$password, $user['password_hash'])) {
            return false;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['auth_user_id'] = (int)$user['id'];
        $_SESSION['auth_username'] = $user['username'];
        $_SESSION['auth_display_name'] = $user['display_name'];
        $_SESSION['auth_email'] = (string)($user['email'] ?? '');
        return true;
    }

    public static function logout()
    {
        unset($_SESSION['auth_user_id'], $_SESSION['auth_username'], $_SESSION['auth_display_name'], $_SESSION['auth_email']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function changePassword($currentPassword, $newPassword)
    {
        $user = self::user();
        if (!$user) {
            return ['success' => false, 'error' => 'Not authenticated.'];
        }

        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify((string)$currentPassword, $row['password_hash'])) {
            return ['success' => false, 'error' => 'Current password is incorrect.'];
        }

        if (strlen((string)$newPassword) < 6) {
            return ['success' => false, 'error' => 'New password must be at least 6 characters.'];
        }

        $up = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?");
        $up->execute([
            password_hash((string)$newPassword, PASSWORD_DEFAULT),
            date('Y-m-d H:i:s'),
            $user['id'],
        ]);

        return ['success' => true];
    }

    public static function updateEmail($email)
    {
        $user = self::user();
        if (!$user) {
            return ['success' => false, 'error' => 'Not authenticated.'];
        }

        $clean = strtolower(trim((string)$email));
        if ($clean !== '' && !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Please enter a valid Gmail or email address.'];
        }

        $pdo = Database::get();
        $up = $pdo->prepare("UPDATE users SET email = ?, updated_at = ? WHERE id = ?");
        $up->execute([$clean, date('Y-m-d H:i:s'), (int)$user['id']]);
        $_SESSION['auth_email'] = $clean;

        return ['success' => true, 'email' => $clean];
    }

    public static function resetPasswordByUserId($userId, $newPassword)
    {
        if (strlen((string)$newPassword) < 6) {
            return ['success' => false, 'error' => 'New password must be at least 6 characters.'];
        }

        $pdo = Database::get();
        $up = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?");
        $up->execute([
            password_hash((string)$newPassword, PASSWORD_DEFAULT),
            date('Y-m-d H:i:s'),
            (int)$userId,
        ]);

        return ['success' => true];
    }
}
