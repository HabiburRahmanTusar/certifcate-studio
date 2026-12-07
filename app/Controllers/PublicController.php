<?php

namespace App\Controllers;

use App\Core\Database;
use App\Libraries\CertificatePdf;

class PublicController
{
    public function index()
    {
        $settings = Database::getSettings();
        $pdo = Database::get();
        $programs = $pdo->query("SELECT id, name, event_date, venue, organizer_name FROM programs WHERE status = 'active' ORDER BY id DESC LIMIT 6")->fetchAll();

        echo view('public/verify', [
            'metaTitle'   => ($settings['org_name'] ?? 'Certificate Studio') . ' — Verify Certificate',
            'settings'    => $settings,
            'programs'    => $programs,
            'queriedCode' => '',
            'record'      => null,
            'pdfSizeKb'   => null,
        ]);
    }

    public function verify($code = '')
    {
        $settings = Database::getSettings();
        $raw = $code !== '' ? $code : (string)($_GET['code'] ?? '');
        $normalized = strtoupper(trim((string)preg_replace('/^SL:\s*/i', '', urldecode($raw))));

        $record = null;
        $pdfSizeKb = null;

        if ($normalized !== '') {
            $record = $this->findApprovedBySl($normalized);
            if ($record && !empty($record['allow_public_download'])) {
                $pdfBytes = $this->buildPdfForRecord($record);
                $pdfSizeKb = format_bytes(strlen($pdfBytes));
            }
        }

        echo view('public/verify', [
            'metaTitle'   => ($record ? 'Verified: ' . $record['sl_code'] : 'Verify Certificate') . ' — ' . ($settings['org_name'] ?? 'Certificate Studio'),
            'settings'    => $settings,
            'programs'    => [],
            'queriedCode' => $normalized,
            'record'      => $record,
            'pdfSizeKb'   => $pdfSizeKb,
        ]);
    }

    public function download($code)
    {
        $normalized = strtoupper(trim((string)preg_replace('/^SL:\s*/i', '', urldecode((string)$code))));
        $record = $normalized !== '' ? $this->findApprovedBySl($normalized) : null;

        if (!$record || empty($record['allow_public_download'])) {
            http_response_code(404);
            echo view('public/404', [
                'title' => 'Certificate Not Available',
                'path'  => 'certificate/download/' . $normalized,
            ]);
            return;
        }

        $pdfBytes = $this->buildPdfForRecord($record);
        $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $record['sl_code']);
        $displayName = trim((string)($record['certificate_name'] !== '' ? $record['certificate_name'] : $record['full_name']));
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $displayName ?: 'Participant');
        $filename = $safeCode . '_' . $safeName . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfBytes));
        header('X-Certificate-Size-Bytes: ' . strlen($pdfBytes));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdfBytes;
        exit;
    }

    protected function findApprovedBySl($slCode)
    {
        $pdo = Database::get();
        $stmt = $pdo->prepare("
            SELECT
                pt.*,
                pr.name AS program_name,
                pr.subtitle AS program_subtitle,
                pr.certificate_title,
                pr.certificate_subtitle,
                pr.body_text,
                pr.organizer_name,
                pr.event_date,
                pr.venue,
                pr.template_style,
                pr.primary_color,
                pr.accent_color,
                pr.logo_left,
                pr.logo_center,
                pr.logo_right,
                pr.background_image,
                pr.bg_opacity,
                pr.show_waves,
                pr.name_font,
                pr.layout_json,
                pr.show_qr,
                pr.allow_public_download
            FROM participants pt
            INNER JOIN programs pr ON pr.id = pt.program_id
            WHERE UPPER(pt.sl_code) = ? AND pt.approved = 1
            LIMIT 1
        ");
        $stmt->execute([$slCode]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    protected function buildPdfForRecord(array $row)
    {
        $pdo = Database::get();
        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$row['program_id']]);
        $signatories = $sigStmt->fetchAll();

        $program = [
            'id'                   => $row['program_id'],
            'name'                 => $row['program_name'],
            'subtitle'             => $row['program_subtitle'],
            'certificate_title'    => $row['certificate_title'],
            'certificate_subtitle' => $row['certificate_subtitle'],
            'body_text'            => $row['body_text'],
            'organizer_name'       => $row['organizer_name'],
            'event_date'           => $row['event_date'],
            'venue'                => $row['venue'],
            'template_style'       => $row['template_style'],
            'primary_color'        => $row['primary_color'],
            'accent_color'         => $row['accent_color'],
            'logo_left'            => $row['logo_left'],
            'logo_center'          => $row['logo_center'] ?? '',
            'logo_right'           => $row['logo_right'],
            'background_image'     => $row['background_image'],
            'bg_opacity'           => $row['bg_opacity'] ?? 100,
            'show_waves'           => $row['show_waves'] ?? 1,
            'name_font'            => $row['name_font'] ?? 'script',
            'layout_json'          => $row['layout_json'] ?? '{}',
            'show_qr'              => $row['show_qr'],
        ];

        $verifyUrl = base_url('verify/' . rawurlencode($row['sl_code']));
        return CertificatePdf::generate($program, $signatories, $row, $verifyUrl);
    }
}
