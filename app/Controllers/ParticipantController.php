<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

class ParticipantController
{
    public function index($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $search = trim((string)($_GET['q'] ?? ''));
        $sql = "SELECT * FROM participants WHERE program_id = ?";
        $params = [(int)$id];

        if ($search !== '') {
            $sql .= " AND (full_name LIKE ? OR certificate_name LIKE ? OR email LIKE ? OR organization LIKE ? OR sl_code LIKE ?)";
            $like = '%' . $search . '%';
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }
        $sql .= " ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $participants = $stmt->fetchAll();

        $content = view('admin/participants/index', [
            'program'      => $program,
            'participants' => $participants,
            'search'       => $search,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Participants — ' . $program['name'],
            'activeNav' => 'programs',
            'content'   => $content,
        ]);
    }

    public function store($id)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        if ($fullName === '') {
            set_flash('error', 'Participant full name is required.');
            redirect("admin/programs/{$id}/participants");
        }

        $certName = trim((string)($_POST['certificate_name'] ?? ''));
        if ($certName === '') {
            $certName = $fullName;
        }

        $slCode = strtoupper(trim((string)preg_replace('/^SL:\s*/i', '', (string)($_POST['sl_code'] ?? ''))));
        if ($slCode === '') {
            $slCode = $this->generateNextSlCode($pdo, $program);
        } else {
            $chk = $pdo->prepare("SELECT id FROM participants WHERE UPPER(sl_code) = ? LIMIT 1");
            $chk->execute([$slCode]);
            if ($chk->fetch()) {
                set_flash('error', "Serial number '{$slCode}' is already assigned to another participant.");
                redirect("admin/programs/{$id}/participants");
            }
        }

        $approved = !empty($_POST['approved']) ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO participants (
                program_id, full_name, certificate_name, email, phone, organization,
                designation, role, extra_info, sl_code, approved, approved_at, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            (int)$id,
            $fullName,
            $certName,
            trim((string)($_POST['email'] ?? '')),
            trim((string)($_POST['phone'] ?? '')),
            trim((string)($_POST['organization'] ?? '')),
            trim((string)($_POST['designation'] ?? '')),
            trim((string)($_POST['role'] ?? 'Participant')) ?: 'Participant',
            trim((string)($_POST['extra_info'] ?? '')),
            $slCode,
            $approved,
            $approved ? $now : null,
            $now,
            $now,
        ]);

        set_flash('success', "Participant \"{$fullName}\" added (SL: {$slCode}).");
        redirect("admin/programs/{$id}/participants");
    }

    public function update($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ? AND program_id = ? LIMIT 1");
        $stmt->execute([(int)$pid, (int)$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            set_flash('error', 'Participant not found.');
            redirect("admin/programs/{$id}/participants");
        }

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        if ($fullName === '') {
            set_flash('error', 'Full name cannot be empty.');
            redirect("admin/programs/{$id}/participants");
        }

        $certName = trim((string)($_POST['certificate_name'] ?? ''));
        if ($certName === '') {
            $certName = $fullName;
        }

        $slCode = strtoupper(trim((string)preg_replace('/^SL:\s*/i', '', (string)($_POST['sl_code'] ?? ''))));
        if ($slCode === '') {
            $slCode = $existing['sl_code'];
        }

        $chk = $pdo->prepare("SELECT id FROM participants WHERE UPPER(sl_code) = ? AND id != ? LIMIT 1");
        $chk->execute([$slCode, (int)$pid]);
        if ($chk->fetch()) {
            set_flash('error', "Serial number '{$slCode}' is already in use.");
            redirect("admin/programs/{$id}/participants");
        }

        $up = $pdo->prepare("
            UPDATE participants SET
                full_name = ?, certificate_name = ?, email = ?, phone = ?,
                organization = ?, designation = ?, role = ?, extra_info = ?,
                sl_code = ?, updated_at = ?
            WHERE id = ? AND program_id = ?
        ");
        $up->execute([
            $fullName,
            $certName,
            trim((string)($_POST['email'] ?? '')),
            trim((string)($_POST['phone'] ?? '')),
            trim((string)($_POST['organization'] ?? '')),
            trim((string)($_POST['designation'] ?? '')),
            trim((string)($_POST['role'] ?? 'Participant')) ?: 'Participant',
            trim((string)($_POST['extra_info'] ?? '')),
            $slCode,
            date('Y-m-d H:i:s'),
            (int)$pid,
            (int)$id,
        ]);

        set_flash('success', "Updated participant \"{$fullName}\".");
        redirect("admin/programs/{$id}/participants");
    }

    public function delete($id, $pid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $pdo->prepare("DELETE FROM participants WHERE id = ? AND program_id = ?")->execute([(int)$pid, (int)$id]);
        set_flash('success', 'Participant deleted.');
        redirect("admin/programs/{$id}/participants");
    }

    public function import($id)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $file = $_FILES['csv_file'] ?? null;
        if (empty($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            set_flash('error', 'Please select a valid CSV file to import.');
            redirect("admin/programs/{$id}/participants");
        }

        $handle = @fopen($file['tmp_name'], 'r');
        if (!$handle) {
            set_flash('error', 'Could not open uploaded CSV file.');
            redirect("admin/programs/{$id}/participants");
        }

        $headerRow = fgetcsv($handle);
        if (!$headerRow || !is_array($headerRow)) {
            fclose($handle);
            set_flash('error', 'CSV file is empty or unreadable.');
            redirect("admin/programs/{$id}/participants");
        }

        // Normalize headers (strip UTF-8 BOM, lowercase, underscores)
        $colMap = [];
        foreach ($headerRow as $idx => $rawCol) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', (string)$rawCol);
            $col = strtolower(trim($col));
            $col = preg_replace('/[^a-z0-9]+/', '_', $col);
            $col = trim($col, '_');
            $colMap[$idx] = $col;
        }

        $autoApprove = !empty($_POST['auto_approve']) ? 1 : 0;
        $now = date('Y-m-d H:i:s');
        $imported = 0;
        $skipped = 0;

        $insertStmt = $pdo->prepare("
            INSERT INTO participants (
                program_id, full_name, certificate_name, email, phone, organization,
                designation, role, extra_info, sl_code, approved, approved_at, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $slCheckStmt = $pdo->prepare("SELECT id FROM participants WHERE UPPER(sl_code) = ? LIMIT 1");

        $pdo->beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $assoc = [];
                foreach ($colMap as $idx => $key) {
                    if ($key !== '') {
                        $assoc[$key] = isset($row[$idx]) ? trim((string)$row[$idx]) : '';
                    }
                }

                $fullName = $this->firstNonEmpty($assoc, ['full_name', 'name', 'participant_name', 'delegate_name']);
                if ($fullName === '') {
                    $skipped++;
                    continue;
                }

                $certName = $this->firstNonEmpty($assoc, ['certificate_name', 'cert_name']);
                if ($certName === '') {
                    $certName = $fullName;
                }

                $email = $this->firstNonEmpty($assoc, ['email', 'email_address', 'e_mail']);
                $phone = $this->firstNonEmpty($assoc, ['phone', 'mobile', 'contact', 'phone_number']);
                $org   = $this->firstNonEmpty($assoc, ['organization', 'org', 'company', 'institution', 'university']);
                $desig = $this->firstNonEmpty($assoc, ['designation', 'title', 'position', 'job_title']);
                $role  = $this->firstNonEmpty($assoc, ['role', 'category', 'track', 'participant_role']);
                if ($role === '') {
                    $role = 'Participant';
                }
                $extra = $this->firstNonEmpty($assoc, ['extra_info', 'notes', 'remarks']);

                $slCode = strtoupper(preg_replace('/^SL:\s*/i', '', $this->firstNonEmpty($assoc, ['sl_code', 'sl', 'serial', 'serial_number'])));
                if ($slCode !== '') {
                    $slCheckStmt->execute([$slCode]);
                    if ($slCheckStmt->fetch()) {
                        $slCode = $this->generateNextSlCode($pdo, $program);
                    }
                } else {
                    $slCode = $this->generateNextSlCode($pdo, $program);
                }

                $insertStmt->execute([
                    (int)$id,
                    $fullName,
                    $certName,
                    $email,
                    $phone,
                    $org,
                    $desig,
                    $role,
                    $extra,
                    $slCode,
                    $autoApprove,
                    $autoApprove ? $now : null,
                    $now,
                    $now,
                ]);
                $imported++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            fclose($handle);
            set_flash('error', 'Import failed: ' . $e->getMessage());
            redirect("admin/programs/{$id}/participants");
        }

        fclose($handle);
        set_flash('success', "Imported {$imported} participant(s)" . ($skipped > 0 ? " ({$skipped} blank row(s) skipped)" : '') . '.');
        redirect("admin/programs/{$id}/participants");
    }

    public function sampleCsv($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sample_participants_' . slugify($program['code']) . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['full_name', 'certificate_name', 'email', 'phone', 'organization', 'designation', 'role', 'extra_info', 'sl_code']);
        fputcsv($out, ['Ayesha Siddiqua', 'Ayesha Siddiqua', 'ayesha@example.org', '+8801711000001', 'Tech Corp BD', 'QA Lead', 'Participant', '', '']);
        fputcsv($out, ['Mahmudul Hasan', 'Dr. Mahmudul Hasan', 'mahmud@example.org', '+8801711000002', 'Dhaka University', 'Associate Professor', 'Speaker', 'Keynote Session', '']);
        fclose($out);
        exit;
    }

    public function export($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $program = $this->findProgram($pdo, (int)$id);

        $stmt = $pdo->prepare("SELECT * FROM participants WHERE program_id = ? ORDER BY id ASC");
        $stmt->execute([(int)$id]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="participants_' . slugify($program['code']) . '_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['SL Code', 'Full Name', 'Certificate Name', 'Email', 'Phone', 'Organization', 'Designation', 'Role', 'Approved', 'Approved At', 'Emailed At']);

        foreach ($rows as $r) {
            fputcsv($out, [
                sanitize_csv_cell($r['sl_code']),
                sanitize_csv_cell($r['full_name']),
                sanitize_csv_cell($r['certificate_name']),
                sanitize_csv_cell($r['email']),
                sanitize_csv_cell($r['phone']),
                sanitize_csv_cell($r['organization']),
                sanitize_csv_cell($r['designation']),
                sanitize_csv_cell($r['role']),
                !empty($r['approved']) ? 'Yes' : 'No',
                sanitize_csv_cell($r['approved_at'] ?? ''),
                sanitize_csv_cell($r['emailed_at'] ?? ''),
            ]);
        }
        fclose($out);
        exit;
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

    protected function generateNextSlCode(\PDO $pdo, array $program)
    {
        $prefix = strtoupper(trim((string)($program['sl_prefix'] ?? 'CERT'))) . '-';
        $padding = max(2, min(6, (int)($program['sl_padding'] ?? 4)));

        $stmt = $pdo->prepare("SELECT sl_code FROM participants WHERE program_id = ?");
        $stmt->execute([(int)$program['id']]);
        $existing = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        $maxNum = 0;
        foreach ($existing as $code) {
            if (preg_match('/(\d+)$/', (string)$code, $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $chk = $pdo->prepare("SELECT id FROM participants WHERE UPPER(sl_code) = ? LIMIT 1");
        do {
            $maxNum++;
            $candidate = $prefix . str_pad((string)$maxNum, $padding, '0', STR_PAD_LEFT);
            $chk->execute([strtoupper($candidate)]);
        } while ($chk->fetch());

        return $candidate;
    }

    protected function firstNonEmpty(array $assoc, array $keys)
    {
        foreach ($keys as $k) {
            if (isset($assoc[$k]) && $assoc[$k] !== '') {
                return $assoc[$k];
            }
        }
        return '';
    }
}
