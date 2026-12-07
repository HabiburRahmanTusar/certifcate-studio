<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Libraries\Mailer;

class SettingsController
{
    public function index()
    {
        Auth::requireAdmin();
        $settings = Database::getSettings();
        $userRecord = Auth::currentUserRecord();

        $content = view('admin/settings', [
            'settings'   => $settings,
            'adminEmail' => (string)($userRecord['email'] ?? ''),
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Global & SMTP Settings — Certificate Studio',
            'activeNav' => 'settings',
            'content'   => $content,
        ]);
    }

    public function save()
    {
        Auth::requireAdmin();
        require_csrf();
        $current = Database::getSettings();

        $newSmtpPass = (string)($_POST['smtp_password'] ?? '');
        $pairs = [
            'org_name'              => trim((string)($_POST['org_name'] ?? 'Certificate Studio')),
            'org_email'             => trim((string)($_POST['org_email'] ?? '')),
            'org_website'           => trim((string)($_POST['org_website'] ?? '')),
            'smtp_host'             => trim((string)($_POST['smtp_host'] ?? '')),
            'smtp_port'             => (string)max(1, (int)($_POST['smtp_port'] ?? 587)),
            'smtp_encryption'       => in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls',
            'smtp_username'         => trim((string)($_POST['smtp_username'] ?? '')),
            'smtp_password'         => $newSmtpPass !== '' ? $newSmtpPass : ($current['smtp_password'] ?? ''),
            'mail_from_email'       => trim((string)($_POST['mail_from_email'] ?? '')),
            'mail_from_name'        => trim((string)($_POST['mail_from_name'] ?? '')),
            'default_email_subject' => trim((string)($_POST['default_email_subject'] ?? '')),
            'default_email_body'    => trim((string)($_POST['default_email_body'] ?? '')),
        ];

        Database::saveSettings($pairs);

        if (isset($_POST['admin_recovery_email'])) {
            $recEmail = trim((string)$_POST['admin_recovery_email']);
            if ($recEmail === '' || filter_var($recEmail, FILTER_VALIDATE_EMAIL)) {
                Auth::updateEmail($recEmail);
            } else {
                set_flash('error', 'Settings saved, but the Admin Recovery Gmail address was invalid.');
                redirect('admin/settings');
            }
        }

        set_flash('success', 'Settings saved successfully.');
        redirect('admin/settings');
    }

    public function testMail()
    {
        Auth::requireAdmin();
        require_csrf();
        $to = trim((string)($_POST['test_email'] ?? ''));
        $settings = Database::getSettings();
        $res = Mailer::sendTestEmail($to, $settings);

        if (!empty($res['success'])) {
            set_flash('success', "Test email sent successfully to {$to}.");
        } else {
            set_flash('error', 'Test email failed: ' . ($res['error'] ?? 'Unknown error.'));
        }
        redirect('admin/settings#smtp-test');
    }
}
