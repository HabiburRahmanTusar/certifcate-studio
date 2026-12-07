<?php

namespace App\Libraries;

class ImageOptimizer
{
    /**
     * Validate an uploaded file as a real image (rejects fake/disguised scripts).
     *
     * @param array|null $file
     * @param int $maxBytes
     * @return array
     */
    public static function validateUpload($file, $maxBytes = 10485760)
    {
        if (empty($file) || !is_array($file) || (isset($file['error']) && (int)$file['error'] === UPLOAD_ERR_NO_FILE)) {
            return ['hasFile' => false, 'valid' => true, 'error' => null, 'mime' => ''];
        }

        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            return ['hasFile' => true, 'valid' => false, 'error' => 'Upload failed or exceeded server limit.', 'mime' => ''];
        }

        if ((int)($file['size'] ?? 0) > $maxBytes) {
            return ['hasFile' => true, 'valid' => false, 'error' => 'File exceeds maximum upload size limit.', 'mime' => ''];
        }

        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info[0]) || empty($info[1]) || empty($info['mime'])) {
            return ['hasFile' => true, 'valid' => false, 'error' => 'Uploaded file is not a valid image.', 'mime' => ''];
        }

        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
        $mime = strtolower((string)$info['mime']);
        if (!in_array($mime, $allowed, true)) {
            return ['hasFile' => true, 'valid' => false, 'error' => 'Only JPG, PNG, WebP, or GIF images are supported.', 'mime' => ''];
        }

        return ['hasFile' => true, 'valid' => true, 'error' => null, 'mime' => $mime];
    }

    /**
     * Optimize uploaded signature image to compact transparent PNG (max 360x120 px).
     *
     * @param array $file
     * @param string $subDir
     * @return array
     */
    public static function optimizeSignature(array $file, $subDir = 'uploads/signatures')
    {
        return self::processTransparentPng($file, $subDir, 'sig', 360, 120);
    }

    /**
     * Optimize uploaded logo image to compact transparent PNG (max 300x120 px).
     *
     * @param array $file
     * @param string $subDir
     * @return array
     */
    public static function optimizeLogo(array $file, $subDir = 'uploads/logos')
    {
        return self::processTransparentPng($file, $subDir, 'logo', 300, 120);
    }

    /**
     * Optimize uploaded certificate background image to compact JPEG (max 1400x990 px, <= 160 KB target).
     *
     * @param array $file
     * @param string $subDir
     * @return array
     */
    public static function optimizeBackground(array $file, $subDir = 'uploads/backgrounds')
    {
        $check = self::validateUpload($file, 15728640);
        if (!$check['valid']) {
            return ['success' => false, 'error' => $check['error']];
        }
        if (!$check['hasFile']) {
            return ['success' => false, 'error' => 'No file provided.'];
        }

        $src = self::loadGdImage($file['tmp_name'], $check['mime']);
        if (!$src) {
            return ['success' => false, 'error' => 'Could not decode image file.'];
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $maxW = 1400;
        $maxH = 990;
        $scale = min(1.0, $maxW / max(1, $origW), $maxH / max(1, $origH));
        $dstW = max(1, (int)round($origW * $scale));
        $dstH = max(1, (int)round($origH * $scale));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);
        imagedestroy($src);

        $targetDir = PUBLIC_PATH . '/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filename = 'bg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.jpg';
        $destPath = $targetDir . '/' . $filename;

        $quality = 72;
        imagejpeg($canvas, $destPath, $quality);
        if (is_file($destPath) && filesize($destPath) > 163840) {
            imagejpeg($canvas, $destPath, 58);
        }
        imagedestroy($canvas);

        if (!is_file($destPath)) {
            return ['success' => false, 'error' => 'Failed to save background image.'];
        }

        return [
            'success' => true,
            'path'    => trim($subDir, '/') . '/' . $filename,
            'bytes'   => filesize($destPath),
        ];
    }

    /**
     * Load a background image and blend it onto white at the requested opacity (10..100%),
     * returning compact JPEG bytes for PDF /DCTDecode embedding.
     *
     * @param string $absPath
     * @param int $opacityPercent
     * @return array|null ['w' => int, 'h' => int, 'data' => string]
     */
    public static function getBlendedBackgroundJpeg($absPath, $opacityPercent = 100)
    {
        if (!is_file($absPath)) {
            return null;
        }
        $info = @getimagesize($absPath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }
        $w = (int)$info[0];
        $h = (int)$info[1];
        $mime = strtolower((string)($info['mime'] ?? ''));
        $opacity = max(10, min(100, (int)$opacityPercent));

        if ($opacity >= 98 && ($mime === 'image/jpeg' || $mime === 'image/jpg')) {
            $raw = @file_get_contents($absPath);
            if ($raw !== false) {
                return ['w' => $w, 'h' => $h, 'data' => $raw];
            }
        }

        $src = self::loadGdImage($absPath, $mime);
        if (!$src) {
            return null;
        }

        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        if ($opacity >= 98) {
            imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
        } else {
            // Flatten transparent PNG/WebP onto white first, then merge at opacity
            $flat = imagecreatetruecolor($w, $h);
            $w2 = imagecolorallocate($flat, 255, 255, 255);
            imagefill($flat, 0, 0, $w2);
            imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);
            imagecopymerge($canvas, $flat, 0, 0, 0, 0, $w, $h, $opacity);
            imagedestroy($flat);
        }
        imagedestroy($src);

        ob_start();
        imagejpeg($canvas, null, 72);
        $jpegBytes = ob_get_clean();
        imagedestroy($canvas);

        if (!is_string($jpegBytes) || $jpegBytes === '') {
            return null;
        }

        return ['w' => $w, 'h' => $h, 'data' => $jpegBytes];
    }

    /**
     * Generate a tiny, crisp transparent PNG demo signature (~2-4 KB) for seeded sample data.
     *
     * @param string $name
     * @param string $destPath
     * @return bool
     */
    public static function createDemoSignature($name, $destPath)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }
        $dir = dirname($destPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $w = 320;
        $h = 100;
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);
        imagealphablending($img, true);

        $ink = imagecolorallocatealpha($img, 18, 34, 72, 10);
        imagesetthickness($img, 3);

        // Draw smooth deterministic calligraphic wave strokes seeded by name
        $seed = crc32((string)$name);
        $prevX = 36;
        $prevY = 62;
        for ($i = 1; $i <= 18; $i++) {
            $t = $i / 18;
            $nx = (int)(36 + $t * 220 + sin($i * 1.4 + ($seed % 7)) * 8);
            $ny = (int)(54 + sin($i * 1.7 + ($seed % 5)) * 22 - $t * 10);
            imageline($img, $prevX, $prevY, $nx, $ny, $ink);
            $prevX = $nx;
            $prevY = $ny;
        }

        // Elegant underline flourish
        imagesetthickness($img, 2);
        imageline($img, 42, 76, 268, 68, $ink);

        $ok = imagepng($img, $destPath, 9);
        imagedestroy($img);
        return (bool)$ok;
    }

    protected static function processTransparentPng(array $file, $subDir, $prefix, $maxW, $maxH)
    {
        $check = self::validateUpload($file, 10485760);
        if (!$check['valid']) {
            return ['success' => false, 'error' => $check['error']];
        }
        if (!$check['hasFile']) {
            return ['success' => false, 'error' => 'No file provided.'];
        }

        $src = self::loadGdImage($file['tmp_name'], $check['mime']);
        if (!$src) {
            return ['success' => false, 'error' => 'Could not decode image file.'];
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $scale = min(1.0, $maxW / max(1, $origW), $maxH / max(1, $origH));
        $dstW = max(1, (int)round($origW * $scale));
        $dstH = max(1, (int)round($origH * $scale));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        imagealphablending($canvas, true);

        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);
        imagedestroy($src);

        $targetDir = PUBLIC_PATH . '/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.png';
        $destPath = $targetDir . '/' . $filename;

        imagesavealpha($canvas, true);
        imagepng($canvas, $destPath, 9);
        imagedestroy($canvas);

        if (!is_file($destPath)) {
            return ['success' => false, 'error' => 'Failed to save optimized PNG.'];
        }

        return [
            'success' => true,
            'path'    => trim($subDir, '/') . '/' . $filename,
            'bytes'   => filesize($destPath),
        ];
    }

    protected static function loadGdImage($path, $mime)
    {
        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                return @imagecreatefromjpeg($path);
            case 'image/png':
                $img = @imagecreatefrompng($path);
                if ($img) {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                }
                return $img;
            case 'image/webp':
                return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null;
            case 'image/gif':
                return @imagecreatefromgif($path);
            default:
                return null;
        }
    }
}
