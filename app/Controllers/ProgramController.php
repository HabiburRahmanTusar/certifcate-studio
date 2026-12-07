<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Libraries\CertificatePdf;
use App\Libraries\ImageOptimizer;

class ProgramController
{
    public function index()
    {
        Auth::requireAdmin();
        $pdo = Database::get();

        $programs = $pdo->query("
            SELECT
                p.*,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id) AS total_participants,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id AND pt.approved = 1) AS approved_count,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id AND pt.emailed_at IS NOT NULL AND pt.emailed_at != '') AS emailed_count,
                (SELECT COUNT(*) FROM program_signatories ps WHERE ps.program_id = p.id) AS sig_count
            FROM programs p
            ORDER BY p.id DESC
        ")->fetchAll();

        $content = view('admin/programs/index', [
            'programs' => $programs,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Programs — Certificate Studio',
            'activeNav' => 'programs',
            'content'   => $content,
        ]);
    }

    public function create()
    {
        Auth::requireAdmin();
        $settings = Database::getSettings();

        $program = [
            'id'                    => '',
            'code'                  => '',
            'name'                  => '',
            'subtitle'              => '',
            'certificate_title'     => 'Certificate of Participation',
            'certificate_subtitle'  => 'THIS IS TO CERTIFY THAT',
            'body_text'             => "has participated in the **{{program}}**\nheld on {{date}} at {{venue}}.\n\nThe participant attended keynote sessions, expert talks, panel discussions,\nand **two exclusive master classes** on the theme, **\"Quality in the Age of AI\"**.",
            'organizer_name'        => $settings['org_name'] ?? 'Certificate Studio',
            'event_date'            => date('F d, Y'),
            'venue'                 => '',
            'sl_prefix'             => 'CERT-' . date('y'),
            'sl_padding'            => 4,
            'template_style'        => 'sqat',
            'primary_color'         => '#142b72',
            'accent_color'          => '#d49e2a',
            'logo_left'             => '',
            'logo_center'           => '',
            'logo_right'            => '',
            'background_image'      => '',
            'bg_opacity'            => 100,
            'show_waves'            => 1,
            'name_font'             => 'script',
            'layout_json'           => '{}',
            'show_qr'               => 1,
            'allow_public_download' => 1,
            'email_subject'         => $settings['default_email_subject'] ?? 'Your Certificate — {{program}} (SL: {{sl}})',
            'email_body'            => $settings['default_email_body'] ?? "Dear {{name}},\n\nPlease find attached your official certificate for {{program}}.\n\nSerial: {{sl}}\nVerify Online: {{verify_url}}\n\nBest regards,\n{{organizer}}",
            'status'                => 'active',
        ];

        $signatories = [
            ['name' => '', 'title' => 'Program Chair', 'organization' => '', 'signature_image' => ''],
        ];

        $pdo = Database::get();
        $customTemplates = $pdo->query("SELECT * FROM custom_templates ORDER BY id DESC")->fetchAll();

        $content = view('admin/programs/form', [
            'program'         => $program,
            'signatories'     => $signatories,
            'customTemplates' => $customTemplates,
            'isNew'           => true,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Create Program — Certificate Studio',
            'activeNav' => 'programs',
            'content'   => $content,
        ]);
    }

    public function edit($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        $program = $stmt->fetch();

        if (!$program) {
            set_flash('error', 'Program not found.');
            redirect('admin/programs');
        }

        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$id]);
        $signatories = $sigStmt->fetchAll();

        if (empty($signatories)) {
            $signatories = [['name' => '', 'title' => '', 'organization' => '', 'signature_image' => '']];
        }

        $customTemplates = $pdo->query("SELECT * FROM custom_templates ORDER BY id DESC")->fetchAll();

        $content = view('admin/programs/form', [
            'program'         => $program,
            'signatories'     => $signatories,
            'customTemplates' => $customTemplates,
            'isNew'           => false,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Edit Program — ' . $program['name'],
            'activeNav' => 'programs',
            'content'   => $content,
        ]);
    }

    public function save()
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();

        $id = (int)($_POST['id'] ?? 0);
        $existing = null;
        if ($id > 0) {
            $st = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
            $st->execute([$id]);
            $existing = $st->fetch();
            if (!$existing) {
                set_flash('error', 'Program not found.');
                redirect('admin/programs');
            }
        }

        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            set_flash('error', 'Program name is required.');
            redirect($id > 0 ? "admin/programs/{$id}/edit" : 'admin/programs/create');
        }

        $rawCode = trim((string)($_POST['code'] ?? ''));
        $code = strtoupper($rawCode !== '' ? preg_replace('/[^a-zA-Z0-9\-_]/', '-', $rawCode) : slugify($name) . '-' . date('y'));
        $code = trim($code, '-');
        if ($code === '') {
            $code = 'PROG-' . date('ymdHis');
        }

        // Ensure unique code
        $checkCode = $pdo->prepare("SELECT id FROM programs WHERE UPPER(code) = ? AND id != ? LIMIT 1");
        $checkCode->execute([strtoupper($code), $id]);
        if ($checkCode->fetch()) {
            $code .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $slPrefix = strtoupper(trim((string)($_POST['sl_prefix'] ?? '')));
        if ($slPrefix === '') {
            $slPrefix = substr(preg_replace('/[^A-Z0-9\-]/', '', $code), 0, 12) ?: 'CERT';
        }

        $slPadding = max(2, min(6, (int)($_POST['sl_padding'] ?? 4)));
        $templateStyle = strtolower(trim((string)($_POST['template_style'] ?? 'sqat')));
        $validStyles = ['sqat', 'royal', 'geometric', 'emerald', 'academic', 'minimal', 'classic', 'modern', 'executive', 'custom'];
        if (!in_array($templateStyle, $validStyles, true)) {
            $templateStyle = 'sqat';
        }

        $primaryColor = trim((string)($_POST['primary_color'] ?? '#142b72'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primaryColor)) {
            $primaryColor = '#142b72';
        }
        $accentColor = trim((string)($_POST['accent_color'] ?? '#d49e2a'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#d49e2a';
        }

        $bgOpacity = max(10, min(100, (int)($_POST['bg_opacity'] ?? 100)));
        $showWaves = !empty($_POST['show_waves']) ? 1 : 0;
        $nameFont = strtolower(trim((string)($_POST['name_font'] ?? 'script')));
        if (!in_array($nameFont, ['script', 'serif', 'sans'], true)) {
            $nameFont = 'script';
        }

        // Estimate active signatory count for layout defaults
        $sigNamesPost = isset($_POST['sig_name']) && is_array($_POST['sig_name']) ? $_POST['sig_name'] : [];
        $sigTitlesPost = isset($_POST['sig_title']) && is_array($_POST['sig_title']) ? $_POST['sig_title'] : [];
        $sigExistPost = isset($_POST['sig_existing_image']) && is_array($_POST['sig_existing_image']) ? $_POST['sig_existing_image'] : [];
        $activeSigCount = 0;
        foreach ($sigNamesPost as $sIdx => $sn) {
            if (trim((string)$sn) !== '' || trim((string)($sigTitlesPost[$sIdx] ?? '')) !== '' || trim((string)($sigExistPost[$sIdx] ?? '')) !== '' || !empty($_FILES['sig_image']['name'][$sIdx])) {
                $activeSigCount++;
            }
        }
        $activeSigCount = max(1, min(3, $activeSigCount));

        $rawLayoutStr = trim((string)($_POST['layout_json'] ?? ''));
        if ($rawLayoutStr !== '') {
            $decodedLayout = json_decode($rawLayoutStr, true);
            $layoutData = CertificatePdf::sanitizeLayout(is_array($decodedLayout) ? $decodedLayout : [], $templateStyle, $activeSigCount);
            $layoutJson = json_encode($layoutData, JSON_UNESCAPED_SLASHES);
            $showQrVal = !empty($layoutData['show_qr']) ? 1 : 0;
        } else {
            $layoutJson = $existing ? (string)($existing['layout_json'] ?? '{}') : '{}';
            $showQrVal = !empty($_POST['show_qr']) ? 1 : 0;
        }

        // Handle Logos & Background Uploads
        $logoLeft = $existing ? (string)$existing['logo_left'] : '';
        if (!empty($_POST['remove_logo_left'])) {
            $this->unlinkUpload($logoLeft);
            $logoLeft = '';
        }
        if (!empty($_FILES['logo_left_file']['name'])) {
            $res = ImageOptimizer::optimizeLogo($_FILES['logo_left_file'], 'uploads/logos');
            if (!empty($res['success'])) {
                $this->unlinkUpload($logoLeft);
                $logoLeft = $res['path'];
            } else {
                set_flash('error', 'Left Logo: ' . ($res['error'] ?? 'Invalid image.'));
                redirect($id > 0 ? "admin/programs/{$id}/edit" : 'admin/programs/create');
            }
        } elseif (!empty($_POST['apply_template_logo_left'])) {
            $copied = $this->copyUploadAsset((string)$_POST['apply_template_logo_left'], 'uploads/logos', 'logo');
            if ($copied !== '') {
                $this->unlinkUpload($logoLeft);
                $logoLeft = $copied;
            }
        }

        $logoCenter = $existing ? (string)($existing['logo_center'] ?? '') : '';
        if (!empty($_POST['remove_logo_center'])) {
            $this->unlinkUpload($logoCenter);
            $logoCenter = '';
        }
        if (!empty($_FILES['logo_center_file']['name'])) {
            $res = ImageOptimizer::optimizeLogo($_FILES['logo_center_file'], 'uploads/logos');
            if (!empty($res['success'])) {
                $this->unlinkUpload($logoCenter);
                $logoCenter = $res['path'];
            } else {
                set_flash('error', 'Center Logo: ' . ($res['error'] ?? 'Invalid image.'));
                redirect($id > 0 ? "admin/programs/{$id}/edit" : 'admin/programs/create');
            }
        } elseif (!empty($_POST['apply_template_logo_center'])) {
            $copied = $this->copyUploadAsset((string)$_POST['apply_template_logo_center'], 'uploads/logos', 'logo');
            if ($copied !== '') {
                $this->unlinkUpload($logoCenter);
                $logoCenter = $copied;
            }
        }

        $logoRight = $existing ? (string)$existing['logo_right'] : '';
        if (!empty($_POST['remove_logo_right'])) {
            $this->unlinkUpload($logoRight);
            $logoRight = '';
        }
        if (!empty($_FILES['logo_right_file']['name'])) {
            $res = ImageOptimizer::optimizeLogo($_FILES['logo_right_file'], 'uploads/logos');
            if (!empty($res['success'])) {
                $this->unlinkUpload($logoRight);
                $logoRight = $res['path'];
            } else {
                set_flash('error', 'Right Logo: ' . ($res['error'] ?? 'Invalid image.'));
                redirect($id > 0 ? "admin/programs/{$id}/edit" : 'admin/programs/create');
            }
        } elseif (!empty($_POST['apply_template_logo_right'])) {
            $copied = $this->copyUploadAsset((string)$_POST['apply_template_logo_right'], 'uploads/logos', 'logo');
            if ($copied !== '') {
                $this->unlinkUpload($logoRight);
                $logoRight = $copied;
            }
        }

        $bgImage = $existing ? (string)$existing['background_image'] : '';
        if (!empty($_POST['remove_background_image'])) {
            $this->unlinkUpload($bgImage);
            $bgImage = '';
        }
        if (!empty($_FILES['background_image_file']['name'])) {
            $res = ImageOptimizer::optimizeBackground($_FILES['background_image_file'], 'uploads/backgrounds');
            if (!empty($res['success'])) {
                $this->unlinkUpload($bgImage);
                $bgImage = $res['path'];
            } else {
                set_flash('error', 'Background / Template Image: ' . ($res['error'] ?? 'Invalid image.'));
                redirect($id > 0 ? "admin/programs/{$id}/edit" : 'admin/programs/create');
            }
        } elseif (!empty($_POST['apply_template_bg'])) {
            $copied = $this->copyUploadAsset((string)$_POST['apply_template_bg'], 'uploads/backgrounds', 'bg');
            if ($copied !== '') {
                $this->unlinkUpload($bgImage);
                $bgImage = $copied;
            }
        }

        if ($templateStyle === 'custom' && $bgImage === '') {
            set_flash('error', 'Please upload a Demo Certificate Template image when selecting "Uploaded Demo Template".');
            $templateStyle = 'sqat';
        }

        $now = date('Y-m-d H:i:s');
        $fields = [
            $code,
            $name,
            trim((string)($_POST['subtitle'] ?? '')),
            trim((string)($_POST['certificate_title'] ?? 'Certificate of Participation')) ?: 'Certificate of Participation',
            trim((string)($_POST['certificate_subtitle'] ?? 'THIS IS TO CERTIFY THAT')) ?: 'THIS IS TO CERTIFY THAT',
            trim((string)($_POST['body_text'] ?? '')),
            trim((string)($_POST['organizer_name'] ?? '')),
            trim((string)($_POST['event_date'] ?? '')),
            trim((string)($_POST['venue'] ?? '')),
            $slPrefix,
            $slPadding,
            $templateStyle,
            $primaryColor,
            $accentColor,
            $logoLeft,
            $logoCenter,
            $logoRight,
            $bgImage,
            $bgOpacity,
            $showWaves,
            $nameFont,
            $layoutJson,
            $showQrVal,
            !empty($_POST['allow_public_download']) ? 1 : 0,
            trim((string)($_POST['email_subject'] ?? '')),
            trim((string)($_POST['email_body'] ?? '')),
            ($_POST['status'] ?? 'active') === 'archived' ? 'archived' : 'active',
            $now,
        ];

        if ($id > 0) {
            $sql = "
                UPDATE programs SET
                    code = ?, name = ?, subtitle = ?, certificate_title = ?, certificate_subtitle = ?,
                    body_text = ?, organizer_name = ?, event_date = ?, venue = ?,
                    sl_prefix = ?, sl_padding = ?, template_style = ?, primary_color = ?, accent_color = ?,
                    logo_left = ?, logo_center = ?, logo_right = ?, background_image = ?,
                    bg_opacity = ?, show_waves = ?, name_font = ?, layout_json = ?,
                    show_qr = ?, allow_public_download = ?,
                    email_subject = ?, email_body = ?, status = ?, updated_at = ?
                WHERE id = ?
            ";
            $fields[] = $id;
            $pdo->prepare($sql)->execute($fields);
        } else {
            $sql = "
                INSERT INTO programs (
                    code, name, subtitle, certificate_title, certificate_subtitle,
                    body_text, organizer_name, event_date, venue,
                    sl_prefix, sl_padding, template_style, primary_color, accent_color,
                    logo_left, logo_center, logo_right, background_image,
                    bg_opacity, show_waves, name_font, layout_json,
                    show_qr, allow_public_download,
                    email_subject, email_body, status, updated_at, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $fields[] = $now;
            $pdo->prepare($sql)->execute($fields);
            $id = (int)$pdo->lastInsertId();
        }

        // Save dynamic signatories (1..3)
        $sigNames    = isset($_POST['sig_name']) && is_array($_POST['sig_name']) ? $_POST['sig_name'] : [];
        $sigTitles   = isset($_POST['sig_title']) && is_array($_POST['sig_title']) ? $_POST['sig_title'] : [];
        $sigOrgs     = isset($_POST['sig_org']) && is_array($_POST['sig_org']) ? $_POST['sig_org'] : [];
        $sigExisting = isset($_POST['sig_existing_image']) && is_array($_POST['sig_existing_image']) ? $_POST['sig_existing_image'] : [];
        $sigRemove   = isset($_POST['sig_remove_image']) && is_array($_POST['sig_remove_image']) ? $_POST['sig_remove_image'] : [];

        $pdo->prepare("DELETE FROM program_signatories WHERE program_id = ?")->execute([$id]);

        $sigInsert = $pdo->prepare("
            INSERT INTO program_signatories (program_id, sort_order, name, title, organization, signature_image)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $order = 0;
        foreach ($sigNames as $idx => $sName) {
            $sName = trim((string)$sName);
            $sTitle = trim((string)($sigTitles[$idx] ?? ''));
            $sOrg = trim((string)($sigOrgs[$idx] ?? ''));
            $sImg = trim((string)($sigExisting[$idx] ?? ''));

            if (!empty($sigRemove[$idx])) {
                $this->unlinkUpload($sImg);
                $sImg = '';
            }

            // Check uploaded file for this signatory index
            if (!empty($_FILES['sig_image']['name'][$idx])) {
                $singleFile = [
                    'name'     => $_FILES['sig_image']['name'][$idx],
                    'type'     => $_FILES['sig_image']['type'][$idx] ?? '',
                    'tmp_name' => $_FILES['sig_image']['tmp_name'][$idx] ?? '',
                    'error'    => $_FILES['sig_image']['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES['sig_image']['size'][$idx] ?? 0,
                ];
                $res = ImageOptimizer::optimizeSignature($singleFile, 'uploads/signatures');
                if (!empty($res['success'])) {
                    $this->unlinkUpload($sImg);
                    $sImg = $res['path'];
                }
            }

            if ($sName === '' && $sTitle === '' && $sImg === '') {
                continue;
            }

            $order++;
            if ($order > 3) {
                break;
            }
            $sigInsert->execute([$id, $order, $sName !== '' ? $sName : 'Authorized Signatory', $sTitle, $sOrg, $sImg]);
        }

        set_flash('success', "Program \"{$name}\" saved successfully.");
        redirect("admin/programs/{$id}/edit");
    }

    public function delete($id)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();

        $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        $program = $stmt->fetch();

        if ($program) {
            $this->unlinkUpload($program['logo_left'] ?? '');
            $this->unlinkUpload($program['logo_center'] ?? '');
            $this->unlinkUpload($program['logo_right'] ?? '');
            $this->unlinkUpload($program['background_image'] ?? '');

            $sigs = $pdo->prepare("SELECT signature_image FROM program_signatories WHERE program_id = ?");
            $sigs->execute([(int)$id]);
            foreach ($sigs->fetchAll() as $s) {
                $this->unlinkUpload($s['signature_image'] ?? '');
            }

            $pdo->prepare("DELETE FROM programs WHERE id = ?")->execute([(int)$id]);
            set_flash('success', 'Program deleted.');
        } else {
            set_flash('error', 'Program not found.');
        }

        redirect('admin/programs');
    }

    public function previewPdf($id)
    {
        Auth::requireAdmin();
        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM programs WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$id]);
        $program = $stmt->fetch();

        if (!$program) {
            http_response_code(404);
            echo 'Program not found';
            exit;
        }

        $sigStmt = $pdo->prepare("SELECT * FROM program_signatories WHERE program_id = ? ORDER BY sort_order ASC, id ASC");
        $sigStmt->execute([(int)$id]);
        $signatories = $sigStmt->fetchAll();

        $sampleSl = strtoupper($program['sl_prefix']) . '-' . str_pad('1', (int)$program['sl_padding'], '0', STR_PAD_LEFT);
        $sampleParticipant = [
            'full_name'        => 'Sample Participant Name',
            'certificate_name' => 'Sample Participant Name',
            'organization'     => 'Sample Organization Ltd.',
            'designation'      => 'Senior Engineer',
            'role'             => 'Participant',
            'sl_code'          => $sampleSl,
        ];

        $verifyUrl = base_url('verify/' . rawurlencode($sampleSl));
        $pdfBytes = CertificatePdf::generate($program, $signatories, $sampleParticipant, $verifyUrl);

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="preview_' . $program['code'] . '.pdf"');
        header('Content-Length: ' . strlen($pdfBytes));
        header('X-Certificate-Size-Bytes: ' . strlen($pdfBytes));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $pdfBytes;
        exit;
    }

    public function saveCustomTemplate()
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();

        $tplName = trim((string)($_POST['template_name'] ?? ''));
        if ($tplName === '') {
            json_response(['success' => false, 'message' => 'Template name is required.'], 422);
        }

        $style = strtolower(trim((string)($_POST['template_style'] ?? 'sqat')));
        $validStyles = ['sqat', 'royal', 'geometric', 'emerald', 'academic', 'minimal', 'classic', 'modern', 'executive', 'custom'];
        if (!in_array($style, $validStyles, true)) {
            $style = 'sqat';
        }

        $primaryColor = trim((string)($_POST['primary_color'] ?? '#142b72'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primaryColor)) {
            $primaryColor = '#142b72';
        }
        $accentColor = trim((string)($_POST['accent_color'] ?? '#d49e2a'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#d49e2a';
        }

        $nameFont = strtolower(trim((string)($_POST['name_font'] ?? 'script')));
        if (!in_array($nameFont, ['script', 'serif', 'sans'], true)) {
            $nameFont = 'script';
        }

        $showWaves = !empty($_POST['show_waves']) ? 1 : 0;
        $bgOpacity = max(10, min(100, (int)($_POST['bg_opacity'] ?? 100)));

        $decodedLayout = json_decode((string)($_POST['layout_json'] ?? '{}'), true);
        $sanitizedLayout = CertificatePdf::sanitizeLayout(is_array($decodedLayout) ? $decodedLayout : [], $style, 2);
        $layoutJson = json_encode($sanitizedLayout, JSON_UNESCAPED_SLASHES);

        // Source program images if editing an existing program
        $srcProg = null;
        $srcId = (int)($_POST['id'] ?? 0);
        if ($srcId > 0) {
            $st = $pdo->prepare("SELECT background_image, logo_left, logo_center, logo_right FROM programs WHERE id = ? LIMIT 1");
            $st->execute([$srcId]);
            $srcProg = $st->fetch() ?: null;
        }

        $tplBg = '';
        if (!empty($_FILES['background_image_file']['name'])) {
            $res = ImageOptimizer::optimizeBackground($_FILES['background_image_file'], 'uploads/templates');
            if (!empty($res['success'])) {
                $tplBg = $res['path'];
            }
        } elseif (empty($_POST['remove_background_image'])) {
            $srcBg = trim((string)($_POST['apply_template_bg'] ?? ($srcProg['background_image'] ?? '')));
            if ($srcBg !== '') {
                $tplBg = $this->copyUploadAsset($srcBg, 'uploads/templates', 'tplbg');
            }
        }

        $tplLogos = ['left' => '', 'center' => '', 'right' => ''];
        foreach (['left', 'center', 'right'] as $pos) {
            $fileKey = 'logo_' . $pos . '_file';
            $remKey = 'remove_logo_' . $pos;
            $appKey = 'apply_template_logo_' . $pos;
            $colKey = 'logo_' . $pos;
            if (!empty($_FILES[$fileKey]['name'])) {
                $res = ImageOptimizer::optimizeLogo($_FILES[$fileKey], 'uploads/templates');
                if (!empty($res['success'])) {
                    $tplLogos[$pos] = $res['path'];
                }
            } elseif (empty($_POST[$remKey])) {
                $srcLogo = trim((string)($_POST[$appKey] ?? ($srcProg[$colKey] ?? '')));
                if ($srcLogo !== '') {
                    $tplLogos[$pos] = $this->copyUploadAsset($srcLogo, 'uploads/templates', 'tpllogo');
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare("
            INSERT INTO custom_templates (
                name, template_style, primary_color, accent_color, name_font,
                show_waves, bg_opacity, background_image, logo_left, logo_center, logo_right,
                certificate_title, certificate_subtitle, body_text, layout_json, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $tplName,
            $style,
            $primaryColor,
            $accentColor,
            $nameFont,
            $showWaves,
            $bgOpacity,
            $tplBg,
            $tplLogos['left'],
            $tplLogos['center'],
            $tplLogos['right'],
            trim((string)($_POST['certificate_title'] ?? '')),
            trim((string)($_POST['certificate_subtitle'] ?? '')),
            trim((string)($_POST['body_text'] ?? '')),
            $layoutJson,
            $now,
        ]);
        $newId = (int)$pdo->lastInsertId();
        $row = $pdo->query("SELECT * FROM custom_templates WHERE id = " . $newId)->fetch();

        json_response([
            'success'  => true,
            'template' => $row,
            'message'  => "Saved template \"{$tplName}\" to your reusable templates library.",
        ]);
    }

    public function deleteCustomTemplate($tid)
    {
        Auth::requireAdmin();
        require_csrf();
        $pdo = Database::get();
        $stmt = $pdo->prepare("SELECT * FROM custom_templates WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$tid]);
        $row = $stmt->fetch();

        if ($row) {
            $this->unlinkUpload($row['background_image'] ?? '');
            $this->unlinkUpload($row['logo_left'] ?? '');
            $this->unlinkUpload($row['logo_center'] ?? '');
            $this->unlinkUpload($row['logo_right'] ?? '');
            $pdo->prepare("DELETE FROM custom_templates WHERE id = ?")->execute([(int)$tid]);
            json_response(['success' => true]);
        }

        json_response(['success' => false, 'message' => 'Template not found.'], 404);
    }

    protected function copyUploadAsset($relSrc, $destSubDir, $prefix)
    {
        $rel = ltrim(trim((string)$relSrc), '/');
        if ($rel === '' || strpos($rel, 'uploads/') !== 0) {
            return '';
        }
        $srcAbs = PUBLIC_PATH . '/' . $rel;
        if (!is_file($srcAbs)) {
            return '';
        }
        $ext = strtolower(pathinfo($srcAbs, PATHINFO_EXTENSION)) ?: 'png';
        $destDir = PUBLIC_PATH . '/' . trim($destSubDir, '/');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (@copy($srcAbs, $destDir . '/' . $filename)) {
            return trim($destSubDir, '/') . '/' . $filename;
        }
        return '';
    }

    protected function unlinkUpload($relPath)
    {
        $rel = ltrim(trim((string)$relPath), '/');
        if ($rel === '' || strpos($rel, 'uploads/') !== 0) {
            return;
        }
        $abs = PUBLIC_PATH . '/' . $rel;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
}
