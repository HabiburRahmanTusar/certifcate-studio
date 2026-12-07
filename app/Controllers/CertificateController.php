<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Libraries\CertificatePdf;
use App\Libraries\Mailer;

class CertificateController
{
    public function index($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE program_id = ? ORDER BY id DESC");
        $stmt->execute([(int)$id]);
        $all = $stmt->fetchAll();

        $counts = [
            'all'      => count($all),
            'approved' => 0,
            'pending'  => 0,
            'emailed'  => 0,
            'unsent'   => 0,
        ];
        foreach ($all as $r) {
            if (!empty($r['approved'])) {
                $counts['approved']++;
                if (!empty($r['emailed_at'])) {
                    $counts['emailed']++;
                } else {
                    $counts['unsent']++;
                }
            } else {
                $counts['pending']++;
            }
        }

        $filter = strtolower(trim((string)($_GET['filter'] ?? 'all')));
        if (!in_array($filter, ['all', 'pending', 'approved', 'emailed', 'unsent'], true)) {
            $filter = 'all';
        }

        $participants = [];
        foreach ($all as $r) {
            $isApp = !empty($r['approved']);
            $isSent = !empty($r['emailed_at']);
            if ($filter === 'pending' && $isApp) continue;
            if ($filter === 'approved' && !$isApp) continue;
            if ($filter === 'emailed' && (!$isApp || !$isSent)) continue;
            if ($filter === 'unsent' && (!$isApp || $isSent)) continue;
            $participants[] = $r;
        }

        // Compute live sample PDF byte size for UI info pill
        $sampleBytes = 0;
        if (!empty($all)) {
            $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
            $sigStmt->execute([(int)$id]);
            $signatories = $sigStmt->fetchAll();
            $sampleRow = $all[0];
            $samplePdf = CertificatePdf::generate($program, $signatories, $sampleRow, base_url('verify/' . rawurlencode($sampleRow['sl_code'])));
            $sampleBytes = strlen($samplePdf);
        }

        $content = view('admin/certificates/index', [
            'program'       => $program,
            'participants'  => $participants,
            'counts'        => $counts,
            'currentFilter' => $filter,
            'sampleSizeStr' => $sampleBytes > 0 ? format_bytes($sampleBytes) : null,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Certificates — ' . $program['name'],
            'activeNav' => 'programs',
            'content'   => $content,
        ]);
    }

    public function approve($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $this->findProgram($pdo, (int)$id);

        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE participants SET approved = 1, approved_at = ?, updated_at = ? WHERE id = ? AND program_id = ?")
            ->execute([$now, $now, (int)$pid, (int)$id]);

        set_flash('success', 'Certificate approved.');
        redirect("admin/programs/{$id}/certificates" . $this->filterSuffix());
    }

    public function revoke($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $this->findProgram($pdo, (int)$id);

        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE participants SET approved = 0, approved_at = NULL, updated_at = ? WHERE id = ? AND program_id = ?")
            ->execute([$now, (int)$pid, (int)$id]);

        set_flash('success', 'Certificate approval revoked.');
        redirect("admin/programs/{$id}/certificates" . $this->filterSuffix());
    }

    public function approveAll($id)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $this->findProgram($pdo, (int)$id);

        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("UPDATE participants SET approved = 1, approved_at = ?, updated_at = ? WHERE program_id = ? AND approved = 0");
        $stmt->execute([$now, $now, (int)$id]);
        $cnt = $stmt->rowCount();

        set_flash('success', $cnt > 0 ? "Approved {$cnt} pending certificate(s)." : 'All participants are already approved.');
        redirect("admin/programs/{$id}/certificates" . $this->filterSuffix());
    }

    public function updateInfo($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ? AND program_id = ? LIMIT 1");
        $stmt->execute([(int)$pid, (int)$id]);
        $participant = $stmt->fetch();

        if (!$participant) {
            json_response(['success' => false, 'message' => 'Participant not found.'], 404);
        }

        $certName = trim((string)($_POST['certificate_name'] ?? ''));
        $slCode = strtoupper(trim((string)preg_replace('/^SL:\s*/i', '', (string)($_POST['sl_code'] ?? ''))));

        if (mb_strlen($certName) < 2) {
            json_response(['success' => false, 'message' => 'Certificate name must be at least 2 characters.'], 422);
        }
        if ($slCode === '') {
            $slCode = $participant['sl_code'];
        }

        $chk = $pdo->prepare("SELECT id FROM participants WHERE UPPER(sl_code) = ? AND id != ? LIMIT 1");
        $chk->execute([$slCode, (int)$pid]);
        if ($chk->fetch()) {
            json_response(['success' => false, 'message' => "SL Number '{$slCode}' is already assigned to another participant."], 422);
        }

        $pdo->prepare("UPDATE participants SET certificate_name = ?, sl_code = ?, updated_at = ? WHERE id = ? AND program_id = ?")
            ->execute([$certName, $slCode, date('Y-m-d H:i:s'), (int)$pid, (int)$id]);

        json_response([
            'success'          => true,
            'id'               => (int)$pid,
            'certificate_name' => $certName,
            'sl_code'          => $slCode,
            'message'          => 'Certificate details saved.',
        ]);
    }

    public function download($id, $pid)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ? AND program_id = ? LIMIT 1");
        $stmt->execute([(int)$pid, (int)$id]);
        $participant = $stmt->fetch();

        if (!$participant) {
            http_response_code(404);
            echo 'Participant not found';
            exit;
        }

        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$id]);
        $signatories = $sigStmt->fetchAll();

        $verifyUrl = base_url('verify/' . rawurlencode($participant['sl_code']));
        $pdfBytes = CertificatePdf::generate($program, $signatories, $participant, $verifyUrl);

        $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $participant['sl_code']);
        $displayName = trim((string)($participant['certificate_name'] !== '' ? $participant['certificate_name'] : $participant['full_name']));
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $displayName ?: 'Participant');
        $filename = $safeCode . '_' . $safeName . '.pdf';
        $disposition = !empty($_GET['inline']) ? 'inline' : 'attachment';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfBytes));
        header('X-Certificate-Size-Bytes: ' . strlen($pdfBytes));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdfBytes;
        exit;
    }

    public function downloadZip($id)
    {
        Auth::requireAdmin();
        if (!class_exists('ZipArchive')) {
            set_flash('error', 'PHP ZipArchive extension is not available.');
            redirect("admin/programs/{$id}/certificates");
        }

        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE program_id = ? AND approved = 1 ORDER BY id ASC");
        $stmt->execute([(int)$id]);
        $participants = $stmt->fetchAll();

        if (empty($participants)) {
            set_flash('error', 'No approved certificates available to export.');
            redirect("admin/programs/{$id}/certificates");
        }

        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$id]);
        $signatories = $sigStmt->fetchAll();

        $tmpZip = tempnam(sys_get_temp_dir(), 'certzip_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            set_flash('error', 'Could not create ZIP archive.');
            redirect("admin/programs/{$id}/certificates");
        }

        foreach ($participants as $p) {
            $verifyUrl = base_url('verify/' . rawurlencode($p['sl_code']));
            $pdfBytes = CertificatePdf::generate($program, $signatories, $p, $verifyUrl);
            $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $p['sl_code']);
            $displayName = trim((string)($p['certificate_name'] !== '' ? $p['certificate_name'] : $p['full_name']));
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $displayName ?: 'Participant');
            $zip->addFromString($safeCode . '_' . $safeName . '.pdf', $pdfBytes);
        }
        $zip->close();

        $zipName = slugify($program['code']) . '_certificates_' . date('Ymd') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($tmpZip));
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }

    public function sendMail($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ? AND program_id = ? LIMIT 1");
        $stmt->execute([(int)$pid, (int)$id]);
        $participant = $stmt->fetch();

        if (!$participant) {
            json_response(['success' => false, 'message' => 'Participant not found.'], 404);
        }
        if (empty($participant['approved'])) {
            json_response(['success' => false, 'message' => 'Approve this participant before sending the certificate email.'], 403);
        }
        $toEmail = trim((string)($participant['email'] ?? ''));
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            json_response(['success' => false, 'message' => 'Participant does not have a valid email address.'], 422);
        }

        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$id]);
        $signatories = $sigStmt->fetchAll();

        $verifyUrl = base_url('verify/' . rawurlencode($participant['sl_code']));
        $pdfBytes = CertificatePdf::generate($program, $signatories, $participant, $verifyUrl);

        $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $participant['sl_code']);
        $displayName = trim((string)($participant['certificate_name'] !== '' ? $participant['certificate_name'] : $participant['full_name']));
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $displayName ?: 'Participant');
        $pdfFilename = $safeCode . '_' . $safeName . '.pdf';

        $settings = Database::getSettings();
        $res = Mailer::sendCertificate($program, $participant, $pdfBytes, $pdfFilename, $settings, $verifyUrl);

        $now = date('Y-m-d H:i:s');
        if (empty($res['success'])) {
            $err = (string)($res['error'] ?? 'Could not send email.');
            $pdo->prepare("UPDATE participants SET last_mail_error = ?, updated_at = ? WHERE id = ?")
                ->execute([$err, $now, (int)$pid]);
            json_response(['success' => false, 'message' => $err], 500);
        }

        $pdo->prepare("UPDATE participants SET emailed_at = ?, emailed_to = ?, last_mail_error = '', updated_at = ? WHERE id = ?")
            ->execute([$now, $toEmail, $now, (int)$pid]);

        json_response([
            'success'        => true,
            'id'             => (int)$pid,
            'email'          => $toEmail,
            'sent_at'        => $now,
            'pdf_size_bytes' => strlen($pdfBytes),
            'pdf_size_label' => format_bytes(strlen($pdfBytes)),
            'message'        => "Certificate (" . format_bytes(strlen($pdfBytes)) . ") sent to {$toEmail}.",
        ]);
    }

    protected function findProgram(\PDO $pdo, $id)
    {
        $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        $program = $stmt->fetch();
        if (!$program) {
            set_flash('error', 'Program not found.');
            redirect('admin/programs');
        }
        return $program;
    }

    protected function filterSuffix()
    {
        $f = strtolower(trim((string)($_POST['filter'] ?? $_GET['filter'] ?? 'all')));
        if (in_array($f, ['pending', 'approved', 'emailed', 'unsent'], true)) {
            return '?filter=' . $f;
        }
        return '';
    }
}
