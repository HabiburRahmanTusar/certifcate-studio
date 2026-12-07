<?php

namespace App\Libraries;

class Mailer
{
    /**
     * Send a certificate PDF to a participant using configured SMTP or PHP mail().
     *
     * @param array $program
     * @param array $participant
     * @param string $pdfBytes
     * @param string $pdfFilename
     * @param array $settings
     * @param string $verifyUrl
     * @return array
     */
    public static function sendCertificate(
        array $program,
        array $participant,
        $pdfBytes,
        $pdfFilename,
        array $settings,
        $verifyUrl
    ) {
        $toEmail = self::sanitizeHeader((string)($participant['email'] ?? ''));
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid participant email address.', 'method' => 'none'];
        }

        if ($pdfBytes === '' || strpos($pdfBytes, '%PDF-') !== 0) {
            return ['success' => false, 'error' => 'Generated PDF payload is invalid.', 'method' => 'none'];
        }

        $subjectTpl = trim((string)($program['email_subject'] ?? ''));
        if ($subjectTpl === '') {
            $subjectTpl = trim((string)($settings['default_email_subject'] ?? 'Your Certificate — {{program}} (SL: {{sl}})'));
        }

        $bodyTpl = trim((string)($program['email_body'] ?? ''));
        if ($bodyTpl === '') {
            $bodyTpl = trim((string)($settings['default_email_body'] ?? "Dear {{name}},\n\nPlease find your certificate attached.\nSerial: {{sl}}\nVerify: {{verify_url}}"));
        }

        $displayName = trim((string)($participant['certificate_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string)($participant['full_name'] ?? 'Participant'));
        }
        $slCode = trim((string)($participant['sl_code'] ?? ''));
        $organizer = trim((string)($program['organizer_name'] ?? ($settings['org_name'] ?? 'Certificate Studio')));

        $vars = [
            '{{name}}'         => $displayName,
            '{{program}}'      => trim((string)($program['name'] ?? '')),
            '{{sl}}'           => $slCode,
            '{{verify_url}}'   => $verifyUrl,
            '{{organizer}}'    => $organizer,
            '{{date}}'         => trim((string)($program['event_date'] ?? '')),
            '{{venue}}'        => trim((string)($program['venue'] ?? '')),
            '{{organization}}' => trim((string)($participant['organization'] ?? '')),
            '{{role}}'         => trim((string)($participant['role'] ?? 'Participant')),
        ];

        $subject = str_replace(array_keys($vars), array_values($vars), $subjectTpl);
        $plainBody = str_replace(array_keys($vars), array_values($vars), $bodyTpl);

        $htmlBody = self::buildHtmlEmail($displayName, $program, $slCode, $verifyUrl, $plainBody, $organizer);

        return self::dispatchEmail($toEmail, $subject, $plainBody, $htmlBody, $settings, $pdfBytes, $pdfFilename);
    }

    /**
     * Send a test email to verify SMTP configuration.
     */
    public static function sendTestEmail($toEmail, array $settings)
    {
        $toEmail = self::sanitizeHeader((string)$toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Please enter a valid recipient email address.'];
        }

        $orgName = trim((string)($settings['org_name'] ?? 'Certificate Studio'));
        $subject = 'SMTP Test Email — ' . $orgName;
        $plain = "Hello,\n\nThis is a test email from {$orgName} confirming your email settings are working properly.\n\nSent at: " . date('Y-m-d H:i:s');
        $html = '<div style="font-family:Arial,sans-serif;padding:24px;background:#f8fafc;">'
            . '<div style="max-width:540px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:24px;">'
            . '<h2 style="margin:0 0 12px;color:#192244;">SMTP Configuration Verified</h2>'
            . '<p style="color:#334155;font-size:14px;line-height:1.6;">This is a test message from <strong>' . htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8') . '</strong> confirming outgoing email delivery is working.</p>'
            . '<p style="color:#64748b;font-size:12px;">Timestamp: ' . date('Y-m-d H:i:s') . '</p>'
            . '</div></div>';

        return self::dispatchEmail($toEmail, $subject, $plain, $html, $settings, null, null);
    }

    /**
     * Send a password reset link and 6-digit OTP code via configured Gmail/SMTP.
     */
    public static function sendPasswordReset($toEmail, $username, $resetUrl, $otpCode, array $settings)
    {
        $toEmail = self::sanitizeHeader((string)$toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Please enter a valid Gmail address.', 'method' => 'none'];
        }

        if (trim((string)($settings['smtp_host'] ?? '')) === '') {
            return [
                'success' => false,
                'error'   => 'Gmail SMTP is not configured yet. Please configure Gmail SMTP in Admin → Settings.',
                'method'  => 'none',
            ];
        }

        $orgName = trim((string)($settings['org_name'] ?? 'Certificate Studio'));
        $escOrg  = htmlspecialchars($orgName, ENT_QUOTES, 'UTF-8');
        $escUser = htmlspecialchars((string)$username, ENT_QUOTES, 'UTF-8');
        $escOtp  = htmlspecialchars((string)$otpCode, ENT_QUOTES, 'UTF-8');
        $escUrl  = htmlspecialchars((string)$resetUrl, ENT_QUOTES, 'UTF-8');

        $subject = 'Password Reset Code — ' . $orgName;
        $plain = "Hello {$username},\n\n"
            . "We received a request to reset your admin password for {$orgName}.\n\n"
            . "6-Digit Verification Code: {$otpCode}\n"
            . "Direct Reset Link: {$resetUrl}\n\n"
            . "This code and link expire in 15 minutes. If you did not request this, you can safely ignore this email.\n";

        $html = '<!DOCTYPE html><html><body style="font-family:Arial,Helvetica,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a;">'
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">'
            . '<div style="background:#192244;color:#ffffff;padding:20px 24px;">'
            . '<p style="margin:0;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#34d399;font-weight:700;">Account Security</p>'
            . "<h1 style=\"margin:6px 0 0;font-size:18px;font-weight:700;\">{$escOrg} Password Reset</h1>"
            . '</div>'
            . '<div style="padding:24px;font-size:14px;line-height:1.6;color:#1e293b;">'
            . "<p style=\"margin-top:0;\">Hello <strong>{$escUser}</strong>,</p>"
            . '<p>Use the 6-digit verification code below or click the reset button to set a new admin password:</p>'
            . '<div style="margin:20px 0;padding:16px;background:#f8fafc;border:1px dashed #94a3b8;border-radius:10px;text-align:center;">'
            . '<div style="font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#64748b;font-weight:700;">6-Digit Verification Code</div>'
            . "<div style=\"margin-top:6px;font-size:28px;font-weight:800;letter-spacing:6px;font-family:monospace;color:#192244;\">{$escOtp}</div>"
            . '</div>'
            . '<div style="margin:22px 0;text-align:center;">'
            . "<a href=\"{$escUrl}\" style=\"display:inline-block;padding:12px 24px;background:#059669;color:#ffffff;text-decoration:none;font-weight:700;border-radius:8px;font-size:14px;\">Reset Password</a>"
            . '</div>'
            . "<p style=\"font-size:12px;color:#64748b;\">Or copy this link into your browser:<br><a href=\"{$escUrl}\" style=\"color:#2563eb;word-break:break-all;\">{$escUrl}</a></p>"
            . '<p style="margin-bottom:0;font-size:12px;color:#64748b;">This reset link and code expire in <strong>15 minutes</strong>. If you did not request a password reset, please ignore this email.</p>'
            . '</div></div></body></html>';

        return self::dispatchEmail($toEmail, $subject, $plain, $html, $settings, null, null);
    }

    protected static function buildHtmlEmail($participantName, array $program, $slCode, $verifyUrl, $plainBody, $organizer)
    {
        $escProgram = htmlspecialchars((string)($program['name'] ?? 'Program'), ENT_QUOTES, 'UTF-8');
        $escSl = htmlspecialchars($slCode, ENT_QUOTES, 'UTF-8');
        $escVerify = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
        $escOrg = htmlspecialchars($organizer, ENT_QUOTES, 'UTF-8');
        $escMsg = nl2br(htmlspecialchars($plainBody, ENT_QUOTES, 'UTF-8'));

        return '<!DOCTYPE html><html><body style="font-family:Arial,Helvetica,sans-serif;background:#f8fafc;margin:0;padding:24px;color:#0f172a;">'
            . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#192244;color:#ffffff;padding:20px 24px;">'
            . '<p style="margin:0;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#34d399;font-weight:700;">Official Certificate</p>'
            . "<h1 style=\"margin:6px 0 0;font-size:19px;font-weight:700;\">{$escProgram}</h1>"
            . '</div>'
            . '<div style="padding:24px;font-size:14px;line-height:1.6;color:#1e293b;">'
            . "<div style=\"margin-bottom:16px;\">{$escMsg}</div>"
            . '<div style="margin:18px 0;padding:12px 16px;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;">'
            . "<div><strong>Serial Number:</strong> <span style=\"font-family:monospace;\">{$escSl}</span></div>"
            . "<div style=\"margin-top:6px;font-size:12px;\"><strong>Verify Online:</strong> <a href=\"{$escVerify}\" style=\"color:#2563eb;\">{$escVerify}</a></div>"
            . '</div>'
            . "<p style=\"margin-bottom:0;color:#64748b;font-size:12px;\">Issued by <strong>{$escOrg}</strong></p>"
            . '</div></div></body></html>';
    }

    protected static function dispatchEmail($toEmail, $subject, $plainBody, $htmlBody, array $settings, $pdfBytes = null, $pdfFilename = null)
    {
        $fromEmail = self::sanitizeHeader((string)($settings['mail_from_email'] ?? ''));
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fallback = self::sanitizeHeader((string)($settings['org_email'] ?? ''));
            $fromEmail = filter_var($fallback, FILTER_VALIDATE_EMAIL) ? $fallback : 'noreply@localhost.localdomain';
        }
        $fromName = self::sanitizeHeader((string)($settings['mail_from_name'] ?? ($settings['org_name'] ?? 'Certificate Studio')));
        if ($fromName === '') {
            $fromName = 'Certificate Studio';
        }

        $encodedSubject = self::encodeHeader($subject);
        $fromHeader = self::encodeHeader($fromName) . " <{$fromEmail}>";

        $mixedBoundary = '==CS_MIXED_' . bin2hex(random_bytes(8));
        $altBoundary   = '==CS_ALT_' . bin2hex(random_bytes(8));

        $altPart = "--{$altBoundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $plainBody . "\r\n\r\n"
            . "--{$altBoundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $htmlBody . "\r\n\r\n"
            . "--{$altBoundary}--\r\n";

        if ($pdfBytes !== null && $pdfFilename !== null) {
            $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $pdfFilename);
            if ($safeName === '' || substr(strtolower($safeName), -4) !== '.pdf') {
                $safeName = 'certificate.pdf';
            }
            $contentTypeHeader = "Content-Type: multipart/mixed; boundary=\"{$mixedBoundary}\"";
            $mimeBody = "--{$mixedBoundary}\r\n"
                . "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"\r\n\r\n"
                . $altPart . "\r\n"
                . "--{$mixedBoundary}\r\n"
                . "Content-Type: application/pdf; name=\"{$safeName}\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename=\"{$safeName}\"\r\n\r\n"
                . chunk_split(base64_encode($pdfBytes), 76, "\r\n")
                . "--{$mixedBoundary}--\r\n";
        } else {
            $contentTypeHeader = "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"";
            $mimeBody = $altPart;
        }

        $commonHeaders = [
            "From: {$fromHeader}",
            "Reply-To: {$fromEmail}",
            'MIME-Version: 1.0',
            $contentTypeHeader,
        ];

        $smtpHost = trim((string)($settings['smtp_host'] ?? ''));
        if ($smtpHost !== '') {
            $hostHeader = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
            $smtpHeaders = array_merge([
                'Date: ' . date('r'),
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $hostHeader . '>',
            ], $commonHeaders);

            return self::sendViaSmtp(
                $smtpHost,
                (int)($settings['smtp_port'] ?? 587),
                strtolower(trim((string)($settings['smtp_encryption'] ?? 'tls'))),
                trim((string)($settings['smtp_username'] ?? '')),
                (string)($settings['smtp_password'] ?? ''),
                $fromEmail,
                $toEmail,
                implode("\r\n", $smtpHeaders) . "\r\n\r\n" . $mimeBody
            );
        }

        $ok = @mail($toEmail, $encodedSubject, $mimeBody, implode("\r\n", $commonHeaders));
        if (!$ok) {
            return [
                'success' => false,
                'error'   => 'PHP mail() failed and no SMTP host is configured. Configure SMTP under Settings.',
                'method'  => 'mail',
            ];
        }
        return ['success' => true, 'error' => null, 'method' => 'mail'];
    }

    protected static function sendViaSmtp($host, $port, $encryption, $username, $password, $fromEmail, $toEmail, $rawMessage)
    {
        if (!function_exists('stream_socket_client')) {
            return ['success' => false, 'error' => 'stream_socket_client() is disabled on this PHP server.', 'method' => 'smtp'];
        }
        if ($port <= 0) {
            $port = ($encryption === 'ssl') ? 465 : 587;
        }

        $target = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return ['success' => false, 'error' => "SMTP connect failed ({$host}:{$port}): {$errstr} [{$errno}]", 'method' => 'smtp'];
        }

        stream_set_timeout($fp, 15);
        try {
            $greeting = self::readSmtpResponse($fp);
            if (!self::isPositive($greeting, [220])) {
                throw new \RuntimeException('SMTP greeting failed: ' . trim($greeting));
            }
            $ehloHost = preg_replace('/[^a-zA-Z0-9\.\-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
            $ehlo = self::smtpCommand($fp, "EHLO {$ehloHost}", [250]);

            if ($encryption === 'tls') {
                if (stripos($ehlo, 'STARTTLS') === false) {
                    throw new \RuntimeException('SMTP server does not support STARTTLS.');
                }
                self::smtpCommand($fp, 'STARTTLS', [220]);
                $cryptoMethod = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
                    ? (STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)
                    : STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (!@stream_socket_enable_crypto($fp, true, $cryptoMethod)) {
                    throw new \RuntimeException('TLS handshake failed.');
                }
                self::smtpCommand($fp, "EHLO {$ehloHost}", [250]);
            }

            if ($username !== '') {
                if (stripos($host, 'gmail.com') !== false) {
                    $password = preg_replace('/\s+/', '', (string)$password);
                }
                self::smtpCommand($fp, 'AUTH LOGIN', [334]);
                self::smtpCommand($fp, base64_encode($username), [334]);
                self::smtpCommand($fp, base64_encode($password), [235]);
            }

            self::smtpCommand($fp, "MAIL FROM:<{$fromEmail}>", [250]);
            self::smtpCommand($fp, "RCPT TO:<{$toEmail}>", [250, 251]);
            self::smtpCommand($fp, 'DATA', [354]);

            $norm = str_replace(["\r\n", "\r"], "\n", $rawMessage);
            $lines = explode("\n", $norm);
            foreach ($lines as &$line) {
                if (isset($line[0]) && $line[0] === '.') {
                    $line = '.' . $line;
                }
            }
            unset($line);

            $payload = implode("\r\n", $lines);
            if (substr($payload, -2) !== "\r\n") {
                $payload .= "\r\n";
            }
            $payload .= ".\r\n";

            self::writeAll($fp, $payload);
            $dataResp = self::readSmtpResponse($fp);
            if (!self::isPositive($dataResp, [250])) {
                throw new \RuntimeException('SMTP DATA rejected: ' . trim($dataResp));
            }

            @fwrite($fp, "QUIT\r\n");
            @fclose($fp);
            return ['success' => true, 'error' => null, 'method' => 'smtp'];
        } catch (\Throwable $e) {
            @fwrite($fp, "QUIT\r\n");
            @fclose($fp);
            return ['success' => false, 'error' => $e->getMessage(), 'method' => 'smtp'];
        }
    }

    protected static function smtpCommand($fp, $command, array $expected)
    {
        self::writeAll($fp, $command . "\r\n");
        $resp = self::readSmtpResponse($fp);
        if (!self::isPositive($resp, $expected)) {
            throw new \RuntimeException('SMTP error: ' . trim($resp));
        }
        return $resp;
    }

    protected static function writeAll($fp, $data)
    {
        $len = strlen($data);
        $written = 0;
        while ($written < $len) {
            $n = @fwrite($fp, substr($data, $written));
            if ($n === false || $n === 0) {
                throw new \RuntimeException('Failed writing to SMTP socket.');
            }
            $written += $n;
        }
    }

    protected static function readSmtpResponse($fp)
    {
        $out = '';
        while (!feof($fp)) {
            $line = @fgets($fp, 4096);
            if ($line === false) {
                break;
            }
            $out .= $line;
            if (preg_match('/^\d{3} /', $line)) {
                break;
            }
        }
        return $out;
    }

    protected static function isPositive($resp, array $codes)
    {
        if (!preg_match('/^(\d{3})/m', $resp, $m)) {
            return false;
        }
        return in_array((int)$m[1], $codes, true);
    }

    protected static function sanitizeHeader($val)
    {
        return trim(str_replace(["\r", "\n", "\0"], '', (string)$val));
    }

    protected static function encodeHeader($val)
    {
        $clean = self::sanitizeHeader($val);
        if ($clean === '' || preg_match('/^[\x20-\x7E]+$/', $clean)) {
            return $clean;
        }
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }
}
