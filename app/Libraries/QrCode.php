<?php

namespace App\Libraries;

/**
 * Pure-PHP ISO/IEC 18004 QR Code Matrix Generator (Byte mode, ECC Level M, Versions 1-10).
 * Zero external dependencies and compatible with PHP 7.2+.
 */
class QrCode
{
    /**
     * Error Correction Level M specification per version (1..10):
     * [totalDataBytes, ecBytesPerBlock, group1Blocks, group1DataBytes, group2Blocks, group2DataBytes]
     *
     * @var array
     */
    private static $versionSpecM = [
        1  => [16,  10, 1, 16, 0, 0],
        2  => [28,  16, 1, 28, 0, 0],
        3  => [44,  26, 1, 44, 0, 0],
        4  => [64,  18, 2, 32, 0, 0],
        5  => [86,  24, 2, 43, 0, 0],
        6  => [108, 16, 4, 27, 0, 0],
        7  => [124, 18, 4, 31, 0, 0],
        8  => [154, 22, 2, 38, 2, 39],
        9  => [182, 22, 3, 36, 2, 37],
        10 => [216, 26, 4, 43, 1, 44],
    ];

    /** @var array */
    private static $alignmentPositions = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** @var array */
    private static $remainderBits = [
        1 => 0, 2 => 7, 3 => 7, 4 => 7, 5 => 7, 6 => 7, 7 => 0, 8 => 0, 9 => 0, 10 => 0,
    ];

    /** @var array */
    private static $gfExp = [];

    /** @var array */
    private static $gfLog = [];

    /**
     * Generate a 2D boolean QR matrix (true = dark module, false = light module).
     *
     * @param string $text
     * @return array
     */
    public static function generateMatrix($text)
    {
        self::initGalois();
        $bytes = (string)$text;
        $byteLen = strlen($bytes);

        // Select smallest version (1..10) that fits Byte mode at ECC Level M
        $version = 0;
        for ($v = 1; $v <= 10; $v++) {
            $ccBits = ($v <= 9) ? 8 : 16;
            $capacityBits = self::$versionSpecM[$v][0] * 8;
            $neededBits = 4 + $ccBits + ($byteLen * 8);
            if ($neededBits <= $capacityBits) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            throw new \InvalidArgumentException('QR text too long (max ~213 bytes supported).');
        }

        $spec = self::$versionSpecM[$version];
        $totalDataBytes = $spec[0];
        $ecPerBlock = $spec[1];
        $g1Blocks = $spec[2];
        $g1Data = $spec[3];
        $g2Blocks = $spec[4];
        $g2Data = $spec[5];

        // 1. Encode bit stream (Mode 0100 = Byte)
        $bits = [];
        self::appendBits($bits, 4, 4); // Byte mode
        self::appendBits($bits, $byteLen, ($version <= 9) ? 8 : 16);
        for ($i = 0; $i < $byteLen; $i++) {
            self::appendBits($bits, ord($bytes[$i]), 8);
        }

        $capacityBits = $totalDataBytes * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($bits) < $capacityBits) {
            self::appendBits($bits, $padBytes[$padIdx % 2], 8);
            $padIdx++;
        }

        // Convert bit array to data bytes
        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $val;
        }

        // 2. Split into blocks & compute Reed-Solomon EC bytes
        $blocksData = [];
        $blocksEc = [];
        $offset = 0;
        for ($b = 0; $b < $g1Blocks; $b++) {
            $slice = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $blocksData[] = $slice;
            $blocksEc[] = self::rsCompute($slice, $ecPerBlock);
        }
        for ($b = 0; $b < $g2Blocks; $b++) {
            $slice = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $blocksData[] = $slice;
            $blocksEc[] = self::rsCompute($slice, $ecPerBlock);
        }

        // 3. Interleave data and EC codewords
        $codewords = [];
        $maxDataLen = max($g1Data, $g2Data);
        $numBlocks = count($blocksData);
        for ($i = 0; $i < $maxDataLen; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                if (isset($blocksData[$b][$i])) {
                    $codewords[] = $blocksData[$b][$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $codewords[] = $blocksEc[$b][$i];
            }
        }

        // Convert final codewords to bit stream + remainder bits
        $finalBits = [];
        foreach ($codewords as $cw) {
            self::appendBits($finalBits, $cw, 8);
        }
        for ($r = 0; $r < self::$remainderBits[$version]; $r++) {
            $finalBits[] = 0;
        }

        // 4. Build module grid and test all 8 masks
        $size = 17 + ($version * 4);
        $baseGrid = array_fill(0, $size, array_fill(0, $size, null));
        $isFunc = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($baseGrid, $isFunc, 0, 0);
        self::placeFinder($baseGrid, $isFunc, $size - 7, 0);
        self::placeFinder($baseGrid, $isFunc, 0, $size - 7);
        self::placeSeparators($baseGrid, $isFunc, $size);
        self::placeAlignment($baseGrid, $isFunc, $version);
        self::placeTiming($baseGrid, $isFunc, $size);

        // Dark module at (4*version + 9, 8)
        $baseGrid[(4 * $version) + 9][8] = true;
        $isFunc[(4 * $version) + 9][8] = true;

        // Reserve format info cells
        self::reserveFormatCells($baseGrid, $isFunc, $size);

        // Version info for V7+
        if ($version >= 7) {
            self::placeVersionInfo($baseGrid, $isFunc, $version, $size);
        }

        // Place data bits along zig-zag path
        self::placeDataBits($baseGrid, $isFunc, $finalBits, $size);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestGrid = null;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $baseGrid;
            for ($r = 0; $r < $size; $r++) {
                for ($c = 0; $c < $size; $c++) {
                    if (!$isFunc[$r][$c] && self::maskBit($mask, $r, $c)) {
                        $candidate[$r][$c] = !$candidate[$r][$c];
                    }
                }
            }
            self::applyFormatInfo($candidate, $size, $mask);
            $score = self::evaluatePenalty($candidate, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestGrid = $candidate;
            }
        }

        return $bestGrid;
    }

    private static function appendBits(array &$bits, $val, $len)
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function initGalois()
    {
        if (!empty(self::$gfExp)) {
            return;
        }
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$gfExp[$i] = $x;
            self::$gfLog[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$gfExp[$i] = self::$gfExp[$i - 255];
        }
    }

    private static function gfMul($a, $b)
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::$gfExp[self::$gfLog[$a] + self::$gfLog[$b]];
    }

    private static function rsCompute(array $data, $ecCount)
    {
        // Build generator polynomial of degree $ecCount
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = self::$gfExp[$i];
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= self::gfMul($gen[$j], $factor);
            }
            $gen = $next;
        }

        $res = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $res[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    $res[$i + $j] ^= self::gfMul($gen[$j], $coef);
                }
            }
        }
        return array_slice($res, $dataLen);
    }

    private static function placeFinder(array &$grid, array &$isFunc, $row, $col)
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $dark = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                $grid[$row + $r][$col + $c] = $dark;
                $isFunc[$row + $r][$col + $c] = true;
            }
        }
    }

    private static function placeSeparators(array &$grid, array &$isFunc, $size)
    {
        for ($i = 0; $i < 8; $i++) {
            // Top-left
            $grid[7][$i] = false; $isFunc[7][$i] = true;
            $grid[$i][7] = false; $isFunc[$i][7] = true;
            // Top-right
            $grid[7][$size - 1 - $i] = false; $isFunc[7][$size - 1 - $i] = true;
            $grid[$i][$size - 8] = false; $isFunc[$i][$size - 8] = true;
            // Bottom-left
            $grid[$size - 8][$i] = false; $isFunc[$size - 8][$i] = true;
            $grid[$size - 1 - $i][7] = false; $isFunc[$size - 1 - $i][7] = true;
        }
    }

    private static function placeAlignment(array &$grid, array &$isFunc, $version)
    {
        $pos = self::$alignmentPositions[$version];
        $cnt = count($pos);
        for ($i = 0; $i < $cnt; $i++) {
            for ($j = 0; $j < $cnt; $j++) {
                $r = $pos[$i];
                $c = $pos[$j];
                if ($isFunc[$r][$c]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dark = (abs($dr) === 2 || abs($dc) === 2 || ($dr === 0 && $dc === 0));
                        $grid[$r + $dr][$c + $dc] = $dark;
                        $isFunc[$r + $dr][$c + $dc] = true;
                    }
                }
            }
        }
    }

    private static function placeTiming(array &$grid, array &$isFunc, $size)
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = (($i % 2) === 0);
            if (!$isFunc[6][$i]) {
                $grid[6][$i] = $dark;
                $isFunc[6][$i] = true;
            }
            if (!$isFunc[$i][6]) {
                $grid[$i][6] = $dark;
                $isFunc[$i][6] = true;
            }
        }
    }

    private static function reserveFormatCells(array &$grid, array &$isFunc, $size)
    {
        for ($i = 0; $i <= 8; $i++) {
            if (!$isFunc[8][$i]) {
                $grid[8][$i] = false;
                $isFunc[8][$i] = true;
            }
            if (!$isFunc[$i][8]) {
                $grid[$i][8] = false;
                $isFunc[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $grid[8][$i] = false;
            $isFunc[8][$i] = true;
        }
        for ($i = $size - 7; $i < $size; $i++) {
            $grid[$i][8] = false;
            $isFunc[$i][8] = true;
        }
    }

    private static function placeVersionInfo(array &$grid, array &$isFunc, $version, $size)
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $dark = (($bits >> $i) & 1) === 1;
            $a = (int)floor($i / 3);
            $b = $size - 11 + ($i % 3);
            $grid[$a][$b] = $dark;
            $isFunc[$a][$b] = true;
            $grid[$b][$a] = $dark;
            $isFunc[$b][$a] = true;
        }
    }

    private static function placeDataBits(array &$grid, array $isFunc, array $bits, $size)
    {
        $bitIdx = 0;
        $totalBits = count($bits);
        $up = true;
        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $row = $up ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if (!$isFunc[$row][$c]) {
                        $grid[$row][$c] = ($bitIdx < $totalBits) ? ($bits[$bitIdx] === 1) : false;
                        $bitIdx++;
                    }
                }
            }
            $up = !$up;
        }
    }

    private static function maskBit($mask, $r, $c)
    {
        switch ($mask) {
            case 0: return (($r + $c) % 2) === 0;
            case 1: return ($r % 2) === 0;
            case 2: return ($c % 3) === 0;
            case 3: return (($r + $c) % 3) === 0;
            case 4: return (((int)floor($r / 2) + (int)floor($c / 3)) % 2) === 0;
            case 5: return (($r * $c) % 2 + ($r * $c) % 3) === 0;
            case 6: return (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0;
            case 7: return (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0;
            default: return false;
        }
    }

    private static function applyFormatInfo(array &$grid, $size, $mask)
    {
        // ECC Level M indicator = 00
        $data = (0 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Place first copy
        for ($i = 0; $i <= 5; $i++) {
            $grid[8][$i] = (($bits >> $i) & 1) === 1;
        }
        $grid[8][7] = (($bits >> 6) & 1) === 1;
        $grid[8][8] = (($bits >> 7) & 1) === 1;
        $grid[7][8] = (($bits >> 8) & 1) === 1;
        for ($i = 9; $i < 15; $i++) {
            $grid[14 - $i][8] = (($bits >> $i) & 1) === 1;
        }

        // Place second copy
        for ($i = 0; $i <= 7; $i++) {
            $grid[$size - 1 - $i][8] = (($bits >> $i) & 1) === 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $grid[8][$size - 15 + $i] = (($bits >> $i) & 1) === 1;
        }
    }

    private static function evaluatePenalty(array $grid, $size)
    {
        $penalty = 0;

        // N1: 5+ consecutive same color in row or col
        for ($r = 0; $r < $size; $r++) {
            $run = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($grid[$r][$c] === $grid[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($grid[$r][$c] === $grid[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $penalty += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }
        }

        // N2: 2x2 blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $grid[$r][$c];
                if ($v === $grid[$r][$c + 1] && $v === $grid[$r + 1][$c] && $v === $grid[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        // N4: dark ratio deviation from 50%
        $darkCount = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($grid[$r][$c]) {
                    $darkCount++;
                }
            }
        }
        $total = $size * $size;
        $percent = ($darkCount * 100) / $total;
        $k = (int)floor(abs($percent - 50) / 5);
        $penalty += $k * 10;

        return $penalty;
    }
}
