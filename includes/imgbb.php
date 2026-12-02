<?php
// কটিয়াদি সরকারি স্কুল — ImgBB image upload helper.
//
// The API key lives ONLY in the live server's includes/config.php
// (constant IMGBB_API_KEY). It is NEVER written in source, repo or memory.
// Local source keeps the constant EMPTY — uploads then fall back to the
// local uploads/ folder and the admin shows a Bengali warning.
if (!defined('IMGBB_API_KEY')) require_once __DIR__ . '/config.php';

function imgbb_configured() {
    return defined('IMGBB_API_KEY') && trim(IMGBB_API_KEY) !== '';
}
function imgbb_status_text() {
    return imgbb_configured()
        ? 'ImgBB সংযুক্ত আছে — নতুন ছবি ImgBB-তে আপলোড হবে।'
        : 'ImgBB চাবি বসানো হয়নি — ছবি আপাতত সার্ভারে (uploads/) সংরক্ষিত হচ্ছে। চাবি বসাতে লাইভ সার্ভারের includes/config.php-এ IMGBB_API_KEY দিন।';
}
function is_imgbb_url($url) {
    return is_string($url) && (strpos($url, 'ibb.co') !== false || strpos($url, 'imgbb.com') !== false);
}
function imgbb_allowed_image($tmp_path) {
    // Returns true only for a real image file (jpg/png/gif/webp, <= 32MB).
    if (!is_file($tmp_path) || filesize($tmp_path) > 32 * 1024 * 1024) return false;
    $info = @getimagesize($tmp_path);
    if (!$info) return false;
    return in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);
}
function imgbb_post_upload($image_b64) {
    // Low-level POST to the ImgBB API. Returns ['ok'=>bool,'url'=>...,'error'=>...].
    $post = ['key' => IMGBB_API_KEY, 'image' => $image_b64];
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.imgbb.com/1/upload');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) return ['ok' => false, 'error' => 'ImgBB সার্ভারে সংযোগ করা যায়নি' . ($err ? ': ' . $err : '')];
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($post),
            'timeout' => 60,
        ]]);
        $raw = @file_get_contents('https://api.imgbb.com/1/upload', false, $ctx);
        if ($raw === false) return ['ok' => false, 'error' => 'ImgBB সার্ভারে সংযোগ করা যায়নি।'];
    }
    $j = json_decode($raw, true);
    if (!is_array($j)) return ['ok' => false, 'error' => 'ImgBB থেকে অচেনা উত্তর এসেছে।'];
    if (!empty($j['success']) && !empty($j['data']['display_url'])) {
        return ['ok' => true, 'url' => $j['data']['display_url'], 'delete_url' => $j['data']['delete_url'] ?? ''];
    }
    $msg = $j['error']['message'] ?? 'আপলোড ব্যর্থ হয়েছে।';
    return ['ok' => false, 'error' => 'ImgBB: ' . $msg];
}
function imgbb_upload_file($tmp_path) {
    // Upload an already-uploaded temp file. Returns ['ok'=>bool,'url'=>...,'error'=>...].
    if (!imgbb_configured()) return ['ok' => false, 'error' => 'ImgBB চাবি বসানো হয়নি।'];
    if (!imgbb_allowed_image($tmp_path)) return ['ok' => false, 'error' => 'ফাইলটি বৈধ ছবি নয় (JPG/PNG/GIF/WebP, সর্বোচ্চ ৩২ MB)।'];
    $data = @file_get_contents($tmp_path);
    if ($data === false) return ['ok' => false, 'error' => 'ফাইল পড়া যায়নি।'];
    return imgbb_post_upload(base64_encode($data));
}
function imgbb_upload_local($path) {
    // Upload a file that already lives on this server (migration). Same return shape.
    if (!imgbb_configured()) return ['ok' => false, 'error' => 'ImgBB চাবি বসানো হয়নি।'];
    if (!imgbb_allowed_image($path)) return ['ok' => false, 'error' => 'ফাইলটি বৈধ ছবি নয়।'];
    $data = @file_get_contents($path);
    if ($data === false) return ['ok' => false, 'error' => 'ফাইল পড়া যায়নি।'];
    return imgbb_post_upload(base64_encode($data));
}
function store_upload_file($field, $allow_pdf = false) {
    // Move an uploaded file into uploads/ and return its site-relative path
    // ('uploads/<name>') or '' on failure. Images only, unless $allow_pdf.
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return '';
    $tmp = $_FILES[$field]['tmp_name'];
    $orig = $_FILES[$field]['name'] ?? 'file';
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $ok_ext = $allow_pdf ? ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'] : ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $ok_ext, true)) return '';
    if ($_FILES[$field]['size'] > 10 * 1024 * 1024) return '';
    if (!$allow_pdf && !imgbb_allowed_image($tmp)) return '';
    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) return '';
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($tmp, UPLOAD_DIR . $name)) return '';
    return 'uploads/' . $name;
}
function handle_image_upload($file_field, $url_field = '', $old_value = '') {
    // One helper for every admin image field.
    // 1) A freshly chosen file -> ImgBB if the key is set, else local uploads/.
    // 2) No file, but a URL was typed/pasted -> keep that URL.
    // 3) Neither -> keep the old value.
    // On ImgBB failure the file is stored locally instead and the error is
    // kept in $GLOBALS['IMGBB_LAST_ERROR'] for the page to flash.
    $GLOBALS['IMGBB_LAST_ERROR'] = '';
    if (!empty($_FILES[$file_field]) && $_FILES[$file_field]['error'] === UPLOAD_ERR_OK) {
        if (imgbb_configured()) {
            $res = imgbb_upload_file($_FILES[$file_field]['tmp_name']);
            if ($res['ok']) return $res['url'];
            $GLOBALS['IMGBB_LAST_ERROR'] = $res['error'];
        }
        $local = store_upload_file($file_field);
        if ($local !== '') return $local;
        return $old_value;
    }
    if ($url_field !== '' && trim($_POST[$url_field] ?? '') !== '') return trim($_POST[$url_field]);
    return $old_value;
}

// ---------------- image inventory (media library + migration) ----------------
function resolve_local_image_path($value) {
    // Map a stored image value to a file on this server, or null for URLs.
    if (!$value || !is_string($value)) return null;
    if (strpos($value, 'http') === 0 || strpos($value, '//') === 0) return null;
    if (strpos($value, 'uploads/') === 0 || strpos($value, 'assets/') === 0) return __DIR__ . '/../' . $value;
    return __DIR__ . '/../assets/img/' . ltrim($value, '/');
}
function image_status($value) {
    if (is_imgbb_url($value)) return 'imgbb';
    if (is_string($value) && strpos($value, 'http') === 0) return 'remote';
    $p = resolve_local_image_path($value);
    if ($p && file_exists($p)) return 'local';
    return 'missing';
}
function collect_site_images() {
    // Every image the site currently uses, with where it lives.
    // Each item: kind(db|text), table, id, column, key, label, value, status, local_path.
    $items = [];
    $hero = t('hero_image', 'hero.jpg');
    $items[] = ['kind' => 'text', 'table' => 'site_texts', 'id' => 0, 'column' => '', 'key' => 'hero_image',
        'label' => 'হিরো ছবি (হোমপেজ)', 'value' => $hero, 'status' => image_status($hero),
        'local_path' => resolve_local_image_path($hero)];
    $map = [
        ['table' => 'teachers', 'column' => 'photo', 'label' => 'শিক্ষকের ছবি'],
        ['table' => 'messages', 'column' => 'photo', 'label' => 'বাণীর ছবি'],
        ['table' => 'notices', 'column' => 'image', 'label' => 'নোটিশের ছবি'],
        ['table' => 'events', 'column' => 'image', 'label' => 'অনুষ্ঠানের ছবি'],
        ['table' => 'photo_albums', 'column' => 'cover', 'label' => 'অ্যালবাম কভার'],
        ['table' => 'photos', 'column' => 'image', 'label' => 'গ্যালারি ছবি'],
        ['table' => 'videos', 'column' => 'thumb', 'label' => 'ভিডিও থাম্বনেইল'],
        ['table' => 'admissions', 'column' => 'photo', 'label' => 'ভর্তির আবেদনের ছবি'],
    ];
    foreach ($map as $m) {
        $rows = $m['table'] === 'admissions' ? admin_admissions() : crud_list($m['table']);
        foreach ($rows as $r) {
            $val = $r[$m['column']] ?? '';
            if ($val === '' || $val === null) continue;
            $items[] = ['kind' => 'db', 'table' => $m['table'], 'id' => (int)($r['id'] ?? 0),
                'column' => $m['column'], 'key' => '',
                'label' => $m['label'] . ' — ' . ($r['title'] ?? $r['name'] ?? $r['person_name'] ?? ('#' . ($r['id'] ?? ''))),
                'value' => $val, 'status' => image_status($val),
                'local_path' => resolve_local_image_path($val)];
        }
    }
    return $items;
}
function update_image_field($table, $id, $column, $url) {
    // Whitelisted single-column image update (used by the migration tool).
    $allowed = [
        'teachers' => ['photo'], 'messages' => ['photo'], 'notices' => ['image'],
        'events' => ['image'], 'photo_albums' => ['cover'], 'photos' => ['image'],
        'videos' => ['thumb'], 'admissions' => ['photo'],
    ];
    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) return false;
    if (!is_demo()) {
        $st = db()->prepare("UPDATE `$table` SET `$column`=? WHERE id=?");
        if (!$st) return false;
        $st->bind_param('si', $url, $id);
        return $st->execute();
    }
    $cfg = crud_entities()[$table] ?? null;
    $seed = $cfg ? ($GLOBALS[$cfg['seed']] ?? []) : [];
    $row = null;
    if ($table === 'admissions') {
        foreach (admin_admissions() as $r) if ((int)$r['id'] === (int)$id) $row = $r;
        if (!$row) return false;
        $row[$column] = $url;
        $list = $_SESSION['demo_admissions'] ?? [];
        foreach ($list as &$a) if ((int)$a['id'] === (int)$id) $a[$column] = $url;
        $_SESSION['demo_admissions'] = $list;
        return true;
    }
    foreach (demo_rows($table, $seed) as $r) if ((int)$r['id'] === (int)$id) $row = $r;
    if (!$row) return false;
    $row[$column] = $url;
    $over = $_SESSION['demo_' . $table] ?? [];
    $over[(int)$id] = $row;
    $_SESSION['demo_' . $table] = $over;
    return true;
}
