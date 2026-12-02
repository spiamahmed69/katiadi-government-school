<?php
// কটিয়াদি সরকারি স্কুল — database layer. MySQLi when a DB is reachable,
// otherwise demo mode (seed data + session storage) so pages never render blank.
ob_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/seed_data.php';

// আলাদা সেশন নাম — একই ডোমেইনের অন্য সাবফোল্ডার সাইটের (যেমন SP Food)
// PHPSESSID সেশন যাতে এই সাইটে ঢুকে না পড়ে, সেজন্য নিজস্ব নাম।
session_name('KATIADI_SCHOOL_SESS');
if (session_status() === PHP_SESSION_NONE) session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'katiadi_school');

$GLOBALS['DB'] = null;
$GLOBALS['DEMO'] = true;
try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $c = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($c && !$c->connect_errno) {
        // Bengali (UTF-8) content comes back as "??????" without this.
        $c->set_charset('utf8mb4');
        $GLOBALS['DB'] = $c; $GLOBALS['DEMO'] = false;
    }
} catch (Throwable $e) { $GLOBALS['DB'] = null; }

function db() { return $GLOBALS['DB']; }
function is_demo() { return $GLOBALS['DEMO']; }

// ---------------- site texts (the fully-dynamic core) ----------------
function seed_text($key) {
    global $SEED_TEXTS;
    foreach ($SEED_TEXTS as $t) if ($t['key'] === $key) return $t['value'];
    return '';
}
function t($key, $def = '') {
    static $cache = null;
    if ($cache === null) $cache = [];
    if (array_key_exists($key, $cache)) return $cache[$key];
    // Pages use dotted keys (e.g. 'stats.students'); seeds store flat keys ('students').
    $cands = [$key];
    if (strpos($key, '.') !== false) $cands[] = substr($key, strrpos($key, '.') + 1);
    $val = null;
    foreach ($cands as $ck) {
        if (!is_demo()) {
            $st = db()->prepare("SELECT value FROM site_texts WHERE `key`=?");
            $st->bind_param('s', $ck); $st->execute();
            $r = $st->get_result()->fetch_assoc();
            if ($r && $r['value'] !== '') { $val = $r['value']; break; }
        } else {
            $over = $_SESSION['demo_texts'] ?? [];
            if (array_key_exists($ck, $over) && $over[$ck] !== '') { $val = $over[$ck]; break; }
        }
        $sv = seed_text($ck);
        if ($sv !== '') { $val = $sv; break; }
    }
    if ($val === null || $val === '') $val = $def;
    $cache[$key] = $val;
    return $val;
}
function save_text($key, $value) {
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO site_texts (grp, `key`, value, label) VALUES ('', ?, ?, '') ON DUPLICATE KEY UPDATE value=VALUES(value)");
        $st->bind_param('ss', $key, $value); return $st->execute();
    }
    $_SESSION['demo_texts'][$key] = $value;
    return true;
}
function all_texts() {
    global $SEED_TEXTS;
    $out = [];
    foreach ($SEED_TEXTS as $s) $out[$s['grp']][] = $s;
    if (!is_demo()) {
        $rs = db()->query("SELECT grp, `key`, value, label FROM site_texts ORDER BY sort_order, id");
        if ($rs) {
            $seen = [];
            while ($r = $rs->fetch_assoc()) {
                $seen[$r['key']] = true;
                $out[$r['grp']][] = ['grp' => $r['grp'], 'key' => $r['key'], 'value' => $r['value'], 'label' => $r['label']];
            }
            // keep seed-only keys visible too (already in $out from seed loop)
            foreach ($out as $g => $list) {
                $uniq = [];
                foreach ($list as $it) { if (!isset($uniq[$it['key']])) $uniq[$it['key']] = $it; else $uniq[$it['key']] = $it; }
                $out[$g] = array_values($uniq);
            }
        }
    } else {
        $over = $_SESSION['demo_texts'] ?? [];
        foreach ($out as $g => &$list) foreach ($list as &$it) if (isset($over[$it['key']])) $it['value'] = $over[$it['key']];
    }
    return $out;
}

// ---------------- generic demo store ----------------
function demo_rows($entity, $seed) {
    $over = $_SESSION['demo_' . $entity] ?? [];
    $del = $_SESSION['demo_del_' . $entity] ?? [];
    $by_id = [];
    foreach ($seed as $r) $by_id[(int)$r['id']] = $r;
    foreach ($over as $id => $r) $by_id[(int)$id] = $r;
    foreach ($del as $id) unset($by_id[(int)$id]);
    ksort($by_id);
    return array_values($by_id);
}
function demo_next_id($entity, $seed) {
    $max = 0;
    foreach (demo_rows($entity, $seed) as $r) $max = max($max, (int)$r['id']);
    return $max + 1;
}

// ---------------- entity definitions (admin CRUD) ----------------
function crud_entities() {
    return [
        'notices' => ['table' => 'notices', 'label' => 'নোটিশ', 'seed' => 'SEED_NOTICES',
            'fields' => ['title' => 'text', 'category' => 'select:সাধারণ|পরীক্ষা|ভর্তি|ছুটি|জরুরি', 'publish_date' => 'date', 'excerpt' => 'textarea', 'body' => 'textarea', 'image' => 'image', 'is_pinned' => 'checkbox'],
            'list' => ['title', 'category', 'publish_date']],
        'teachers' => ['table' => 'teachers', 'label' => 'শিক্ষক ও কর্মচারী', 'seed' => 'SEED_TEACHERS',
            'fields' => ['name' => 'text', 'designation' => 'text', 'qualification' => 'text', 'email' => 'text', 'phone' => 'text', 'photo' => 'image', 'type' => 'select:teacher|staff'],
            'list' => ['name', 'designation', 'type']],
        'events' => ['table' => 'events', 'label' => 'অনুষ্ঠান', 'seed' => 'SEED_EVENTS',
            'fields' => ['title' => 'text', 'event_date' => 'date', 'location' => 'text', 'description' => 'textarea', 'image' => 'image'],
            'list' => ['title', 'event_date']],
        'photo_albums' => ['table' => 'photo_albums', 'label' => 'ফটো অ্যালবাম', 'seed' => 'SEED_ALBUMS',
            'fields' => ['title' => 'text', 'cover' => 'image', 'description' => 'textarea'],
            'list' => ['title']],
        'photos' => ['table' => 'photos', 'label' => 'ফটো', 'seed' => 'SEED_PHOTOS',
            'fields' => ['album_id' => 'number', 'image' => 'image', 'caption' => 'text'],
            'list' => ['album_id', 'caption']],
        'videos' => ['table' => 'videos', 'label' => 'ভিডিও', 'seed' => 'SEED_VIDEOS',
            'fields' => ['title' => 'text', 'youtube_id' => 'text', 'thumb' => 'image', 'description' => 'textarea'],
            'list' => ['title', 'youtube_id']],
        'achievements' => ['table' => 'achievements', 'label' => 'অর্জন', 'seed' => 'SEED_ACHIEVEMENTS',
            'fields' => ['year' => 'text', 'number' => 'text', 'suffix' => 'text', 'metric' => 'text', 'caption' => 'textarea'],
            'list' => ['year', 'metric', 'number']],
        'messages' => ['table' => 'messages', 'label' => 'বার্তা', 'seed' => 'SEED_MESSAGES',
            'fields' => ['role' => 'select:president|principal', 'person_name' => 'text', 'photo' => 'image', 'excerpt' => 'textarea', 'body' => 'textarea'],
            'list' => ['role', 'person_name']],
        'students' => ['table' => 'students', 'label' => 'শিক্ষার্থী', 'seed' => 'SEED_STUDENTS',
            'fields' => ['name' => 'text', 'register_no' => 'text', 'student_code' => 'text', 'class' => 'select:6|7|8|9|10', 'section' => 'text', 'roll' => 'text', 'guardian_name' => 'text', 'guardian_phone' => 'text'],
            'list' => ['name', 'register_no', 'student_code', 'class', 'roll']],
        'exam_results' => ['table' => 'exam_results', 'label' => 'পরীক্ষার ফলাফল', 'seed' => 'SEED_RESULTS',
            'fields' => ['student_id' => 'number', 'exam' => 'select:বার্ষিক পরীক্ষা|১ম সাময়িক পরীক্ষা|২য় সাময়িক পরীক্ষা', 'year' => 'text', 'class' => 'select:6|7|8|9|10', 'section' => 'text', 'roll' => 'text', 'subjects' => 'textarea', 'total' => 'number', 'gpa' => 'text', 'grade' => 'text'],
            'list' => ['exam', 'year', 'class', 'roll', 'gpa']],
        'admit_cards' => ['table' => 'admit_cards', 'label' => 'অ্যাডমিট কার্ড', 'seed' => 'SEED_ADMIT_CARDS',
            'fields' => ['student_id' => 'number', 'exam' => 'select:বার্ষিক পরীক্ষা|১ম সাময়িক পরীক্ষা|২য় সাময়িক পরীক্ষা', 'year' => 'text', 'class' => 'select:6|7|8|9|10', 'section' => 'text', 'roll' => 'text', 'register_no' => 'text', 'seat' => 'text', 'venue' => 'text'],
            'list' => ['exam', 'register_no', 'class', 'roll']],
        'certificates' => ['table' => 'certificates', 'label' => 'সনদপত্র', 'seed' => 'SEED_CERTIFICATES',
            'fields' => ['student_id' => 'number', 'type' => 'select:চারিত্রিক সনদপত্র|প্রশংসাপত্র|স্থানান্তর সনদপত্র|টেস্টিমোনিয়াল', 'register_no' => 'text', 'issue_date' => 'date', 'details' => 'textarea'],
            'list' => ['type', 'register_no', 'issue_date']],
        'fee_records' => ['table' => 'fee_records', 'label' => 'ফি রেকর্ড', 'seed' => 'SEED_FEES',
            'fields' => ['student_id' => 'number', 'class' => 'select:6|7|8|9|10', 'section' => 'text', 'roll' => 'text', 'month' => 'text', 'amount' => 'number', 'due' => 'number', 'status' => 'select:paid|due'],
            'list' => ['month', 'class', 'roll', 'amount', 'status']],
        'routines' => ['table' => 'routines', 'label' => 'শ্রেণি রুটিন', 'seed' => 'SEED_ROUTINES',
            'fields' => ['class' => 'select:6|7|8|9|10', 'section' => 'text', 'day' => 'select:শনিবার|রবিবার|সোমবার|মঙ্গলবার|বুধবার|বৃহস্পতিবার', 'period' => 'text', 'subject' => 'text', 'teacher' => 'text', 'time_range' => 'text'],
            'list' => ['class', 'day', 'period', 'subject']],
        'syllabus' => ['table' => 'syllabus', 'label' => 'পাঠ্যসূচি', 'seed' => 'SEED_SYLLABUS',
            'fields' => ['class' => 'select:6|7|8|9|10', 'subject' => 'text', 'title' => 'text', 'description' => 'textarea'],
            'list' => ['class', 'subject', 'title']],
        'boards' => ['table' => 'boards', 'label' => 'শিক্ষা বোর্ড', 'seed' => 'SEED_BOARDS',
            'fields' => ['name' => 'text'],
            'list' => ['name']],
        'hotlines' => ['table' => 'hotlines', 'label' => 'জরুরি হটলাইন', 'seed' => 'SEED_HOTLINES',
            'fields' => ['label' => 'text', 'number' => 'text', 'color' => 'select:purple|red|pink|blue|violet|teal'],
            'list' => ['label', 'number']],
        'inventory' => ['table' => 'inventory', 'label' => 'ইনভেন্টরি (মজুদ)', 'seed' => 'SEED_INVENTORY',
            'fields' => ['name' => 'text', 'category' => 'select:আসবাবপত্র|ইলেকট্রনিক্স|স্টেশনারি|ল্যাব সামগ্রী|বই|খেলাধুলা|সাধারণ', 'quantity' => 'number', 'threshold' => 'number', 'condition' => 'select:ভালো|মোটামুটি|নষ্ট', 'location' => 'text', 'purchase_date' => 'date', 'price' => 'number'],
            'list' => ['name', 'category', 'quantity', 'threshold', 'condition']],
        'tour_stops' => ['table' => 'tour_stops', 'label' => 'ক্যাম্পাস ভ্রমণ (স্টপ)', 'seed' => 'SEED_TOUR_STOPS',
            'fields' => ['title' => 'text', 'description' => 'textarea', 'image' => 'image', 'sort_order' => 'number'],
            'list' => ['title', 'sort_order']],
        'diary_entries' => ['table' => 'diary_entries', 'label' => 'স্কুল ডায়েরি', 'seed' => 'SEED_DIARY',
            'fields' => ['class' => 'select:6|7|8|9|10', 'section' => 'text', 'entry_date' => 'date', 'homework' => 'textarea', 'classwork' => 'textarea', 'remarks' => 'textarea', 'created_by' => 'text'],
            'list' => ['class', 'section', 'entry_date']],
    ];
}
function crud_list($entity) {
    $cfg = crud_entities()[$entity] ?? null;
    if (!$cfg) return [];
    $seed = $GLOBALS[$cfg['seed']] ?? [];
    if ($entity === 'boards') $seed = array_map(fn($n, $i) => ['id' => $i + 1, 'name' => $n], $seed, array_keys($seed));
    if (!is_demo()) {
        $rs = db()->query("SELECT * FROM " . $cfg['table'] . " ORDER BY id DESC");
        $out = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
        if ($out) return $out;
    }
    return demo_rows($entity, $seed);
}
function crud_get($entity, $id) {
    $cfg = crud_entities()[$entity] ?? null;
    if (!$cfg) return null;
    if (!is_demo()) {
        $st = db()->prepare("SELECT * FROM " . $cfg['table'] . " WHERE id=?");
        $st->bind_param('i', $id); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        if ($r) return $r;
    }
    foreach (crud_list($entity) as $r) if ((int)$r['id'] === (int)$id) return $r;
    return null;
}
function crud_save($entity, $data, $id = null) {
    $cfg = crud_entities()[$entity] ?? null;
    if (!$cfg) return false;
    $cols = array_keys($cfg['fields']);
    $row = [];
    foreach ($cols as $c) $row[$c] = $data[$c] ?? '';
    if (!is_demo()) {
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "`$c`=?", $cols));
            $st = db()->prepare("UPDATE " . $cfg['table'] . " SET $set WHERE id=?");
            if (!$st) return false;
            $types = str_repeat('s', count($cols)) . 'i';
            $vals = array_values($row); $vals[] = (int)$id;
            $st->bind_param($types, ...$vals);
            return $st->execute();
        }
        $st = db()->prepare("INSERT INTO " . $cfg['table'] . " (" . implode(',', array_map(fn($c) => "`$c`", $cols)) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")");
        if (!$st) return false;
        $st->bind_param(str_repeat('s', count($cols)), ...array_values($row));
        return $st->execute();
    }
    $over = $_SESSION['demo_' . $entity] ?? [];
    $seed = $GLOBALS[$cfg['seed']] ?? [];
    if ($entity === 'boards') $seed = array_map(fn($n, $i) => ['id' => $i + 1, 'name' => $n], $seed, array_keys($seed));
    $nid = $id ?: demo_next_id($entity, $seed);
    $row['id'] = (int)$nid;
    $over[(int)$nid] = $row;
    $_SESSION['demo_' . $entity] = $over;
    return true;
}
function crud_delete($entity, $id) {
    $cfg = crud_entities()[$entity] ?? null;
    if (!$cfg) return false;
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM " . $cfg['table'] . " WHERE id=?");
        $st->bind_param('i', $id); return $st->execute();
    }
    $_SESSION['demo_del_' . $entity][] = (int)$id;
    $over = $_SESSION['demo_' . $entity] ?? [];
    unset($over[(int)$id]);
    $_SESSION['demo_' . $entity] = $over;
    return true;
}

// ---------------- public getters ----------------
function get_notices($limit = 12, $offset = 0) {
    $list = crud_list('notices');
    usort($list, fn($a, $b) => strcmp($b['publish_date'] ?? '', $a['publish_date'] ?? ''));
    return [array_slice($list, $offset, $limit), count($list)];
}
function get_notice($id) { return crud_get('notices', $id); }
function get_teachers($type = null) {
    $list = crud_list('teachers');
    if ($type) $list = array_values(array_filter($list, fn($r) => ($r['type'] ?? 'teacher') === $type));
    return $list;
}
function get_events($limit = 6) {
    $list = crud_list('events');
    usort($list, fn($a, $b) => strcmp($a['event_date'] ?? '', $b['event_date'] ?? ''));
    return array_slice($list, 0, $limit);
}
function get_event($id) { return crud_get('events', $id); }
function get_albums() { return crud_list('photo_albums'); }
function get_album($id) { return crud_get('photo_albums', $id); }
function get_photos($album_id) {
    return array_values(array_filter(crud_list('photos'), fn($r) => (int)($r['album_id'] ?? 0) === (int)$album_id));
}
function get_videos($limit = 4) { return array_slice(crud_list('videos'), 0, $limit); }
function get_achievements() {
    $list = crud_list('achievements');
    usort($list, fn($a, $b) => strcmp($a['year'] ?? '', $b['year'] ?? ''));
    return $list;
}
function get_messages() { return crud_list('messages'); }
function get_message($role) {
    foreach (get_messages() as $m) if (($m['role'] ?? '') === $role) return $m;
    return null;
}
function get_boards() { return array_values(array_map(fn($r) => $r['name'], crud_list('boards'))); }
function get_hotlines() { return crud_list('hotlines'); }
function get_students() { return crud_list('students'); }
function get_student($id) { return crud_get('students', $id); }
function student_name($id) { $s = get_student($id); return $s ? $s['name'] : ('#' . $id); }
function get_routines($class = null, $section = null) {
    $list = crud_list('routines');
    if ($class) $list = array_values(array_filter($list, fn($r) => (string)($r['class'] ?? '') === (string)$class));
    if ($section) $list = array_values(array_filter($list, fn($r) => ($r['section'] ?? '') === $section));
    return $list;
}
function get_syllabus($class = null) {
    $list = crud_list('syllabus');
    if ($class) $list = array_values(array_filter($list, fn($r) => (string)($r['class'] ?? '') === (string)$class));
    return $list;
}

// ---------------- attendance (হাজিরা) ----------------
// লাইভে `attendance` টেবিলে, ডেমো মোডে সেশনে সংরক্ষণ হয়।
function attendance_get($date, $class, $section, $subject) {
    if (!is_demo()) {
        $st = db()->prepare("SELECT student_id, status FROM attendance WHERE att_date=? AND class=? AND section=? AND subject=?");
        if (!$st) return [];
        $st->bind_param('ssss', $date, $class, $section, $subject); $st->execute();
        $rs = $st->get_result();
        $out = [];
        if ($rs) while ($r = $rs->fetch_assoc()) $out[(int)$r['student_id']] = $r['status'];
        return $out;
    }
    $out = [];
    foreach ($_SESSION['demo_attendance'] ?? [] as $r) {
        if ($r['att_date'] === $date && (string)$r['class'] === (string)$class && ($r['section'] ?? '') === $section && ($r['subject'] ?? '') === $subject) $out[(int)$r['student_id']] = $r['status'];
    }
    return $out;
}
function attendance_save($date, $class, $section, $subject, $rows) {
    // $rows: [student_id => 'present'|'absent']
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO attendance (att_date, class, section, subject, student_id, status) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)");
        if (!$st) return false;
        foreach ($rows as $sid => $status) {
            $status = $status === 'absent' ? 'absent' : 'present';
            $sid = (int)$sid;
            $st->bind_param('ssssis', $date, $class, $section, $subject, $sid, $status);
            $st->execute();
        }
        return true;
    }
    $all = array_values(array_filter($_SESSION['demo_attendance'] ?? [], fn($r) => !($r['att_date'] === $date && (string)$r['class'] === (string)$class && ($r['section'] ?? '') === $section && ($r['subject'] ?? '') === $subject)));
    foreach ($rows as $sid => $status) $all[] = ['att_date' => $date, 'class' => (string)$class, 'section' => $section, 'subject' => $subject, 'student_id' => (int)$sid, 'status' => $status === 'absent' ? 'absent' : 'present'];
    $_SESSION['demo_attendance'] = $all;
    return true;
}
function attendance_for_student($student_id) {
    $present = 0; $absent = 0;
    if (!is_demo()) {
        $rs = db()->query("SELECT status, COUNT(*) c FROM attendance WHERE student_id=" . (int)$student_id . " GROUP BY status");
        if ($rs) while ($r = $rs->fetch_assoc()) { if ($r['status'] === 'present') $present = (int)$r['c']; else $absent = (int)$r['c']; }
        return ['present' => $present, 'absent' => $absent, 'total' => $present + $absent];
    }
    foreach ($_SESSION['demo_attendance'] ?? [] as $r) {
        if ((int)$r['student_id'] === (int)$student_id) { if ($r['status'] === 'present') $present++; else $absent++; }
    }
    return ['present' => $present, 'absent' => $absent, 'total' => $present + $absent];
}
function attendance_class_summary($class, $section) {
    $days = []; $present = 0; $absent = 0;
    if (!is_demo()) {
        $st = db()->prepare("SELECT att_date, status, COUNT(*) c FROM attendance WHERE class=? AND section=? GROUP BY att_date, status");
        if ($st) {
            $st->bind_param('ss', $class, $section); $st->execute();
            $rs = $st->get_result();
            if ($rs) while ($r = $rs->fetch_assoc()) { $days[$r['att_date']] = true; if ($r['status'] === 'present') $present += (int)$r['c']; else $absent += (int)$r['c']; }
        }
        return ['days' => count($days), 'present' => $present, 'absent' => $absent, 'total' => $present + $absent];
    }
    foreach ($_SESSION['demo_attendance'] ?? [] as $r) {
        if ((string)$r['class'] === (string)$class && ($r['section'] ?? '') === $section) { $days[$r['att_date']] = true; if ($r['status'] === 'present') $present++; else $absent++; }
    }
    return ['days' => count($days), 'present' => $present, 'absent' => $absent, 'total' => $present + $absent];
}
function today_bn_day() {
    $days = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];
    return $days[(int)date('w')];
}
function parse_subject_marks($text) {
    $out = [];
    foreach (preg_split('/\r?\n/', (string)$text) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, ':') === false) continue;
        [$sub, $mk] = explode(':', $line, 2);
        $out[] = ['subject' => trim($sub), 'marks' => (int)en_digits(trim($mk))];
    }
    return $out;
}

// ---------------- lookups (honest: null when nothing matches) ----------------
function find_result($exam, $year, $class, $section, $roll) {
    foreach (crud_list('exam_results') as $r) {
        if ($r['exam'] === $exam && (string)$r['year'] === (string)$year && (string)$r['class'] === (string)$class
            && ($r['section'] ?? '') === $section && (string)($r['roll'] ?? '') === (string)$roll) return $r;
    }
    return null;
}
function find_admit($exam, $register_no) {
    foreach (crud_list('admit_cards') as $r) {
        if ($r['exam'] === $exam && strcasecmp(trim($r['register_no'] ?? ''), trim($register_no)) === 0) return $r;
    }
    return null;
}
function find_certificate($type, $register_no) {
    foreach (crud_list('certificates') as $r) {
        if ($r['type'] === $type && strcasecmp(trim($r['register_no'] ?? ''), trim($register_no)) === 0) return $r;
    }
    return null;
}
function find_fee($class, $section, $roll) {
    $out = [];
    foreach (crud_list('fee_records') as $r) {
        if ((string)$r['class'] === (string)$class && ($r['section'] ?? '') === $section && (string)($r['roll'] ?? '') === (string)$roll) $out[] = $r;
    }
    return $out;
}

// ---------------- forms ----------------
function save_admission($d) {
    if (!is_demo()) {
        $cols = ['student_first','student_last','class','admission_date','gender','dob','blood_group','mobile','email','religion','present_address','permanent_address','city','prev_school','prev_qualification','remarks','father_name','mother_name','photo','document','status'];
        $st = db()->prepare("INSERT INTO admissions (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")");
        $vals = [];
        foreach ($cols as $c) $vals[] = $c === 'status' ? 'pending' : ($d[$c] ?? '');
        $st->bind_param(str_repeat('s', count($cols)), ...$vals);
        $st->execute();
        return db()->insert_id;
    }
    $list = $_SESSION['demo_admissions'] ?? [];
    $d['id'] = count($list) + 1; $d['status'] = 'pending'; $d['created_at'] = date('Y-m-d H:i:s');
    $list[] = $d; $_SESSION['demo_admissions'] = $list;
    return $d['id'];
}
function save_contact($name, $email, $phone, $subject, $msg) {
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO contacts (name,email,phone,subject,message) VALUES (?,?,?,?,?)");
        $st->bind_param('sssss', $name, $email, $phone, $subject, $msg); $st->execute();
    }
    $list = $_SESSION['demo_contacts'] ?? [];
    $max = 0; foreach ($list as $c) $max = max($max, (int)($c['id'] ?? 0));
    $list[] = ['id' => $max + 1, 'name' => $name, 'email' => $email, 'phone' => $phone, 'subject' => $subject, 'message' => $msg, 'created_at' => date('Y-m-d H:i:s')];
    $_SESSION['demo_contacts'] = $list;
    return true;
}
function admin_admissions() {
    if (!is_demo()) {
        $rs = db()->query("SELECT * FROM admissions ORDER BY id DESC");
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    return array_reverse($_SESSION['demo_admissions'] ?? []);
}
function contacts_has_read_column() {
    // Live DBs created before 2026-12-02 lack is_read/reply_note until the
    // migration (database/migrations/002_admin_images_and_read.sql) runs.
    static $has = null;
    if ($has !== null) return $has;
    if (is_demo()) { $has = true; return true; }
    $rs = db()->query("SHOW COLUMNS FROM contacts LIKE 'is_read'");
    $has = $rs && $rs->num_rows > 0;
    return $has;
}
function admin_contacts() {
    if (!is_demo()) {
        $rs = db()->query("SELECT * FROM contacts ORDER BY id DESC LIMIT 50");
        $rows = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
        $has = contacts_has_read_column();
        foreach ($rows as &$r) { $r['is_read'] = $has ? (int)($r['is_read'] ?? 0) : 0; }
        return $rows;
    }
    $rows = array_reverse($_SESSION['demo_contacts'] ?? []);
    $read = $_SESSION['demo_contacts_read'] ?? [];
    $replies = $_SESSION['demo_contact_replies'] ?? [];
    foreach ($rows as &$r) {
        $r['is_read'] = in_array((int)($r['id'] ?? 0), $read, true) ? 1 : 0;
        $r['reply_note'] = $replies[(int)($r['id'] ?? 0)] ?? '';
    }
    return $rows;
}
function admin_contact($id) {
    foreach (admin_contacts() as $c) if ((int)($c['id'] ?? 0) === (int)$id) return $c;
    return null;
}
function unread_contacts_count() {
    $n = 0;
    foreach (admin_contacts() as $c) if (empty($c['is_read'])) $n++;
    return $n;
}
function set_contact_read($id) {
    if (!is_demo()) {
        if (!contacts_has_read_column()) return false;
        $st = db()->prepare("UPDATE contacts SET is_read=1 WHERE id=?");
        $st->bind_param('i', $id); return $st->execute();
    }
    $read = $_SESSION['demo_contacts_read'] ?? [];
    if (!in_array((int)$id, $read, true)) $read[] = (int)$id;
    $_SESSION['demo_contacts_read'] = $read;
    return true;
}
function save_contact_reply($id, $note) {
    $note = trim($note);
    if (!is_demo()) {
        if (!contacts_has_read_column()) return false;
        $st = db()->prepare("UPDATE contacts SET reply_note=? WHERE id=?");
        $st->bind_param('si', $note, $id); return $st->execute();
    }
    $_SESSION['demo_contact_replies'][(int)$id] = $note;
    return true;
}
function admin_admission($id) {
    foreach (admin_admissions() as $a) if ((int)($a['id'] ?? 0) === (int)$id) return $a;
    return null;
}
function set_admission_status($id, $status) {
    $allowed = ['pending', 'approved', 'rejected'];
    if (!in_array($status, $allowed, true)) return false;
    if (!is_demo()) {
        $st = db()->prepare("UPDATE admissions SET status=? WHERE id=?");
        $st->bind_param('si', $status, $id); return $st->execute();
    }
    foreach ($_SESSION['demo_admissions'] as &$a) if ((int)$a['id'] === (int)$id) { $a['status'] = $status; return true; }
    return false;
}

// ---------------- users / auth ----------------
function demo_users() {
    if (!isset($_SESSION['demo_users'])) {
        $_SESSION['demo_users'] = [
            ['id' => 1, 'name' => 'অ্যাডমিন', 'email' => 'admin@katiadischool.local', 'phone' => '09612 345 678', 'password' => password_hash('change-me', PASSWORD_DEFAULT), 'role' => 'admin', 'class' => '', 'section' => '', 'roll' => '', 'student_id' => null],
            ['id' => 2, 'name' => 'শিক্ষক (নমুনা)', 'email' => 'teacher@katiadischool.local', 'phone' => '01712345678', 'password' => password_hash('demo123', PASSWORD_DEFAULT), 'role' => 'teacher', 'class' => '8', 'section' => 'ক', 'roll' => '', 'student_id' => null],
            ['id' => 3, 'name' => 'শিক্ষার্থী (নমুনা)', 'email' => 'student@katiadischool.local', 'phone' => '01712345679', 'password' => password_hash('demo123', PASSWORD_DEFAULT), 'role' => 'student', 'class' => '8', 'section' => 'ক', 'roll' => '১', 'student_id' => 1],
        ];
    }
    return $_SESSION['demo_users'];
}
function find_user_by_email($email) {
    if (!is_demo()) {
        $st = db()->prepare("SELECT * FROM users WHERE email=?");
        $st->bind_param('s', $email); $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }
    foreach (demo_users() as $u) if (strcasecmp($u['email'], $email) === 0) return $u;
    return null;
}
function normalize_bd_phone($s) {
    $d = preg_replace('/[^\d]/', '', (string)$s);
    if (strpos($d, '880') === 0 && strlen($d) === 13) $d = '0' . substr($d, 3);
    return $d;
}
function is_bd_mobile($s) { return preg_match('/^01[3-9]\d{8}$/', normalize_bd_phone($s)) === 1; }
function find_user_by_phone($phone) {
    $phone = normalize_bd_phone($phone);
    if (!is_demo()) {
        $st = db()->prepare("SELECT * FROM users WHERE phone=?");
        $st->bind_param('s', $phone); $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }
    foreach (demo_users() as $u) if (normalize_bd_phone($u['phone'] ?? '') === $phone) return $u;
    return null;
}
function login_user($identity, $pass) {
    $identity = trim($identity);
    $u = is_bd_mobile($identity) ? find_user_by_phone($identity) : find_user_by_email($identity);
    if (!$u || !password_verify($pass, $u['password'])) return null;
    // আগের অ্যাকাউন্টের সেশন-ডেটা (ভূমিকা/শ্রেণি/রোল) পুরোপুরি মুছে তারপর নতুন লগইন বসাও —
    // নইলে শিক্ষার্থী লগইনের পর শিক্ষক লগইন করলেও পুরোনো ডেটা থেকে যায়।
    logout_user();
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['user_name'] = $u['name'];
    $_SESSION['user_email'] = $u['email'];
    $_SESSION['user_role'] = $u['role'];
    $_SESSION['user_class'] = $u['class'] ?? '';
    $_SESSION['user_section'] = $u['section'] ?? '';
    $_SESSION['user_roll'] = $u['roll'] ?? '';
    $_SESSION['user_student_id'] = $u['student_id'] ?? null;
    return $u;
}
function current_user() {
    if (empty($_SESSION['user_id'])) return null;
    return ['id' => $_SESSION['user_id'], 'name' => $_SESSION['user_name'] ?? '', 'email' => $_SESSION['user_email'] ?? '', 'role' => $_SESSION['user_role'] ?? 'student', 'class' => $_SESSION['user_class'] ?? '', 'section' => $_SESSION['user_section'] ?? '', 'roll' => $_SESSION['user_roll'] ?? '', 'student_id' => $_SESSION['user_student_id'] ?? null];
}
function is_admin() { $u = current_user(); return $u && $u['role'] === 'admin'; }
function is_teacher() { $u = current_user(); return $u && $u['role'] === 'teacher'; }
function logout_user($destroy = false) {
    foreach (['user_id','user_name','user_email','user_role','user_class','user_section','user_roll','user_student_id','csrf'] as $k) unset($_SESSION[$k]);
    $_SESSION = [];
    if ($destroy && session_status() === PHP_SESSION_ACTIVE) {
        // সেশন কুকি মুছে সেশন পুরোপুরি ধ্বংস করো (লগআউটের সময়)।
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    } elseif (session_status() === PHP_SESSION_ACTIVE) {
        // ভূমিকা বদলের সময়: ডেটা মুছে নতুন সেশন আইডি নাও (session fixation রোধ)।
        session_regenerate_id(true);
    }
}
function admin_users() {
    if (!is_demo()) {
        $rs = db()->query("SELECT id,name,email,phone,role,class,section,roll,student_id FROM users ORDER BY id");
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    return array_map(fn($u) => ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone'], 'role' => $u['role'], 'class' => $u['class'], 'section' => $u['section'], 'roll' => $u['roll'], 'student_id' => $u['student_id']], demo_users());
}
function admin_save_user($data, $id = null) {
    $hash = !empty($data['password']) ? password_hash($data['password'], PASSWORD_DEFAULT) : null;
    if (!is_demo()) {
        if ($id) {
            if ($hash) {
                $st = db()->prepare("UPDATE users SET name=?,email=?,phone=?,password=?,role=?,class=?,section=?,roll=?,student_id=? WHERE id=?");
                $st->bind_param('ssssssssii', $data['name'], $data['email'], $data['phone'], $hash, $data['role'], $data['class'], $data['section'], $data['roll'], $data['student_id'], $id);
            } else {
                $st = db()->prepare("UPDATE users SET name=?,email=?,phone=?,role=?,class=?,section=?,roll=?,student_id=? WHERE id=?");
                $st->bind_param('sssssssii', $data['name'], $data['email'], $data['phone'], $data['role'], $data['class'], $data['section'], $data['roll'], $data['student_id'], $id);
            }
            return $st->execute();
        }
        $st = db()->prepare("INSERT INTO users (name,email,phone,password,role,class,section,roll,student_id) VALUES (?,?,?,?,?,?,?,?,?)");
        $st->bind_param('ssssssssi', $data['name'], $data['email'], $data['phone'], $hash, $data['role'], $data['class'], $data['section'], $data['roll'], $data['student_id']);
        return $st->execute();
    }
    $users = demo_users();
    if ($id) {
        foreach ($users as &$u) if ((int)$u['id'] === (int)$id) {
            $u['name'] = $data['name']; $u['email'] = $data['email']; $u['phone'] = $data['phone'];
            $u['role'] = $data['role']; $u['class'] = $data['class']; $u['section'] = $data['section'];
            $u['roll'] = $data['roll']; $u['student_id'] = $data['student_id'] ?: null;
            if ($hash) $u['password'] = $hash;
        }
    } else {
        $nid = max(array_column($users, 'id')) + 1;
        $users[] = ['id' => $nid, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $hash ?: password_hash('demo123', PASSWORD_DEFAULT), 'role' => $data['role'], 'class' => $data['class'], 'section' => $data['section'], 'roll' => $data['roll'], 'student_id' => $data['student_id'] ?: null];
    }
    $_SESSION['demo_users'] = $users;
    return true;
}

// ---------------- visitor stats ----------------
function track_visit() {
    if (!empty($_SESSION['visit_tracked'])) return;
    $_SESSION['visit_tracked'] = 1;
    if (is_demo()) {
        $_SESSION['demo_visits'] = ($_SESSION['demo_visits'] ?? 0) + 1;
        return;
    }
    $today = date('Y-m-d');
    $st = db()->prepare("INSERT INTO visitors (visit_date, cnt) VALUES (?,1) ON DUPLICATE KEY UPDATE cnt=cnt+1");
    $st->bind_param('s', $today); $st->execute();
}
function visitor_stats() {
    if (is_demo()) {
        $n = (int)($_SESSION['demo_visits'] ?? 0);
        return ['today' => $n, 'yesterday' => 0, 'month' => $n, 'year' => $n, 'total' => $n];
    }
    $q = fn($sql) => (int)(db()->query($sql)->fetch_row()[0] ?? 0);
    $today = date('Y-m-d'); $yest = date('Y-m-d', strtotime('-1 day'));
    $month = date('Y-m-01'); $year = date('Y-01-01');
    return [
        'today' => $q("SELECT COALESCE(SUM(cnt),0) FROM visitors WHERE visit_date='$today'"),
        'yesterday' => $q("SELECT COALESCE(SUM(cnt),0) FROM visitors WHERE visit_date='$yest'"),
        'month' => $q("SELECT COALESCE(SUM(cnt),0) FROM visitors WHERE visit_date>='$month'"),
        'year' => $q("SELECT COALESCE(SUM(cnt),0) FROM visitors WHERE visit_date>='$year'"),
        'total' => $q("SELECT COALESCE(SUM(cnt),0) FROM visitors"),
    ];
}

// ---------------- admin dashboard ----------------
function admin_stats() {
    $vs = visitor_stats();
    $pending = 0;
    foreach (admin_admissions() as $a) if (($a['status'] ?? '') === 'pending') $pending++;
    return [
        'notices' => count(crud_list('notices')),
        'teachers' => count(crud_list('teachers')),
        'students' => count(crud_list('students')),
        'admissions' => count(admin_admissions()),
        'admissions_pending' => $pending,
        'contacts' => count(admin_contacts()),
        'contacts_unread' => unread_contacts_count(),
        'events' => count(crud_list('events')),
        'visitors_today' => $vs['today'],
        'visitors_total' => $vs['total'],
    ];
}


// ---------------- Settings (key-value) ----------------
function get_setting($key, $default = '') {
    if (!is_demo()) {
        $st = db()->prepare("SELECT value FROM settings WHERE `key`=?");
        $st->bind_param('s', $key); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        return $r ? $r['value'] : $default;
    }
    $over = $_SESSION['demo_settings'] ?? [];
    return $over[$key] ?? $default;
}
function set_setting($key, $value) {
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
        $st->bind_param('ss', $key, $value);
        return $st->execute();
    }
    $_SESSION['demo_settings'][$key] = $value;
    return true;
}
function delete_admission($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM admissions WHERE id=?");
        $st->bind_param('i', $id); return $st->execute();
    }
    $_SESSION['demo_admissions'] = array_values(array_filter($_SESSION['demo_admissions'] ?? [], fn($a) => (int)($a['id'] ?? 0) !== (int)$id));
    return true;
}
function delete_contact($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM contacts WHERE id=?");
        $st->bind_param('i', $id); return $st->execute();
    }
    $_SESSION['demo_contacts'] = array_values(array_filter($_SESSION['demo_contacts'] ?? [], fn($c) => (int)($c['id'] ?? 0) !== (int)$id));
    return true;
}
function admin_delete_user($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM users WHERE id=?");
        $st->bind_param('i', $id); return $st->execute();
    }
    $_SESSION['demo_users'] = array_values(array_filter(demo_users(), fn($u) => (int)$u['id'] !== (int)$id));
    return true;
}

// ---------------- patch3: 14 new features ----------------
require_once __DIR__ . '/features.php';
