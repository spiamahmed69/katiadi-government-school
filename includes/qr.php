<?php
/* কটিয়াদি সরকারি স্কুল — সার্ভার-সাইড QR Code (PNG)।
   assets/js/qrcode.js-এর PHP পোর্ট — একই অ্যালগরিদম (Byte mode, ECC level L,
   versions 1–6, Reed–Solomon, মাস্ক মূল্যায়ন, ফরম্যাট তথ্য BCH)।
   কোনো composer / GD / বাইরের API লাগে না: PNG বাইট হাতে বানানো হয়
   (1-bit grayscale, zlib IDAT)। তাই JS বন্ধ থাকলেও, SVG না আঁকলেও,
   যেকোনো ব্রাউজারে <img> হিসেবে QR দেখাবে।
   সর্বোচ্চ ইনপুট 134 বাইট (version 6) — যাচাই URL (~90 বাইট) অনায়াসে ধরে। */

define('KGS_QR_MAX_BYTES', 134);

/* ---------- Galois field GF(256), primitive 0x11D ---------- */
function qr_gf_tables() {
    static $t = null;
    if ($t !== null) return $t;
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x; $log[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) $x ^= 0x11D;
    }
    for ($j = 255; $j < 512; $j++) $exp[$j] = $exp[$j - 255];
    $t = array($exp, $log);
    return $t;
}
function qr_gf_mul($a, $b) {
    if ($a === 0 || $b === 0) return 0;
    list($exp, $log) = qr_gf_tables();
    return $exp[$log[$a] + $log[$b]];
}

/* ---------- Reed–Solomon ---------- */
function qr_rs_generator($degree) {
    $result = array_fill(0, $degree, 0);
    $result[$degree - 1] = 1;
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        for ($j = 0; $j < $degree; $j++) {
            $result[$j] = qr_gf_mul($result[$j], $root);
            if ($j + 1 < $degree) $result[$j] ^= $result[$j + 1];
        }
        $root = qr_gf_mul($root, 0x02);
    }
    return $result;
}
function qr_rs_remainder($data, $divisor) {
    $result = array_fill(0, count($divisor), 0);
    foreach ($data as $b) {
        $factor = $b ^ array_shift($result);
        $result[] = 0;
        foreach ($divisor as $i => $coef) $result[$i] ^= qr_gf_mul($coef, $factor);
    }
    return $result;
}

/* ---------- Version table (ECC level L) ----------
   [totalCodewords, eccPerBlock, [[blockCount, dataCodewords], ...], alignPositions] */
function qr_versions() {
    static $v = null;
    if ($v !== null) return $v;
    $v = array(
        null,
        array('total' => 26,  'ecc' => 7,  'blocks' => array(array(1, 19)),  'align' => array()),
        array('total' => 44,  'ecc' => 10, 'blocks' => array(array(1, 34)),  'align' => array(6, 18)),
        array('total' => 70,  'ecc' => 15, 'blocks' => array(array(1, 55)),  'align' => array(6, 22)),
        array('total' => 100, 'ecc' => 20, 'blocks' => array(array(1, 80)),  'align' => array(6, 26)),
        array('total' => 134, 'ecc' => 26, 'blocks' => array(array(1, 108)), 'align' => array(6, 30)),
        array('total' => 172, 'ecc' => 18, 'blocks' => array(array(2, 68)),  'align' => array(6, 34)),
    );
    return $v;
}
function qr_byte_capacity($v) {
    $vers = qr_versions();
    $dataCw = 0;
    foreach ($vers[$v]['blocks'] as $b) $dataCw += $b[0] * $b[1];
    return (int)floor(($dataCw * 8 - 12) / 8);
}

/* ---------- Mask formulas (x = col, y = row) ---------- */
function qr_mask_fn($mask, $x, $y) {
    switch ($mask) {
        case 0: return ($x + $y) % 2 === 0;
        case 1: return $y % 2 === 0;
        case 2: return $x % 3 === 0;
        case 3: return ($x + $y) % 3 === 0;
        case 4: return (((int)floor($y / 2) + (int)floor($x / 3)) % 2) === 0;
        case 5: return ($x * $y) % 2 + ($x * $y) % 3 === 0;
        case 6: return (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0;
        default: return ((($x + $y) % 2) + (($x * $y) % 3)) % 2 === 0;
    }
}

/* ---------- Encode: returns ['version','size','modules','mask'] ---------- */
function qr_matrix($text) {
    $bytes = array();
    $len = strlen($text);
    for ($i = 0; $i < $len; $i++) $bytes[] = ord($text[$i]);
    $version = 0;
    for ($v = 1; $v <= 6; $v++) {
        if (count($bytes) <= qr_byte_capacity($v)) { $version = $v; break; }
    }
    if (!$version) throw new Exception('QR: text too long (max 134 bytes)');
    $vers = qr_versions();
    $ver = $vers[$version];
    $dataCw = 0;
    foreach ($ver['blocks'] as $b) $dataCw += $b[0] * $b[1];

    /* ---- data codewords ---- */
    $bits = array();
    $put = function ($val, $n) use (&$bits) {
        for ($i = $n - 1; $i >= 0; $i--) $bits[] = ($val >> $i) & 1;
    };
    $put(4, 4);                    /* byte mode */
    $put(count($bytes), 8);        /* character count (versions 1–9: 8 bits) */
    foreach ($bytes as $b) $put($b, 8);
    $capBits = $dataCw * 8;
    $term = min(4, $capBits - count($bits));
    for ($i = 0; $i < $term; $i++) $bits[] = 0;
    while (count($bits) % 8 !== 0) $bits[] = 0;
    $pads = array(0xEC, 0x11); $pi = 0;
    while (count($bits) < $capBits) { $put($pads[$pi % 2], 8); $pi++; }
    $dataBytes = array();
    for ($j = 0; $j < count($bits); $j += 8) {
        $b = 0;
        for ($k = 0; $k < 8; $k++) $b = ($b << 1) | $bits[$j + $k];
        $dataBytes[] = $b;
    }

    /* ---- split into blocks, ECC, interleave ---- */
    $gen = qr_rs_generator($ver['ecc']);
    $blocks = array(); $off = 0;
    foreach ($ver['blocks'] as $grp) {
        for ($n = 0; $n < $grp[0]; $n++) {
            $d = array_slice($dataBytes, $off, $grp[1]); $off += $grp[1];
            $blocks[] = array('data' => $d, 'ecc' => qr_rs_remainder($d, $gen));
        }
    }
    $all = array();
    $maxData = 0;
    foreach ($blocks as $b) $maxData = max($maxData, count($b['data']));
    for ($c = 0; $c < $maxData; $c++)
        foreach ($blocks as $b) if ($c < count($b['data'])) $all[] = $b['data'][$c];
    for ($e = 0; $e < $ver['ecc']; $e++)
        foreach ($blocks as $b) $all[] = $b['ecc'][$e];

    /* ---- build matrix with function modules ---- */
    $size = 21 + ($version - 1) * 4;
    $modules = array(); $isFunc = array();
    for ($r = 0; $r < $size; $r++) {
        $modules[] = array_fill(0, $size, false);
        $isFunc[] = array_fill(0, $size, false);
    }
    $setFunc = function ($row, $col, $val) use (&$modules, &$isFunc) {
        $modules[$row][$col] = (bool)$val; $isFunc[$row][$col] = true;
    };
    $finder = function ($cx, $cy) use ($size, $setFunc) {
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $x = $cx + $dx; $y = $cy + $dy;
            if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) continue;
            $d = max(abs($dx), abs($dy));
            $setFunc($y, $x, $d !== 2 && $d !== 4);
        }
    };
    $finder(3, 3); $finder($size - 4, 3); $finder(3, $size - 4);
    for ($t = 8; $t < $size - 8; $t++) {   /* timing */
        $val = ($t % 2 === 0);
        $setFunc(6, $t, $val); $setFunc($t, 6, $val);
    }
    foreach ($ver['align'] as $a) {        /* alignment patterns */
        foreach ($ver['align'] as $b) {
            if (($a === 6 && $b === 6) || ($a === 6 && $b === $size - 7) || ($a === $size - 7 && $b === 6)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) {
                $setFunc($a + $dy, $b + $dx, max(abs($dx), abs($dy)) !== 1);
            }
        }
    }
    /* Reserve the format-info areas (value 0 for now) BEFORE data placement. */
    for ($fi = 0; $fi < 6; $fi++) $setFunc($fi, 8, false);
    $setFunc(7, 8, false); $setFunc(8, 8, false); $setFunc(8, 7, false);
    for ($fi = 9; $fi < 15; $fi++) $setFunc(8, 14 - $fi, false);
    for ($fi = 0; $fi < 8; $fi++) $setFunc(8, $size - 1 - $fi, false);
    for ($fi = 8; $fi < 15; $fi++) $setFunc($size - 15 + $fi, 8, false);
    $setFunc($size - 8, 8, false);   /* dark module, real value set later */

    /* ---- place data bits (zigzag) ---- */
    $allBits = array();
    foreach ($all as $byte) for ($i = 7; $i >= 0; $i--) $allBits[] = ($byte >> $i) & 1;
    $bi = 0;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right = 5;
        for ($vert = 0; $vert < $size; $vert++) {
            for ($jj = 0; $jj < 2; $jj++) {
                $x = $right - $jj;
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? $size - 1 - $vert : $vert;
                if (!$isFunc[$y][$x] && $bi < count($allBits)) {
                    $modules[$y][$x] = $allBits[$bi] === 1; $bi++;
                }
            }
        }
    }

    /* ---- mask evaluation + format info ---- */
    $penalty = function ($mods) {
        $n = count($mods); $score = 0;
        $runPenalty = function ($line) {
            $s = 0; $run = 1; $col = $line[0];
            for ($i = 1; $i <= count($line); $i++) {
                if ($i < count($line) && $line[$i] === $col) { $run++; continue; }
                if ($run >= 5) $s += 3 + ($run - 5);
                if ($i < count($line)) { $col = $line[$i]; $run = 1; }
            }
            return $s;
        };
        for ($r = 0; $r < $n; $r++) $score += $runPenalty($mods[$r]);
        for ($c = 0; $c < $n; $c++) {
            $colArr = array();
            for ($r = 0; $r < $n; $r++) $colArr[] = $mods[$r][$c];
            $score += $runPenalty($colArr);
        }
        for ($r = 0; $r < $n - 1; $r++) for ($c = 0; $c < $n - 1; $c++) {
            if ($mods[$r][$c] === $mods[$r][$c + 1] && $mods[$r][$c] === $mods[$r + 1][$c] && $mods[$r][$c] === $mods[$r + 1][$c + 1]) $score += 3;
        }
        $finderPenalty = function ($line) {
            $s = 0;
            for ($i = 0; $i + 10 < count($line); $i++) {
                $p1 = true; $p2 = true;
                for ($k = 0; $k < 11; $k++) {
                    $want1 = array(1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0);
                    $want2 = array(0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1);
                    if ($line[$i + $k] !== (bool)$want1[$k]) $p1 = false;
                    if ($line[$i + $k] !== (bool)$want2[$k]) $p2 = false;
                }
                if ($p1 || $p2) $s += 40;
            }
            return $s;
        };
        for ($r = 0; $r < $n; $r++) $score += $finderPenalty($mods[$r]);
        for ($c = 0; $c < $n; $c++) {
            $col2 = array();
            for ($r = 0; $r < $n; $r++) $col2[] = $mods[$r][$c];
            $score += $finderPenalty($col2);
        }
        $dark = 0;
        for ($r = 0; $r < $n; $r++) for ($c = 0; $c < $n; $c++) if ($mods[$r][$c]) $dark++;
        $pct = $dark * 100 / ($n * $n);
        $score += (int)floor(abs($pct - 50) / 5) * 10;
        return $score;
    };
    $applyMask = function ($mask, $mods) use ($size, $isFunc) {
        $out = array();
        foreach ($mods as $row) $out[] = $row;
        for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) {
            if (!$isFunc[$y][$x] && qr_mask_fn($mask, $x, $y)) $out[$y][$x] = !$out[$y][$x];
        }
        return $out;
    };
    $bestMask = 0; $bestScore = PHP_INT_MAX; $bestMods = null;
    for ($m = 0; $m < 8; $m++) {
        $cand = $applyMask($m, $modules);
        $sc = $penalty($cand);
        if ($sc < $bestScore) { $bestScore = $sc; $bestMask = $m; $bestMods = $cand; }
    }
    $modules = $bestMods;

    /* format info: ECC level L = 01 */
    $data = (1 << 3) | $bestMask; $rem = $data;
    for ($fi = 0; $fi < 10; $fi++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
    $fmt = (($data << 10) | $rem) ^ 0x5412;
    $bit = function ($i) use ($fmt) { return (($fmt >> $i) & 1) !== 0; };
    for ($fi = 0; $fi <= 5; $fi++) $setFunc($fi, 8, $bit($fi));
    $setFunc(7, 8, $bit(6)); $setFunc(8, 8, $bit(7)); $setFunc(8, 7, $bit(8));
    for ($fi = 9; $fi < 15; $fi++) $setFunc(8, 14 - $fi, $bit($fi));
    for ($fi = 0; $fi < 8; $fi++) $setFunc(8, $size - 1 - $fi, $bit($fi));
    for ($fi = 8; $fi < 15; $fi++) $setFunc($size - 15 + $fi, 8, $bit($fi));
    $setFunc($size - 8, 8, true);   /* dark module */
    /* re-apply chosen mask result (format bits are function modules, already set) */
    for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++)
        if (!$isFunc[$y][$x]) $modules[$y][$x] = $bestMods[$y][$x];

    return array('version' => $version, 'size' => $size, 'modules' => $modules, 'mask' => $bestMask);
}

/* ---------- Pure-PHP PNG writer (1-bit grayscale, no GD) ---------- */
function qr_png_chunk($type, $data) {
    return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
}
function qr_png_bytes($text, $scale = 4, $quiet = 4) {
    $res = qr_matrix($text);
    $n = $res['size'];
    $total = $n + $quiet * 2;              /* modules incl. quiet zone */
    $w = $total * $scale;                  /* px */
    $rowBytes = (int)ceil($w / 8);
    $raw = '';
    for ($py = 0; $py < $w; $py++) {
        $raw .= "\x00";                    /* filter: none */
        $my = (int)floor($py / $scale) - $quiet;   /* module row, -quiet..n-1 */
        $bits = '';
        for ($px = 0; $px < $w; $px++) {
            $mx = (int)floor($px / $scale) - $quiet;
            $dark = ($mx >= 0 && $mx < $n && $my >= 0 && $my < $n) ? $res['modules'][$my][$mx] : false;
            $bits .= $dark ? '0' : '1';    /* grayscale: 0 = black, 1 = white */
        }
        for ($i = 0; $i < $rowBytes; $i++) {
            $byte = 0;
            for ($k = 0; $k < 8; $k++) {
                $idx = $i * 8 + $k;
                $b = ($idx < $w) ? (int)$bits[$idx] : 1;
                $byte = ($byte << 1) | $b;
            }
            $raw .= chr($byte);
        }
    }
    $png = "\x89PNG\r\n\x1a\n";
    $png .= qr_png_chunk('IHDR', pack('NNCCCCC', $w, $w, 1, 0, 0, 0, 0));
    $png .= qr_png_chunk('IDAT', gzcompress($raw));
    $png .= qr_png_chunk('IEND', '');
    return $png;
}
function qr_png_data_uri($text, $scale = 4, $quiet = 4) {
    try { return 'data:image/png;base64,' . base64_encode(qr_png_bytes($text, $scale, $quiet)); }
    catch (Exception $e) { return ''; }
}

/* ---------- Cached file per student code; data-URI fallback ----------
   Returns the src attribute value for an <img> tag. */
function qr_img_src($code, $url, $scale = 4, $quiet = 4) {
    $safe = preg_replace('/[^A-Za-z0-9_.\-]/', '_', (string)$code);
    if ($safe === '' || $safe === '.' || $safe === '..') $safe = 'qr';
    $dir = __DIR__ . '/../uploads/qr';
    $file = $safe . '.png';
    $path = $dir . '/' . $file;
    if (is_file($path) && filesize($path) > 100) return 'uploads/qr/' . $file;
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    try {
        $png = qr_png_bytes($url, $scale, $quiet);
        if (@file_put_contents($path, $png) !== false && filesize($path) > 100) {
            return 'uploads/qr/' . $file;
        }
    } catch (Exception $e) { /* fall through to data URI */ }
    return qr_png_data_uri($url, $scale, $quiet);
}

/* CLI test hook: php includes/qr.php --matrix "text" */
if (PHP_SAPI === 'cli' && isset($argv[1]) && $argv[1] === '--matrix' && isset($argv[2])) {
    $r = qr_matrix($argv[2]);
    echo 'version ' . $r['version'] . ' size ' . $r['size'] . ' mask ' . $r['mask'] . "\n";
    foreach ($r['modules'] as $row) {
        echo implode('', array_map(function ($c) { return $c ? '1' : '0'; }, $row)) . "\n";
    }
}
