<?php

namespace App\Libraries;

/**
 * Lightweight Pure-PHP PDF 1.4 Vector Certificate Engine.
 * Supports full dynamic component positioning & sizing across all templates
 * (Symposium Classic SQAT, Classic, Modern, Executive, and Full Demo Template).
 */
class CertificatePdf
{
    const PAGE_W = 841.89;
    const PAGE_H = 595.28;

    /**
     * Approximate glyph widths (per 1000 units) for standard PDF Type1 fonts.
     *
     * @var array
     */
    private static $charWidths = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191,
        '(' => 333, ')' => 333, '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556,
        '8' => 556, '9' => 556, ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556,
        '@' => 1015,
        'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722,
        'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667,
        'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667,
        'Y' => 667, 'Z' => 611, '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333,
        'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556, 'h' => 556,
        'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556, 'p' => 556,
        'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500,
        'y' => 500, 'z' => 500, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
    ];

    /**
     * Return default center-anchored layout values for a given style and signatory count.
     *
     * @param string $style
     * @param int $sigCount
     * @return array
     */
    public static function defaultLayout($style = 'sqat', $sigCount = 2)
    {
        $style = strtolower(trim((string)$style));
        $isCustom = ($style === 'custom');
        $isExec   = ($style === 'executive');
        $isEmerald = ($style === 'emerald');
        $isRoyal   = ($style === 'royal');

        // Default signatory X coordinates based on signatory count
        $sig1X = 27.0;
        $sig2X = 73.0;
        $sig3X = 74.0;
        $qrX   = 50.0;
        if ((int)$sigCount === 1) {
            $sig1X = $isCustom ? 50.0 : 30.0;
            $qrX   = $isCustom ? 50.0 : 72.0;
        } elseif ((int)$sigCount >= 3) {
            $sig1X = 19.0;
            $sig2X = 46.0;
            $sig3X = 73.0;
            $qrX   = 89.0;
        }

        return [
            'show_border'      => !$isCustom,
            'show_divider'     => !$isCustom,
            'show_logo_left'   => !$isCustom,
            'logo_left_x'      => $isRoyal ? 24.0 : 18.0,
            'logo_left_y'      => $isExec ? 11.0 : ($isEmerald ? 19.0 : 17.0),
            'logo_left_size'   => 52.0,
            'show_logo_center' => !$isCustom,
            'logo_center_x'    => 50.0,
            'logo_center_y'    => $isExec ? 11.0 : ($isEmerald ? 19.0 : 17.0),
            'logo_center_size' => 54.0,
            'show_logo_right'  => !$isCustom,
            'logo_right_x'     => 82.0,
            'logo_right_y'     => $isExec ? 11.0 : ($isEmerald ? 19.0 : 17.0),
            'logo_right_size'  => 52.0,
            'show_organizer'   => !$isCustom,
            'org_x'            => 50.0,
            'org_y'            => $isExec ? 9.5 : ($isEmerald ? 26.5 : 25.0),
            'org_size'         => 11.0,
            'show_title'       => !$isCustom,
            'title_x'          => 50.0,
            'title_y'          => $isExec ? 15.5 : ($isEmerald ? 34.5 : 33.5),
            'title_size'       => $isExec ? 25.0 : 29.0,
            'show_subtitle'    => !$isCustom,
            'subtitle_x'       => 50.0,
            'subtitle_y'       => $isExec ? 28.0 : ($isEmerald ? 43.0 : 42.0),
            'subtitle_size'    => 10.5,
            'show_name'        => true,
            'name_x'           => 50.0,
            'name_y'           => $isCustom ? 49.5 : ($isExec ? 37.5 : ($isEmerald ? 50.5 : 50.0)),
            'name_size'        => 42.0,
            'show_name_line'   => !$isCustom,
            'name_line_width'  => 456.0,
            'show_body'        => !$isCustom,
            'body_x'           => 50.0,
            'body_y'           => $isExec ? 48.0 : ($isEmerald ? 61.0 : 60.5),
            'body_size'        => 12.2,
            'body_width'       => 620.0,
            'show_sl'          => true,
            'sl_x'             => 89.0,
            'sl_y'             => ($isExec || $isEmerald) ? 5.5 : 7.8,
            'sl_size'          => 9.5,
            'show_qr'          => true,
            'qr_x'             => $qrX,
            'qr_y'             => 84.5,
            'qr_size'          => 64.0,
            'show_signatures'  => !$isCustom,
            'sig_scale'        => 100.0,
            'sig1_x'           => $sig1X,
            'sig1_y'           => 84.5,
            'sig2_x'           => $sig2X,
            'sig2_y'           => 84.5,
            'sig3_x'           => $sig3X,
            'sig3_y'           => 84.5,
        ];
    }

    /**
     * Sanitize and clamp any layout array (handling backward compatibility for older keys).
     *
     * @param array $raw
     * @param string $style
     * @param int $sigCount
     * @return array
     */
    public static function sanitizeLayout(array $raw, $style = 'sqat', $sigCount = 2)
    {
        $def = self::defaultLayout($style, $sigCount);

        // Backward compatibility mapping
        if (array_key_exists('show_logos', $raw)) {
            $lg = (bool)$raw['show_logos'];
            if (!array_key_exists('show_logo_left', $raw)) $raw['show_logo_left'] = $lg;
            if (!array_key_exists('show_logo_center', $raw)) $raw['show_logo_center'] = $lg;
            if (!array_key_exists('show_logo_right', $raw)) $raw['show_logo_right'] = $lg;
        }
        if (isset($raw['sig_y'])) {
            if (!isset($raw['sig1_y'])) $raw['sig1_y'] = $raw['sig_y'];
            if (!isset($raw['sig2_y'])) $raw['sig2_y'] = $raw['sig_y'];
            if (!isset($raw['sig3_y'])) $raw['sig3_y'] = $raw['sig_y'];
        }

        $boolKeys = [
            'show_border', 'show_divider',
            'show_logo_left', 'show_logo_center', 'show_logo_right',
            'show_organizer', 'show_title', 'show_subtitle',
            'show_name', 'show_name_line', 'show_body',
            'show_sl', 'show_qr', 'show_signatures',
        ];
        $out = $def;
        foreach ($boolKeys as $bk) {
            if (array_key_exists($bk, $raw)) {
                $out[$bk] = (bool)$raw[$bk];
            }
        }

        $ranges = [
            'logo_left_x'      => [4, 96],   'logo_left_y'      => [3, 96],   'logo_left_size'   => [20, 110],
            'logo_center_x'    => [4, 96],   'logo_center_y'    => [3, 96],   'logo_center_size' => [20, 110],
            'logo_right_x'     => [4, 96],   'logo_right_y'     => [3, 96],   'logo_right_size'  => [20, 110],
            'org_x'            => [4, 96],   'org_y'            => [3, 96],   'org_size'         => [7, 24],
            'title_x'          => [4, 96],   'title_y'          => [3, 96],   'title_size'       => [14, 48],
            'subtitle_x'       => [4, 96],   'subtitle_y'       => [3, 96],   'subtitle_size'    => [7, 22],
            'name_x'           => [4, 96],   'name_y'           => [3, 96],   'name_size'        => [18, 76],
            'name_line_width'  => [120, 680],
            'body_x'           => [4, 96],   'body_y'           => [3, 96],   'body_size'        => [8, 22],
            'body_width'       => [220, 740],
            'sl_x'             => [4, 96],   'sl_y'             => [3, 96],   'sl_size'          => [7, 20],
            'qr_x'             => [4, 96],   'qr_y'             => [3, 96],   'qr_size'          => [36, 120],
            'sig_scale'        => [55, 145],
            'sig1_x'           => [4, 96],   'sig1_y'           => [3, 96],
            'sig2_x'           => [4, 96],   'sig2_y'           => [3, 96],
            'sig3_x'           => [4, 96],   'sig3_y'           => [3, 96],
        ];
        foreach ($ranges as $rk => $bounds) {
            if (isset($raw[$rk]) && is_numeric($raw[$rk])) {
                $out[$rk] = max((float)$bounds[0], min((float)$bounds[1], (float)$raw[$rk]));
            }
        }

        return $out;
    }

    /**
     * Parse layout configuration JSON from program row.
     *
     * @param array $program
     * @param int $sigCount
     * @return array
     */
    public static function parseLayout(array $program, $sigCount = 2)
    {
        $raw = [];
        if (!empty($program['layout_json'])) {
            $decoded = is_array($program['layout_json'])
                ? $program['layout_json']
                : json_decode((string)$program['layout_json'], true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }
        $style = strtolower(trim((string)($program['template_style'] ?? 'sqat')));
        $layout = self::sanitizeLayout($raw, $style, $sigCount);
        if (!array_key_exists('show_qr', $raw) && array_key_exists('show_qr', $program)) {
            $layout['show_qr'] = !empty($program['show_qr']);
        }
        return $layout;
    }

    /**
     * Generate raw PDF bytes for a certificate.
     *
     * @param array $program
     * @param array $signatories
     * @param array $participant
     * @param string $verifyUrl
     * @return string
     */
    public static function generate(array $program, array $signatories, array $participant, $verifyUrl = '')
    {
        $style = strtolower(trim((string)($program['template_style'] ?? 'sqat')));
        $validStyles = ['sqat', 'royal', 'geometric', 'emerald', 'academic', 'minimal', 'classic', 'modern', 'executive', 'custom'];
        if (!in_array($style, $validStyles, true)) {
            $style = 'sqat';
        }

        $primaryHex = $program['primary_color'] ?? '#142b72';
        $accentHex  = $program['accent_color'] ?? '#d49e2a';
        list($pr, $pg, $pb) = self::hexToRgb($primaryHex);
        list($ar, $ag, $ab) = self::hexToRgb($accentHex);

        $sigList = array_slice(array_values($signatories), 0, 3);
        $layout = self::parseLayout($program, count($sigList));

        $nameFont  = strtolower(trim((string)($program['name_font'] ?? 'script')));
        $showWaves = isset($program['show_waves']) ? (bool)$program['show_waves'] : true;
        $bgOpacity = isset($program['bg_opacity']) ? max(10, min(100, (int)$program['bg_opacity'])) : 100;

        $xObjects = [];
        $xObjIdx = 0;

        // 1. Optional Background Image
        $bgXObjName = null;
        $bgRel = trim((string)($program['background_image'] ?? ''));
        if ($bgRel !== '') {
            $bgAbs = PUBLIC_PATH . '/' . ltrim($bgRel, '/');
            if (is_file($bgAbs)) {
                $bgData = ImageOptimizer::getBlendedBackgroundJpeg($bgAbs, $bgOpacity);
                if ($bgData) {
                    $xObjIdx++;
                    $bgXObjName = 'Im' . $xObjIdx;
                    $xObjects[$bgXObjName] = [
                        'type' => 'jpeg',
                        'w'    => $bgData['w'],
                        'h'    => $bgData['h'],
                        'data' => $bgData['data'],
                        'mask' => null,
                    ];
                }
            }
        }

        // 2. Logos (Left, Center, Right)
        $logos = ['left' => null, 'center' => null, 'right' => null];
        $logoCols = [
            'left'   => ['col' => 'logo_left',   'show' => $layout['show_logo_left']],
            'center' => ['col' => 'logo_center', 'show' => $layout['show_logo_center']],
            'right'  => ['col' => 'logo_right',  'show' => $layout['show_logo_right']],
        ];
        foreach ($logoCols as $pos => $cfg) {
            if ($cfg['show'] && !empty($program[$cfg['col']])) {
                $abs = PUBLIC_PATH . '/' . ltrim((string)$program[$cfg['col']], '/');
                if (is_file($abs)) {
                    $img = self::prepareImageXObject($abs);
                    if ($img) {
                        $xObjIdx++;
                        $logos[$pos] = ['name' => 'Im' . $xObjIdx, 'w' => $img['w'], 'h' => $img['h']];
                        $xObjects['Im' . $xObjIdx] = $img;
                    }
                }
            }
        }

        // 3. Signatories (1..3)
        $activeSigs = $layout['show_signatures'] ? $sigList : [];
        $sigImgs = [];
        foreach ($activeSigs as $idx => $sig) {
            $sigImgs[$idx] = null;
            if (!empty($sig['signature_image'])) {
                $abs = PUBLIC_PATH . '/' . ltrim((string)$sig['signature_image'], '/');
                if (is_file($abs)) {
                    $img = self::prepareImageXObject($abs);
                    if ($img) {
                        $xObjIdx++;
                        $sigImgs[$idx] = ['name' => 'Im' . $xObjIdx, 'w' => $img['w'], 'h' => $img['h']];
                        $xObjects['Im' . $xObjIdx] = $img;
                    }
                }
            }
        }

        // 4. Optional Great Vibes Script Name XObject
        $displayName = trim((string)($participant['certificate_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string)($participant['full_name'] ?? 'Participant'));
        }
        $nameScriptObj = null;
        if ($layout['show_name'] && $nameFont === 'script' && $displayName !== '') {
            $scriptImg = self::renderScriptNameXObject($displayName, $pr, $pg, $pb);
            if ($scriptImg) {
                $xObjIdx++;
                $nameScriptObj = ['name' => 'Im' . $xObjIdx, 'w' => $scriptImg['w'], 'h' => $scriptImg['h']];
                $xObjects['Im' . $xObjIdx] = $scriptImg;
            }
        }

        $s = '';

        // White base canvas
        $s .= sprintf("1 1 1 rg 0 0 %.2f %.2f re f\n", self::PAGE_W, self::PAGE_H);

        // Background image layer
        if ($bgXObjName !== null) {
            $s .= "q\n" . sprintf('%.2f 0 0 %.2f 0 0 cm', self::PAGE_W, self::PAGE_H) . "\n/{$bgXObjName} Do\nQ\n";
        }

        // Vector backdrop / borders
        if ($style === 'sqat') {
            $s .= self::drawSqatBackdrop($pr, $pg, $pb, $ar, $ag, $ab, $showWaves && ($bgXObjName === null || $bgOpacity < 85), $layout['show_border']);
        } elseif ($style !== 'custom' && $layout['show_border']) {
            $s .= self::drawTemplateBackdrop($style, $pr, $pg, $pb, $ar, $ag, $ab, $bgXObjName !== null);
        } elseif ($style === 'custom' && $layout['show_border']) {
            $s .= self::drawSqatBackdrop($pr, $pg, $pb, $ar, $ag, $ab, false, true);
        }

        // SL Number (center-anchored)
        $slCode = trim((string)($participant['sl_code'] ?? 'CERT-0001'));
        if ($layout['show_sl'] && $slCode !== '') {
            $slLabel = 'SL: ' . $slCode;
            $slSize = (float)$layout['sl_size'];
            $slX = self::pctX($layout['sl_x']);
            $slY = self::pctY($layout['sl_y']) - ($slSize * 0.34);

            if ($style === 'classic' || $style === 'modern' || $style === 'geometric' || $style === 'minimal') {
                $pillW = max(95.0, self::measureTextWidth($slLabel, $slSize, 'F6') + 22.0);
                $pillH = $slSize + 10.0;
                $s .= self::drawRoundedPill($slX - ($pillW / 2.0), $slY - 4.0, $pillW, $pillH, [$pr, $pg, $pb]);
                $s .= self::drawTextCentered('F6', $slSize, $slX, $slY, $slLabel, [1, 1, 1]);
            } elseif (($style === 'executive' && $layout['show_border'] && $layout['sl_y'] < 20.0) || ($style === 'emerald' && $layout['show_border'] && $layout['sl_y'] < 10.0)) {
                $s .= self::drawTextCentered('F2', $slSize, $slX, $slY, $slLabel, [0.95, 0.96, 0.99]);
            } else {
                $s .= self::drawTextCentered('F2', $slSize, $slX, $slY, $slLabel, [0.12, 0.16, 0.25]);
            }
        }

        // Logos (Left, Center, Right) — center-anchored
        foreach (['left', 'center', 'right'] as $pos) {
            $obj = $logos[$pos];
            if ($obj === null) {
                continue;
            }
            $maxH = (float)$layout['logo_' . $pos . '_size'];
            $maxW = $maxH * 3.0;
            list($dw, $dh) = self::fitBox($obj['w'], $obj['h'], $maxW, $maxH);
            $lx = self::pctX($layout['logo_' . $pos . '_x']) - ($dw / 2.0);
            $ly = self::pctY($layout['logo_' . $pos . '_y']) - ($dh / 2.0);
            $s .= self::drawXObject($obj['name'], $lx, $ly, $dw, $dh);
        }

        // Organizer Name
        $organizerName = trim((string)($program['organizer_name'] ?? ''));
        if ($layout['show_organizer'] && $organizerName !== '') {
            $orgSize = (float)$layout['org_size'];
            $orgX = self::pctX($layout['org_x']);
            $orgY = self::pctY($layout['org_y']) - ($orgSize * 0.34);
            $s .= self::drawTextCentered('F2', $orgSize, $orgX, $orgY, strtoupper($organizerName), [$ar, $ag, $ab]);
        }

        // Heading / Certificate Title + Gold Divider
        $certTitle = trim((string)($program['certificate_title'] ?? 'Certificate of Participation'));
        if ($layout['show_title'] && $certTitle !== '') {
            $titleSize = (float)$layout['title_size'];
            $titleX = self::pctX($layout['title_x']);
            $titleY = self::pctY($layout['title_y']) - ($titleSize * 0.32);

            if ($style === 'executive' && $layout['show_border'] && $layout['title_y'] < 21.0) {
                $s .= self::drawTextCentered('F4', $titleSize, $titleX, $titleY, strtoupper($certTitle), [1, 1, 1]);
            } elseif (in_array($style, ['sqat', 'custom', 'geometric', 'minimal', 'emerald'], true)) {
                $s .= self::drawTextCentered('F2', $titleSize, $titleX, $titleY, $certTitle, [$pr, $pg, $pb]);
            } else {
                $s .= self::drawTextCentered('F4', $titleSize, $titleX, $titleY, strtoupper($certTitle), [$pr, $pg, $pb]);
            }

            if ($layout['show_divider']) {
                $divY = $titleY - max(14.0, $titleSize * 0.68);
                if (in_array($style, ['sqat', 'custom', 'royal', 'academic'], true)) {
                    $s .= self::drawGoldFiligreeDivider($titleX, $divY, [$ar, $ag, $ab]);
                } else {
                    $s .= self::drawLine($titleX - 95.0, $divY, $titleX + 95.0, $divY, 1.5, [$ar, $ag, $ab]);
                }
            }
        }

        // Subtitle
        $certSubtitle = strtoupper(trim((string)($program['certificate_subtitle'] ?? 'THIS IS TO CERTIFY THAT')));
        if ($layout['show_subtitle'] && $certSubtitle !== '') {
            $subSize = (float)$layout['subtitle_size'];
            $subX = self::pctX($layout['subtitle_x']);
            $subY = self::pctY($layout['subtitle_y']) - ($subSize * 0.34);
            $trackedSub = ($style === 'sqat' || $style === 'custom') ? self::wideTrack($certSubtitle) : $certSubtitle;
            $s .= self::drawTextCentered('F1', $subSize, $subX, $subY, $trackedSub, [0.22, 0.28, 0.42]);
        }

        // Participant Name + Optional Underline (center-anchored)
        if ($layout['show_name'] && $displayName !== '') {
            $nameCenterX = self::pctX($layout['name_x']);
            $nameCenterY = self::pctY($layout['name_y']);
            $nameSize = (float)$layout['name_size'];

            if ($nameScriptObj !== null) {
                $targetMaxW = 500.0;
                list($dw, $dh) = self::fitBox($nameScriptObj['w'], $nameScriptObj['h'], $targetMaxW, $nameSize);
                $nx = $nameCenterX - ($dw / 2.0);
                $ny = $nameCenterY - ($dh / 2.0);
                $s .= self::drawXObject($nameScriptObj['name'], $nx, $ny, $dw, $dh);
            } elseif ($nameFont === 'sans') {
                $nfSize = self::fitFontSize('F2', $displayName, $nameSize * 0.80, 14.0, 560.0);
                $s .= self::drawTextCentered('F2', $nfSize, $nameCenterX, $nameCenterY - ($nfSize * 0.32), $displayName, [$pr, $pg, $pb]);
            } else {
                $nfSize = self::fitFontSize('F5', $displayName, $nameSize * 0.88, 14.0, 580.0);
                $s .= self::drawTextCentered('F5', $nfSize, $nameCenterX, $nameCenterY - ($nfSize * 0.32), $displayName, [$pr, $pg, $pb]);
            }

            if ($layout['show_name_line']) {
                $ruleHalfW = (float)$layout['name_line_width'] / 2.0;
                $ruleY = $nameCenterY - max(16.0, $nameSize * 0.50);
                $lineColor = ($style === 'sqat' || $style === 'custom') ? [0.16, 0.24, 0.48] : [$ar, $ag, $ab];
                $s .= self::drawLine($nameCenterX - $ruleHalfW, $ruleY, $nameCenterX + $ruleHalfW, $ruleY, 1.0, $lineColor);
            }
        }

        // Rich Multi-Paragraph Body Copy (center-anchored horizontally, top-anchored at body_y)
        if ($layout['show_body']) {
            $bodyTemplate = trim((string)($program['body_text'] ?? ''));
            if ($bodyTemplate === '') {
                $bodyTemplate = 'has participated in **{{program}}** held on {{date}} at {{venue}}.';
            }
            $bodyRendered = self::replacePlaceholders($bodyTemplate, $program, $participant);
            $bodyCenterX = self::pctX($layout['body_x']);
            $bodySize = (float)$layout['body_size'];
            $bodyWidth = (float)$layout['body_width'];
            $curY = self::pctY($layout['body_y']);
            $paragraphs = preg_split('/\r?\n\s*\r?\n/', trim($bodyRendered));
            $lineHeight = $bodySize * 1.48;
            $paraGap = $bodySize * 0.72;

            foreach ($paragraphs as $pIdx => $para) {
                if ($pIdx > 0) {
                    $curY -= $paraGap;
                }
                $manualLines = preg_split('/\r?\n/', trim($para));
                foreach ($manualLines as $mLine) {
                    $wrappedLines = self::wrapRichLine(trim($mLine), $bodySize, $bodyWidth);
                    foreach ($wrappedLines as $segments) {
                        if ($curY < 28.0) {
                            break 3;
                        }
                        $s .= self::drawRichLineCentered($segments, $bodySize, $bodyCenterX, $curY, [0.18, 0.22, 0.30]);
                        $curY -= $lineHeight;
                    }
                }
            }
        }

        // Individual Signatories (#1, #2, #3)
        if ($layout['show_signatures'] && !empty($activeSigs)) {
            $sigScale = ((float)$layout['sig_scale']) / 100.0;
            foreach ($activeSigs as $idx => $sig) {
                $slotNum = $idx + 1;
                $cx = self::pctX($layout['sig' . $slotNum . '_x']);
                $cy = self::pctY($layout['sig' . $slotNum . '_y']);
                $lineY = $cy - (8.0 * $sigScale);

                $sigImg = isset($sigImgs[$idx]) ? $sigImgs[$idx] : null;
                if ($sigImg !== null) {
                    list($dw, $dh) = self::fitBox($sigImg['w'], $sigImg['h'], 135.0 * $sigScale, 44.0 * $sigScale);
                    $s .= self::drawXObject($sigImg['name'], $cx - ($dw / 2.0), $lineY + 2.0, $dw, $dh);
                }

                $halfLine = 95.0 * $sigScale;
                $s .= self::drawLine($cx - $halfLine, $lineY, $cx + $halfLine, $lineY, 0.9, [0.22, 0.28, 0.44]);
                $nameSz = max(7.5, 10.5 * $sigScale);
                $titleSz = max(6.5, 9.0 * $sigScale);
                $s .= self::drawTextCentered('F2', $nameSz, $cx, $lineY - (14.5 * $sigScale), trim((string)($sig['name'] ?? '')), [$pr, $pg, $pb]);

                $titleOrg = trim((string)($sig['title'] ?? ''));
                if (!empty($sig['organization'])) {
                    $titleOrg .= ($titleOrg !== '' ? ', ' : '') . trim((string)$sig['organization']);
                }
                if ($titleOrg !== '') {
                    $s .= self::drawTextCentered('F1', $titleSz, $cx, $lineY - (27.5 * $sigScale), $titleOrg, [0.36, 0.42, 0.50]);
                }
            }
        }

        // Vector QR Code
        $showQr = !empty($layout['show_qr']) && (!array_key_exists('show_qr', $program) || !empty($program['show_qr'])) && $verifyUrl !== '';
        if ($showQr) {
            try {
                $matrix = QrCode::generateMatrix($verifyUrl);
                $qrX = self::pctX($layout['qr_x']);
                $qrY = self::pctY($layout['qr_y']);
                $qrSize = (float)$layout['qr_size'];
                $s .= self::drawVectorQr($matrix, $qrX, $qrY, $qrSize, [$pr, $pg, $pb]);
            } catch (\Throwable $e) {
                // Skip QR if URL exceeds capacity
            }
        }

        return self::assemblePdf($s, $xObjects);
    }

    /**
     * Replace dynamic placeholders in template text.
     */
    public static function replacePlaceholders($template, array $program, array $participant)
    {
        $displayName = trim((string)($participant['certificate_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string)($participant['full_name'] ?? ''));
        }
        $replacements = [
            '{{name}}'         => $displayName,
            '{{program}}'      => trim((string)($program['name'] ?? '')),
            '{{subtitle}}'     => trim((string)($program['subtitle'] ?? '')),
            '{{organizer}}'    => trim((string)($program['organizer_name'] ?? '')),
            '{{date}}'         => trim((string)($program['event_date'] ?? '')),
            '{{venue}}'        => trim((string)($program['venue'] ?? '')),
            '{{organization}}' => trim((string)($participant['organization'] ?? '')),
            '{{designation}}'  => trim((string)($participant['designation'] ?? '')),
            '{{role}}'         => trim((string)($participant['role'] ?? 'Participant')),
            '{{sl}}'           => trim((string)($participant['sl_code'] ?? '')),
        ];
        return str_replace(array_keys($replacements), array_values($replacements), (string)$template);
    }

    /**
     * Draw Symposium Classic (SQAT Style) side waves + corner-notched double border + gold corner squares.
     */
    protected static function drawSqatBackdrop($pr, $pg, $pb, $ar, $ag, $ab, $drawWaves, $drawBorder)
    {
        $w = self::PAGE_W;
        $h = self::PAGE_H;
        $out = '';

        if ($drawWaves) {
            $out .= sprintf(
                "0.945 0.973 0.996 rg 0 0 m 0 %.2f l 150 %.2f l 58 %.2f 120 %.2f 215 0 c 0 0 l f\n",
                $h, $h, $h * 0.62, $h * 0.25
            );
            $out .= sprintf(
                "0.906 0.953 0.992 rg 0 0 m 0 %.2f l 20 %.2f 105 %.2f 168 0 c 0 0 l f\n",
                $h * 0.92, $h * 0.60, $h * 0.24
            );
            $out .= sprintf(
                "0.865 0.929 0.988 rg 0 0 m 0 %.2f l 12 %.2f 75 %.2f 122 0 c 0 0 l f\n",
                $h * 0.78, $h * 0.45, $h * 0.16
            );

            $out .= sprintf(
                "0.945 0.973 0.996 rg %.2f 0 m %.2f %.2f l %.2f %.2f l %.2f %.2f %.2f %.2f %.2f 0 c %.2f 0 l f\n",
                $w, $w, $h, $w - 150, $h, $w - 58, $h * 0.62, $w - 120, $h * 0.25, $w - 215, $w
            );
            $out .= sprintf(
                "0.906 0.953 0.992 rg %.2f 0 m %.2f %.2f l %.2f %.2f %.2f %.2f %.2f 0 c %.2f 0 l f\n",
                $w, $w, $h * 0.92, $w - 20, $h * 0.60, $w - 105, $h * 0.24, $w - 168, $w
            );
            $out .= sprintf(
                "0.865 0.929 0.988 rg %.2f 0 m %.2f %.2f l %.2f %.2f %.2f %.2f %.2f 0 c %.2f 0 l f\n",
                $w, $w, $h * 0.78, $w - 12, $h * 0.45, $w - 75, $h * 0.16, $w - 122, $w
            );
        }

        if ($drawBorder) {
            $m = 18.0;
            $n = 14.0;
            $out .= sprintf("%.3F %.3F %.3F RG 2.4 w\n", $pr, $pg, $pb);
            $out .= self::notchedRectPath($m, $m, $w - $m, $h - $m, $n) . " S\n";

            $m2 = 25.0;
            $n2 = 11.0;
            $out .= sprintf("%.3F %.3F %.3F RG 1.2 w\n", $ar, $ag, $ab);
            $out .= self::notchedRectPath($m2, $m2, $w - $m2, $h - $m2, $n2) . " S\n";

            $sq = 9.0;
            $out .= sprintf("%.3F %.3F %.3F rg\n", $ar, $ag, $ab);
            $out .= sprintf("%.2f %.2f %.2f %.2f re f\n", $m, $h - $m - $sq, $sq, $sq);
            $out .= sprintf("%.2f %.2f %.2f %.2f re f\n", $w - $m - $sq, $h - $m - $sq, $sq, $sq);
            $out .= sprintf("%.2f %.2f %.2f %.2f re f\n", $m, $m, $sq, $sq);
            $out .= sprintf("%.2f %.2f %.2f %.2f re f\n", $w - $m - $sq, $m, $sq, $sq);
        }

        return $out;
    }

    protected static function notchedRectPath($x1, $y1, $x2, $y2, $n)
    {
        return sprintf(
            "%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l "
            . "%.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l h",
            $x1 + $n, $y1,
            $x2 - $n, $y1,
            $x2 - $n, $y1 + $n,
            $x2, $y1 + $n,
            $x2, $y2 - $n,
            $x2 - $n, $y2 - $n,
            $x2 - $n, $y2,
            $x1 + $n, $y2,
            $x1 + $n, $y2 - $n,
            $x1, $y2 - $n,
            $x1, $y1 + $n,
            $x1 + $n, $y1 + $n,
            $x1 + $n, $y1
        );
    }

    protected static function drawGoldFiligreeDivider($cx, $y, array $rgb)
    {
        $out = '';
        $r = $rgb[0];
        $g = $rgb[1];
        $b = $rgb[2];

        $out .= sprintf("%.3F %.3F %.3F RG 0.9 w %.2f %.2f m %.2f %.2f l S\n", $r, $g, $b, $cx - 175.0, $y, $cx - 28.0, $y);
        $out .= sprintf("%.3F %.3F %.3F RG 0.9 w %.2f %.2f m %.2f %.2f l S\n", $r, $g, $b, $cx + 28.0, $y, $cx + 175.0, $y);

        $out .= sprintf(
            "%.3F %.3F %.3F rg %.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f\n",
            $r, $g, $b,
            $cx, $y + 7.0,
            $cx + 7.0, $y,
            $cx, $y - 7.0,
            $cx - 7.0, $y
        );

        foreach ([-1, 1] as $dir) {
            $ox = $cx + ($dir * 16.0);
            $out .= sprintf(
                "%.3F %.3F %.3F RG 1.1 w %.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c S\n",
                $r, $g, $b,
                $cx + ($dir * 7.0), $y,
                $ox - ($dir * 2.0), $y + 9.0,
                $ox + ($dir * 8.0), $y + 8.0,
                $ox + ($dir * 12.0), $y + 1.0
            );
            $out .= sprintf(
                "%.3F %.3F %.3F RG 1.1 w %.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c S\n",
                $r, $g, $b,
                $cx + ($dir * 7.0), $y,
                $ox - ($dir * 2.0), $y - 9.0,
                $ox + ($dir * 8.0), $y - 8.0,
                $ox + ($dir * 12.0), $y - 1.0
            );
            $dotX = $cx + ($dir * 24.0);
            $out .= sprintf(
                "%.3F %.3F %.3F rg %.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f\n",
                $r, $g, $b,
                $dotX, $y + 3.0, $dotX + ($dir * 4.0), $y, $dotX, $y - 3.0, $dotX - ($dir * 2.0), $y
            );
        }

        return $out;
    }

    protected static function drawTemplateBackdrop($style, $pr, $pg, $pb, $ar, $ag, $ab, $hasBackground)
    {
        $w = self::PAGE_W;
        $h = self::PAGE_H;
        $out = '';

        if ($style === 'royal') {
            if (!$hasBackground) {
                $out .= "0.996 0.992 0.976 rg 0 0 {$w} {$h} re f\n";
            }
            $out .= sprintf("%.3F %.3F %.3F RG 2.4 w 20 20 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 40, $h - 40);
            $out .= sprintf("%.3F %.3F %.3F RG 1.1 w 28 28 %.2f %.2f re S\n", $ar, $ag, $ab, $w - 56, $h - 56);
            // Top-left vertical ribbon bookmark
            $out .= sprintf("%.3F %.3F %.3F rg 56 %.2f m 96 %.2f l 96 %.2f l 76 %.2f l 56 %.2f l f\n", $pr, $pg, $pb, $h, $h, $h - 122, $h - 104, $h - 122);
            $out .= sprintf("%.3F %.3F %.3F rg 59 %.2f 3 %.2f re f\n", $ar, $ag, $ab, $h - 118, 118);
            $out .= sprintf("%.3F %.3F %.3F rg 90 %.2f 3 %.2f re f\n", $ar, $ag, $ab, $h - 118, 118);
            // 12-point vector gold rosette seal
            $sx = 76.0;
            $sy = $h - 102.0;
            $pts = 24;
            $out .= sprintf("%.3F %.3F %.3F rg ", $ar, $ag, $ab);
            for ($i = 0; $i < $pts; $i++) {
                $rad = ($i % 2 === 0) ? 22.0 : 17.0;
                $ang = ($i * 2 * M_PI) / $pts;
                $px = $sx + cos($ang) * $rad;
                $py = $sy + sin($ang) * $rad;
                $out .= sprintf("%.2f %.2f %s ", $px, $py, ($i === 0 ? 'm' : 'l'));
            }
            $out .= "f\n";
            $out .= self::drawCircleFill($sx, $sy, 12.5, [$pr, $pg, $pb]);
            $out .= self::drawCircleStroke($sx, $sy, 9.5, 1.2, [$ar, $ag, $ab]);
            return $out;
        }

        if ($style === 'geometric') {
            if (!$hasBackground) {
                $out .= "1 1 1 rg 0 0 {$w} {$h} re f\n";
            }
            // Soft sky tint corner wedges + primary + accent polygons (top-left & bottom-right)
            $out .= sprintf("0.92 0.95 0.99 rg 0 %.2f m 225 %.2f l 0 %.2f l f\n", $h, $h, $h - 205);
            $out .= sprintf("%.3F %.3F %.3F rg 0 %.2f m 155 %.2f l 0 %.2f l f\n", $pr, $pg, $pb, $h, $h, $h - 140);
            $out .= sprintf("%.3F %.3F %.3F rg 0 %.2f m 92 %.2f l 0 %.2f l f\n", $ar, $ag, $ab, $h, $h, $h - 82);

            $out .= sprintf("0.92 0.95 0.99 rg %.2f 0 m %.2f 0 l %.2f 205 l f\n", $w, $w - 225, $w);
            $out .= sprintf("%.3F %.3F %.3F rg %.2f 0 m %.2f 0 l %.2f 140 l f\n", $pr, $pg, $pb, $w, $w - 155, $w);
            $out .= sprintf("%.3F %.3F %.3F rg %.2f 0 m %.2f 0 l %.2f 82 l f\n", $ar, $ag, $ab, $w, $w - 92, $w);

            $out .= sprintf("%.3F %.3F %.3F RG 1.1 w 24 24 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 48, $h - 48);
            return $out;
        }

        if ($style === 'emerald') {
            if (!$hasBackground) {
                $out .= "1 1 1 rg 0 0 {$w} {$h} re f\n";
            }
            // Top sweeping wave banner
            $out .= sprintf(
                "%.3F %.3F %.3F rg 0 %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f %.2f %.2f 0 %.2f c f\n",
                $pr, $pg, $pb,
                $h, $w, $h, $w, $h - 54,
                $w * 0.65, $h - 92, $w * 0.30, $h - 32, $h - 68
            );
            $out .= sprintf(
                "%.3F %.3F %.3F RG 3.0 w 0 %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c S\n",
                $ar, $ag, $ab,
                $h - 70, $w * 0.30, $h - 34, $w * 0.65, $h - 94, $w, $h - 56
            );
            // Bottom sweeping footer wave
            $out .= sprintf(
                "%.3F %.3F %.3F rg 0 0 m %.2f 0 l %.2f 26 l %.2f 52 %.2f 14 0 36 c f\n",
                $pr, $pg, $pb,
                $w, $w, $w * 0.68, $w * 0.32
            );
            $out .= sprintf(
                "%.3F %.3F %.3F RG 2.2 w 0 38 m %.2f 16 %.2f 54 %.2f 28 c S\n",
                $ar, $ag, $ab,
                $w * 0.32, $w * 0.68, $w
            );
            $out .= sprintf("%.3F %.3F %.3F RG 0.8 w 20 20 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 40, $h - 40);
            return $out;
        }

        if ($style === 'academic') {
            if (!$hasBackground) {
                $out .= "0.992 0.980 0.945 rg 0 0 {$w} {$h} re f\n";
            }
            $out .= sprintf("%.3F %.3F %.3F RG 3.2 w 20 20 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 40, $h - 40);
            $out .= sprintf("%.3F %.3F %.3F RG 1.1 w [4 3] 0 d 30 30 %.2f %.2f re S [] 0 d\n", $ar, $ag, $ab, $w - 60, $h - 60);
            $out .= sprintf("%.3F %.3F %.3F RG 0.6 w 36 36 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 72, $h - 72);
            foreach ([[30, 30], [$w - 30, 30], [30, $h - 30], [$w - 30, $h - 30]] as $pt) {
                $cx = $pt[0];
                $cy = $pt[1];
                $out .= sprintf("%.3F %.3F %.3F rg %.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f\n", $pr, $pg, $pb, $cx, $cy + 9, $cx + 9, $cy, $cx, $cy - 9, $cx - 9, $cy);
                $out .= sprintf("%.3F %.3F %.3F rg %.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f\n", $ar, $ag, $ab, $cx, $cy + 5, $cx + 5, $cy, $cx, $cy - 5, $cx - 5, $cy);
            }
            return $out;
        }

        if ($style === 'minimal') {
            if (!$hasBackground) {
                $out .= "1 1 1 rg 0 0 {$w} {$h} re f\n";
            }
            $out .= sprintf("%.3F %.3F %.3F rg 48 %.2f %.2f 3.5 re f\n", $pr, $pg, $pb, $h - 24, $w - 96);
            $out .= sprintf("%.3F %.3F %.3F rg 48 20 %.2f 3.5 re f\n", $pr, $pg, $pb, $w - 96);
            // Crisp corner L-brackets
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w 24 %.2f m 24 %.2f l 58 %.2f l S\n", $ar, $ag, $ab, $h - 56, $h - 22, $h - 22);
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w %.2f %.2f m %.2f %.2f l %.2f %.2f l S\n", $ar, $ag, $ab, $w - 58, $h - 22, $w - 24, $h - 22, $w - 24, $h - 56);
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w 24 56 m 24 22 l 58 22 l S\n", $ar, $ag, $ab);
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w %.2f 22 m %.2f 22 l %.2f 56 l S\n", $ar, $ag, $ab, $w - 58, $w - 24, $w - 24);
            return $out;
        }

        if ($style === 'modern') {
            if (!$hasBackground) {
                $out .= "1 1 1 rg 0 0 {$w} {$h} re f\n";
            }
            $out .= sprintf("%.3F %.3F %.3F rg 0 0 24 %.2f re f\n", $pr, $pg, $pb, $h);
            $out .= sprintf("%.3F %.3F %.3F rg 24 0 6 %.2f re f\n", $ar, $ag, $ab, $h);
            $out .= sprintf("%.3F %.3F %.3F RG 1.2 w 42 22 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 64, $h - 44);
            $out .= sprintf("%.3F %.3F %.3F rg 42 %.2f %.2f 4 re f\n", $ar, $ag, $ab, $h - 26, $w - 64);
            return $out;
        }

        if ($style === 'executive') {
            if (!$hasBackground) {
                $out .= "1 1 1 rg 0 0 {$w} {$h} re f\n";
            }
            $bandH = 128.0;
            $out .= sprintf("%.3F %.3F %.3F rg 0 %.2f %.2f %.2f re f\n", $pr, $pg, $pb, $h - $bandH, $w, $bandH);
            $out .= sprintf("%.3F %.3F %.3F rg 0 %.2f %.2f 4 re f\n", $ar, $ag, $ab, $h - $bandH - 4, $w);
            $out .= sprintf("%.3F %.3F %.3F RG 1.0 w 24 22 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 48, $h - 44);
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w 32 54 m 32 30 l 56 30 l S\n", $ar, $ag, $ab);
            $out .= sprintf("%.3F %.3F %.3F RG 2.2 w %.2f 54 m %.2f 30 l %.2f 30 l S\n", $ar, $ag, $ab, $w - 32, $w - 32, $w - 56);
            return $out;
        }

        if (!$hasBackground) {
            $out .= "0.996 0.992 0.980 rg 0 0 {$w} {$h} re f\n";
        }
        $out .= sprintf("%.3F %.3F %.3F RG 3.0 w 22 22 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 44, $h - 44);
        $out .= sprintf("%.3F %.3F %.3F RG 1.0 w 30 30 %.2f %.2f re S\n", $ar, $ag, $ab, $w - 60, $h - 60);
        $out .= sprintf("%.3F %.3F %.3F RG 0.5 w 35 35 %.2f %.2f re S\n", $pr, $pg, $pb, $w - 70, $h - 70);

        $corners = [[30, 30], [$w - 30, 30], [30, $h - 30], [$w - 30, $h - 30]];
        foreach ($corners as $pt) {
            $cx = $pt[0];
            $cy = $pt[1];
            $out .= sprintf(
                "%.3F %.3F %.3F rg %.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f\n",
                $ar, $ag, $ab,
                $cx, $cy + 8, $cx + 8, $cy, $cx, $cy - 8, $cx - 8, $cy
            );
        }

        return $out;
    }

    protected static function renderScriptNameXObject($text, $pr, $pg, $pb)
    {
        $fontPath = PUBLIC_PATH . '/assets/fonts/GreatVibes-Regular.ttf';
        if (!is_file($fontPath) || !function_exists('imagettftext')) {
            return null;
        }

        $text = trim((string)$text);
        if ($text === '') {
            return null;
        }

        $maxPixelW = 920;
        $fontSize = 64;
        $minSize = 32;
        $bbox = imagettfbbox($fontSize, 0, $fontPath, $text);
        while ($bbox && abs($bbox[4] - $bbox[0]) > $maxPixelW && $fontSize > $minSize) {
            $fontSize -= 2;
            $bbox = imagettfbbox($fontSize, 0, $fontPath, $text);
        }
        if (!$bbox) {
            return null;
        }

        $minX = min($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
        $maxX = max($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
        $minY = min($bbox[1], $bbox[3], $bbox[5], $bbox[7]);
        $maxY = max($bbox[1], $bbox[3], $bbox[5], $bbox[7]);

        $padX = 14;
        $padY = 12;
        $w = max(20, (int)ceil($maxX - $minX) + ($padX * 2));
        $h = max(20, (int)ceil($maxY - $minY) + ($padY * 2));

        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $transparent = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $transparent);
        imagealphablending($im, true);

        $r = max(0, min(255, (int)round($pr * 255)));
        $g = max(0, min(255, (int)round($pg * 255)));
        $b = max(0, min(255, (int)round($pb * 255)));
        $ink = imagecolorallocatealpha($im, $r, $g, $b, 0);

        $drawX = $padX - (int)$minX;
        $drawY = $padY - (int)$minY;
        imagettftext($im, $fontSize, 0, $drawX, $drawY, $ink, $fontPath, $text);

        $xObj = self::gdToFlateXObject($im);
        imagedestroy($im);
        return $xObj;
    }

    protected static function wrapRichLine($lineText, $fontSize, $maxWidth)
    {
        $clean = self::encodePdfText($lineText);
        if ($clean === '') {
            return [];
        }

        $parts = preg_split('/(\*\*.*?\*\*)/', $clean, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $wordTokens = [];
        foreach ($parts as $part) {
            $isBold = (strlen($part) >= 4 && substr($part, 0, 2) === '**' && substr($part, -2) === '**');
            $inner = $isBold ? substr($part, 2, -2) : $part;
            $font = $isBold ? 'F2' : 'F1';
            $pieces = preg_split('/(\s+)/', $inner, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            foreach ($pieces as $piece) {
                $wordTokens[] = ['text' => $piece, 'font' => $font];
            }
        }

        $lines = [];
        $currentLine = [];
        $currentWidth = 0.0;

        foreach ($wordTokens as $tok) {
            $isSpace = (trim($tok['text']) === '');
            if ($isSpace && empty($currentLine)) {
                continue;
            }
            $w = self::measureTextWidth($tok['text'], $fontSize, $tok['font']);
            if (!$isSpace && $currentWidth > 0 && ($currentWidth + $w) > $maxWidth) {
                while (!empty($currentLine) && trim($currentLine[count($currentLine) - 1]['text']) === '') {
                    array_pop($currentLine);
                }
                if (!empty($currentLine)) {
                    $lines[] = $currentLine;
                }
                $currentLine = [$tok];
                $currentWidth = $w;
            } else {
                $currentLine[] = $tok;
                $currentWidth += $w;
            }
        }

        while (!empty($currentLine) && trim($currentLine[count($currentLine) - 1]['text']) === '') {
            array_pop($currentLine);
        }
        if (!empty($currentLine)) {
            $lines[] = $currentLine;
        }

        return $lines;
    }

    protected static function drawRichLineCentered(array $segments, $fontSize, $centerX, $y, array $rgb)
    {
        $totalW = 0.0;
        foreach ($segments as $seg) {
            $totalW += self::measureTextWidth($seg['text'], $fontSize, $seg['font']);
        }
        $x = $centerX - ($totalW / 2.0);
        $out = '';
        foreach ($segments as $seg) {
            $out .= self::drawTextAt($seg['font'], $fontSize, $x, $y, $seg['text'], $rgb);
            $x += self::measureTextWidth($seg['text'], $fontSize, $seg['font']);
        }
        return $out;
    }

    protected static function wideTrack($text)
    {
        $chars = preg_split('//u', trim((string)$text), -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($chars as $ch) {
            $out[] = ($ch === ' ') ? '  ' : $ch;
        }
        return implode(' ', $out);
    }

    protected static function pctX($pct)
    {
        return self::PAGE_W * ($pct / 100.0);
    }

    protected static function pctY($pct)
    {
        return self::PAGE_H * (1.0 - ($pct / 100.0));
    }

    protected static function drawVectorQr(array $matrix, $centerX, $centerY, $boxSize, array $rgb)
    {
        $n = count($matrix);
        if ($n === 0) {
            return '';
        }
        $quietModules = 4;
        $cell = $boxSize / ($n + ($quietModules * 2));
        $pad = $cell * $quietModules;
        $bx = $centerX - ($boxSize / 2.0);
        $by = $centerY - ($boxSize / 2.0);

        $out = '';
        $out .= sprintf("1 1 1 rg %.2f %.2f %.2f %.2f re f\n", $bx, $by, $boxSize, $boxSize);
        $out .= sprintf("0.80 0.84 0.90 RG 0.6 w %.2f %.2f %.2f %.2f re S\n", $bx, $by, $boxSize, $boxSize);

        $out .= sprintf("%.3F %.3F %.3F rg\n", $rgb[0], $rgb[1], $rgb[2]);
        $startX = $bx + $pad;
        $topY = $by + $boxSize - $pad;
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if (!empty($matrix[$r][$c])) {
                    $rx = $startX + ($c * $cell);
                    $ry = $topY - (($r + 1) * $cell);
                    $out .= sprintf("%.2f %.2f %.2f %.2f re ", $rx, $ry, $cell + 0.05, $cell + 0.05);
                }
            }
            $out .= "\n";
        }
        $out .= "f\n";
        $out .= self::drawTextCentered('F1', 6.8, $centerX, $by - 9.0, 'Scan to Verify', [0.35, 0.40, 0.48]);
        return $out;
    }

    protected static function drawRoundedPill($x, $y, $w, $h, array $rgb)
    {
        return sprintf("%.3F %.3F %.3F rg %.2f %.2f %.2f %.2f re f\n", $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h);
    }

    protected static function drawLine($x1, $y1, $x2, $y2, $width, array $rgb)
    {
        return sprintf("%.3F %.3F %.3F RG %.2f w %.2f %.2f m %.2f %.2f l S\n", $rgb[0], $rgb[1], $rgb[2], $width, $x1, $y1, $x2, $y2);
    }

    protected static function circleBezierPath($cx, $cy, $r)
    {
        $k = 0.55228475 * $r;
        return sprintf(
            "%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c",
            $cx + $r, $cy,
            $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
            $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
            $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
            $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy
        );
    }

    protected static function drawCircleFill($cx, $cy, $r, array $rgb)
    {
        return sprintf("%.3F %.3F %.3F rg %s f\n", $rgb[0], $rgb[1], $rgb[2], self::circleBezierPath($cx, $cy, $r));
    }

    protected static function drawCircleStroke($cx, $cy, $r, $width, array $rgb)
    {
        return sprintf("%.3F %.3F %.3F RG %.2f w %s S\n", $rgb[0], $rgb[1], $rgb[2], $width, self::circleBezierPath($cx, $cy, $r));
    }

    protected static function drawXObject($name, $x, $y, $w, $h)
    {
        return sprintf("q\n%.2f 0 0 %.2f %.2f %.2f cm\n/%s Do\nQ\n", $w, $h, $x, $y, $name);
    }

    protected static function drawTextCentered($font, $size, $centerX, $y, $text, array $rgb)
    {
        $clean = self::encodePdfText($text);
        if ($clean === '') {
            return '';
        }
        $width = self::measureTextWidth($clean, $size, $font);
        $x = $centerX - ($width / 2.0);
        return self::drawTextAt($font, $size, $x, $y, $clean, $rgb);
    }

    protected static function drawTextAt($font, $size, $x, $y, $cleanText, array $rgb)
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $cleanText);
        return sprintf(
            "BT\n/%s %.2f Tf\n%.3F %.3F %.3F rg\n1 0 0 1 %.2f %.2f Tm\n(%s) Tj\nET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $escaped
        );
    }

    protected static function fitFontSize($font, $text, $maxSize, $minSize, $maxWidth)
    {
        $clean = self::encodePdfText($text);
        $size = $maxSize;
        while ($size > $minSize) {
            if (self::measureTextWidth($clean, $size, $font) <= $maxWidth) {
                break;
            }
            $size -= 1.0;
        }
        return $size;
    }

    protected static function measureTextWidth($text, $fontSize, $font)
    {
        $sum = 0;
        $len = strlen($text);
        $scaleFactor = ($font === 'F2') ? 1.08 : (($font === 'F4') ? 1.05 : (($font === 'F5') ? 0.96 : 1.0));
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($font === 'F6') {
                $sum += 600;
            } else {
                $sum += isset(self::$charWidths[$ch]) ? self::$charWidths[$ch] : 556;
            }
        }
        return ($sum / 1000.0) * $fontSize * $scaleFactor;
    }

    protected static function encodePdfText($text)
    {
        $text = trim((string)$text);
        $map = [
            "\xE2\x80\x94" => '-', "\xE2\x80\x93" => '-', "\xE2\x80\x98" => "'",
            "\xE2\x80\x99" => "'", "\xE2\x80\x9C" => '"', "\xE2\x80\x9D" => '"',
            "\xE2\x80\xA2" => '*', "\xE2\x80\xA6" => '...',
        ];
        $text = strtr($text, $map);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false && $converted !== '') {
                return $converted;
            }
        }
        return preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    protected static function fitBox($w, $h, $maxW, $maxH)
    {
        $w = max(1, (float)$w);
        $h = max(1, (float)$h);
        $scale = min($maxW / $w, $maxH / $h);
        return [$w * $scale, $h * $scale];
    }

    protected static function hexToRgb($hex)
    {
        $hex = ltrim(trim((string)$hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return [0.078, 0.169, 0.447];
        }
        return [
            hexdec(substr($hex, 0, 2)) / 255.0,
            hexdec(substr($hex, 2, 2)) / 255.0,
            hexdec(substr($hex, 4, 2)) / 255.0,
        ];
    }

    protected static function gdToFlateXObject($im)
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $rgbBytes = '';
        $alphaBytes = '';
        $hasAlpha = false;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($im, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;

                if ($a > 0) {
                    $hasAlpha = true;
                }
                if ($a === 127) {
                    $rgbBytes .= "\xFF\xFF\xFF";
                } else {
                    $rgbBytes .= chr($r) . chr($g) . chr($b);
                }
                $pdfAlpha = (int)round((127 - $a) * 255 / 127);
                $alphaBytes .= chr($pdfAlpha);
            }
        }

        return [
            'type' => 'flate',
            'w'    => $w,
            'h'    => $h,
            'data' => gzcompress($rgbBytes, 9),
            'mask' => $hasAlpha ? gzcompress($alphaBytes, 9) : null,
        ];
    }

    protected static function prepareImageXObject($filePath)
    {
        $info = @getimagesize($filePath);
        if (!$info) {
            return null;
        }
        $w = (int)$info[0];
        $h = (int)$info[1];
        $mime = strtolower((string)($info['mime'] ?? ''));

        if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
            $raw = @file_get_contents($filePath);
            if ($raw === false) {
                return null;
            }
            return [
                'type' => 'jpeg',
                'w'    => $w,
                'h'    => $h,
                'data' => $raw,
                'mask' => null,
            ];
        }

        if ($mime === 'image/png' || $mime === 'image/gif' || $mime === 'image/webp') {
            $im = null;
            if ($mime === 'image/png') {
                $im = @imagecreatefrompng($filePath);
            } elseif ($mime === 'image/gif') {
                $im = @imagecreatefromgif($filePath);
            } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                $im = @imagecreatefromwebp($filePath);
            }
            if (!$im) {
                return null;
            }

            if ($w > 420 || $h > 220) {
                $scale = min(420 / $w, 220 / $h);
                $nw = max(1, (int)round($w * $scale));
                $nh = max(1, (int)round($h * $scale));
                $res = imagecreatetruecolor($nw, $nh);
                imagealphablending($res, false);
                imagesavealpha($res, true);
                $tr = imagecolorallocatealpha($res, 0, 0, 0, 127);
                imagefill($res, 0, 0, $tr);
                imagecopyresampled($res, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($im);
                $im = $res;
            }

            $xObj = self::gdToFlateXObject($im);
            imagedestroy($im);
            return $xObj;
        }

        return null;
    }

    protected static function assemblePdf($contentStream, array $xObjects)
    {
        $compressedStream = gzcompress($contentStream, 9);

        $objects = [];
        $nextId = 1;

        $catalogId = $nextId++;
        $pagesId   = $nextId++;
        $pageId    = $nextId++;
        $contentId = $nextId++;

        $fontIds = [
            'F1' => $nextId++,
            'F2' => $nextId++,
            'F3' => $nextId++,
            'F4' => $nextId++,
            'F5' => $nextId++,
            'F6' => $nextId++,
        ];
        $fontNames = [
            'F1' => 'Helvetica',
            'F2' => 'Helvetica-Bold',
            'F3' => 'Times-Roman',
            'F4' => 'Times-Bold',
            'F5' => 'Times-BoldItalic',
            'F6' => 'Courier-Bold',
        ];

        $xObjIds = [];
        $smaskIds = [];
        foreach ($xObjects as $name => $img) {
            $xObjIds[$name] = $nextId++;
            if (!empty($img['mask'])) {
                $smaskIds[$name] = $nextId++;
            }
        }

        $objects[$catalogId] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";
        $objects[$pagesId]   = "<< /Type /Pages /Kids [{$pageId} 0 R] /Count 1 >>";

        $fontDict = '';
        foreach ($fontIds as $key => $fid) {
            $fontDict .= "/{$key} {$fid} 0 R ";
            $objects[$fid] = "<< /Type /Font /Subtype /Type1 /BaseFont /{$fontNames[$key]} /Encoding /WinAnsiEncoding >>";
        }

        $xObjDict = '';
        foreach ($xObjIds as $name => $xid) {
            $xObjDict .= "/{$name} {$xid} 0 R ";
            $img = $xObjects[$name];
            if ($img['type'] === 'jpeg') {
                $objects[$xid] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($img['data']) . " >>\nstream\n" . $img['data'] . "\nendstream";
            } else {
                $smaskRef = isset($smaskIds[$name]) ? " /SMask {$smaskIds[$name]} 0 R" : '';
                $objects[$xid] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode{$smaskRef} /Length " . strlen($img['data']) . " >>\nstream\n" . $img['data'] . "\nendstream";
                if (isset($smaskIds[$name])) {
                    $sid = $smaskIds[$name];
                    $objects[$sid] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length " . strlen($img['mask']) . " >>\nstream\n" . $img['mask'] . "\nendstream";
                }
            }
        }

        $resources = "<< /Font << {$fontDict}>>" . ($xObjDict !== '' ? " /XObject << {$xObjDict}>>" : '') . " >>";
        $objects[$pageId] = sprintf(
            "<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Resources %s /Contents %d 0 R >>",
            $pagesId, self::PAGE_W, self::PAGE_H, $resources, $contentId
        );
        $objects[$contentId] = "<< /Filter /FlateDecode /Length " . strlen($compressedStream) . " >>\nstream\n" . $compressedStream . "\nendstream";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$totalObjs} /Root {$catalogId} 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
