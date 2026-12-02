<?php
// কটিয়াদি সরকারি স্কুল — 14 new features helpers (patch3, 2026-12-02).
// Live MySQL হলে DB-তে, ডেমো মোডে সেশনে সংরক্ষণ হয় (attendance প্যাটার্ন)।
// db.php-এর শেষে require করা হয় — db()/crud_*/parse_subject_marks() ব্যবহার করে।

// ---------- generic session tables (demo mode) ----------
function demo_tbl($name, $seed) {
    $over = $_SESSION['demo_tbl_' . $name] ?? [];
    $del = $_SESSION['demo_tbl_del_' . $name] ?? [];
    $by = [];
    foreach ($seed as $r) $by[(int)$r['id']] = $r;
    foreach ($over as $id => $r) $by[(int)$id] = $r;
    foreach ($del as $id) unset($by[(int)$id]);
    ksort($by);
    return array_values($by);
}
function demo_tbl_save($name, $seed, $row, $id = null) {
    $rows = demo_tbl($name, $seed);
    $max = 0; foreach ($rows as $r) $max = max($max, (int)$r['id']);
    $nid = $id ?: ($max + 1);
    $row['id'] = (int)$nid;
    $over = $_SESSION['demo_tbl_' . $name] ?? [];
    $over[(int)$nid] = $row;
    $_SESSION['demo_tbl_' . $name] = $over;
    return (int)$nid;
}
function demo_tbl_del($name, $id) {
    $_SESSION['demo_tbl_del_' . $name][] = (int)$id;
    $over = $_SESSION['demo_tbl_' . $name] ?? [];
    unset($over[(int)$id]);
    $_SESSION['demo_tbl_' . $name] = $over;
    return true;
}

// ---------- 1. Digital Student ID ----------
function student_code($st) {
    if (!empty($st['student_code'])) return trim($st['student_code']);
    if (!empty($st['register_no'])) return trim($st['register_no']);
    return 'KGS-' . date('Y') . '-' . str_pad((int)($st['id'] ?? 0), 3, '0', STR_PAD_LEFT);
}
function verify_student_by_code($code) {
    $code = trim((string)$code);
    if ($code === '') return null;
    foreach (get_students() as $s) if (strcasecmp(student_code($s), $code) === 0) return $s;
    return null;
}
function verify_url_for($code) {
    return SITE_URL . '/verify-id.php?code=' . rawurlencode($code);
}

// ---------- 2. Academic Progress Tracker ----------
function student_progress($student_id) {
    $results = [];
    foreach (crud_list('exam_results') as $r) if ((int)$r['student_id'] === (int)$student_id) $results[] = $r;
    $rank = ['১ম সাময়িক পরীক্ষা' => 1, '২য় সাময়িক পরীক্ষা' => 2, 'বার্ষিক পরীক্ষা' => 3];
    usort($results, function ($a, $b) use ($rank) {
        $c = strcmp((string)($a['year'] ?? ''), (string)($b['year'] ?? ''));
        if ($c !== 0) return $c;
        return ($rank[$a['exam']] ?? 0) <=> ($rank[$b['exam']] ?? 0);
    });
    $subjects = [];
    $gpa_trend = [];
    foreach ($results as $r) {
        $label = $r['exam'] . ' ' . $r['year'];
        $gpa_trend[] = ['label' => $label, 'gpa' => (float)en_digits($r['gpa'] ?? '0'), 'grade' => $r['grade'] ?? '', 'total' => (int)($r['total'] ?? 0)];
        foreach (parse_subject_marks($r['subjects'] ?? '') as $m) $subjects[$m['subject']][$label] = $m['marks'];
    }
    $summary = [];
    foreach ($subjects as $sub => $vals) {
        $summary[] = ['subject' => $sub, 'avg' => round(array_sum($vals) / count($vals), 1), 'best' => max($vals), 'latest' => end($vals), 'count' => count($vals)];
    }
    usort($summary, fn($a, $b) => $a['avg'] <=> $b['avg']);
    return ['results' => $results, 'subjects' => $subjects, 'summary' => $summary, 'gpa_trend' => $gpa_trend];
}

// ---------- 6. Digital School Diary ----------
function diary_list($class = null, $section = null, $date = null) {
    $list = crud_list('diary_entries');
    if ($class !== null && $class !== '') $list = array_values(array_filter($list, fn($r) => (string)($r['class'] ?? '') === (string)$class));
    if ($section !== null && $section !== '') $list = array_values(array_filter($list, fn($r) => ($r['section'] ?? '') === $section));
    if ($date !== null && $date !== '') $list = array_values(array_filter($list, fn($r) => ($r['entry_date'] ?? '') === $date));
    usort($list, fn($a, $b) => strcmp($b['entry_date'] ?? '', $a['entry_date'] ?? ''));
    return $list;
}

// ---------- 3. Exam Seating Plan ----------
function seating_rooms($exam = null) {
    if (!is_demo()) {
        $sql = "SELECT * FROM seating_rooms" . ($exam !== null ? " WHERE exam=?" : "") . " ORDER BY id";
        $st = db()->prepare($sql);
        if (!$st) return [];
        if ($exam !== null) $st->bind_param('s', $exam);
        $st->execute();
        $rs = $st->get_result();
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('seating_rooms', $GLOBALS['SEED_SEATING_ROOMS'] ?? []);
    if ($exam !== null) $list = array_values(array_filter($list, fn($r) => ($r['exam'] ?? '') === $exam));
    return $list;
}
function seating_room($id) {
    foreach (seating_rooms() as $r) if ((int)$r['id'] === (int)$id) return $r;
    return null;
}
function seating_save_room($data, $id = null) {
    $row = ['exam' => trim($data['exam'] ?? ''), 'class' => trim($data['class'] ?? ''), 'room_name' => trim($data['room_name'] ?? ''), 'rows' => max(1, (int)($data['rows'] ?? 5)), 'cols' => max(1, (int)($data['cols'] ?? 6)), 'capacity' => max(1, (int)($data['capacity'] ?? 30))];
    if ($row['exam'] === '' || $row['room_name'] === '') return false;
    if (!is_demo()) {
        if ($id) {
            $st = db()->prepare("UPDATE seating_rooms SET exam=?, class=?, room_name=?, `rows`=?, cols=?, capacity=? WHERE id=?");
            if (!$st) return false;
            $st->bind_param('sssiiii', $row['exam'], $row['class'], $row['room_name'], $row['rows'], $row['cols'], $row['capacity'], $id);
            return $st->execute();
        }
        $st = db()->prepare("INSERT INTO seating_rooms (exam, class, room_name, `rows`, cols, capacity) VALUES (?,?,?,?,?,?)");
        if (!$st) return false;
        $st->bind_param('sssiii', $row['exam'], $row['class'], $row['room_name'], $row['rows'], $row['cols'], $row['capacity']);
        return $st->execute();
    }
    return demo_tbl_save('seating_rooms', $GLOBALS['SEED_SEATING_ROOMS'] ?? [], $row, $id);
}
function seating_delete_room($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM seating_rooms WHERE id=?");
        if (!$st) return false;
        $st->bind_param('i', $id); return $st->execute();
    }
    return demo_tbl_del('seating_rooms', $id);
}
function seating_assignments($exam, $class = null) {
    if (!is_demo()) {
        $sql = "SELECT a.*, s.name AS student_name, s.roll AS student_roll FROM seating_assignments a LEFT JOIN students s ON s.id=a.student_id WHERE a.exam=?" . ($class !== null ? " AND a.class=?" : "") . " ORDER BY a.room_id, a.seat_no";
        $st = db()->prepare($sql);
        if (!$st) return [];
        if ($class !== null) $st->bind_param('ss', $exam, $class); else $st->bind_param('s', $exam);
        $st->execute();
        $rs = $st->get_result();
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('seating_assignments', []);
    $list = array_values(array_filter($list, fn($r) => ($r['exam'] ?? '') === $exam && ($class === null || (string)($r['class'] ?? '') === (string)$class)));
    foreach ($list as &$r) { $s = get_student($r['student_id']); $r['student_name'] = $s['name'] ?? ''; $r['student_roll'] = $s['roll'] ?? ''; }
    usort($list, fn($a, $b) => ((int)$a['room_id'] <=> (int)$b['room_id']) ?: ((int)$a['seat_no'] <=> (int)$b['seat_no']));
    return $list;
}
function seating_generate($exam, $class, $section, $room_ids) {
    $students = array_values(array_filter(get_students(), fn($s) => (string)($s['class'] ?? '') === (string)$class && ($s['section'] ?? '') === $section));
    usort($students, fn($a, $b) => (int)en_digits($a['roll'] ?? '0') <=> (int)en_digits($b['roll'] ?? '0'));
    $rooms = [];
    foreach ((array)$room_ids as $rid) { $r = seating_room($rid); if ($r && ($r['exam'] ?? '') === $exam) $rooms[] = $r; }
    if (!$rooms || !$students) return ['assigned' => 0, 'unassigned' => count($students), 'rooms' => 0];
    // পুরোনো বিন্যাস মুছে নতুন করে বানাও (এই পরীক্ষা+শ্রেণি+শাখার জন্য)।
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM seating_assignments WHERE exam=? AND class=? AND section=?");
        if ($st) { $st->bind_param('sss', $exam, $class, $section); $st->execute(); }
    } else {
        $keep = array_values(array_filter(demo_tbl('seating_assignments', []), fn($r) => !(($r['exam'] ?? '') === $exam && (string)($r['class'] ?? '') === (string)$class && ($r['section'] ?? '') === $section)));
        $_SESSION['demo_tbl_seating_assignments'] = [];
        foreach ($keep as $r) $_SESSION['demo_tbl_seating_assignments'][(int)$r['id']] = $r;
    }
    $assigned = 0; $idx = 0;
    foreach ($rooms as $room) {
        $cap = (int)($room['capacity'] ?? 0);
        if ($cap <= 0) $cap = (int)($room['rows'] ?? 5) * (int)($room['cols'] ?? 6);
        for ($seat = 1; $seat <= $cap && $idx < count($students); $seat++, $idx++) {
            $row = ['exam' => $exam, 'class' => (string)$class, 'section' => $section, 'room_id' => (int)$room['id'], 'student_id' => (int)$students[$idx]['id'], 'seat_no' => $seat];
            if (!is_demo()) {
                $st = db()->prepare("INSERT INTO seating_assignments (exam, class, section, room_id, student_id, seat_no) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id), seat_no=VALUES(seat_no)");
                if ($st) { $st->bind_param('sssiii', $row['exam'], $row['class'], $row['section'], $row['room_id'], $row['student_id'], $row['seat_no']); $st->execute(); }
            } else {
                demo_tbl_save('seating_assignments', [], $row);
            }
            $assigned++;
        }
    }
    return ['assigned' => $assigned, 'unassigned' => count($students) - $assigned, 'rooms' => count($rooms)];
}
function seating_lookup($exam, $class, $roll) {
    $roll_n = (int)en_digits(trim((string)$roll));
    foreach (seating_assignments($exam, $class) as $a) {
        if ((int)en_digits($a['student_roll'] ?? '') === $roll_n) {
            $a['room'] = seating_room($a['room_id']);
            return $a;
        }
    }
    return null;
}

// ---------- 4. Result Correction Request ----------
function correction_tracking_code() {
    return 'KGS-CR-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}
function correction_submit($d) {
    $code = correction_tracking_code();
    $row = ['tracking_code' => $code, 'exam' => trim($d['exam'] ?? ''), 'year' => en_digits(trim($d['year'] ?? date('Y'))), 'class' => trim($d['class'] ?? ''), 'section' => trim($d['section'] ?? ''), 'roll' => trim($d['roll'] ?? ''), 'subject' => trim($d['subject'] ?? ''), 'problem' => trim($d['problem'] ?? ''), 'status' => 'pending', 'note' => ''];
    if ($row['exam'] === '' || $row['roll'] === '' || $row['subject'] === '' || $row['problem'] === '') return false;
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO correction_requests (tracking_code, exam, year, class, section, roll, subject, problem, status) VALUES (?,?,?,?,?,?,?,?,?)");
        if (!$st) return false;
        $st->bind_param('sssssssss', $row['tracking_code'], $row['exam'], $row['year'], $row['class'], $row['section'], $row['roll'], $row['subject'], $row['problem'], $row['status']);
        return $st->execute() ? $code : false;
    }
    $row['created_at'] = date('Y-m-d H:i:s');
    demo_tbl_save('corrections', $GLOBALS['SEED_CORRECTIONS'] ?? [], $row);
    return $code;
}
function correction_get_by_code($code) {
    $code = trim((string)$code);
    if ($code === '') return null;
    foreach (correction_list() as $r) if (strcasecmp($r['tracking_code'] ?? '', $code) === 0) return $r;
    return null;
}
function correction_list() {
    if (!is_demo()) {
        $rs = db()->query("SELECT * FROM correction_requests ORDER BY id DESC");
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('corrections', $GLOBALS['SEED_CORRECTIONS'] ?? []);
    return array_reverse($list);
}
function correction_set_status($id, $status, $note = '') {
    $status = in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'pending';
    if (!is_demo()) {
        $st = db()->prepare("UPDATE correction_requests SET status=?, note=? WHERE id=?");
        if (!$st) return false;
        $st->bind_param('ssi', $status, $note, $id);
        return $st->execute();
    }
    foreach (demo_tbl('corrections', $GLOBALS['SEED_CORRECTIONS'] ?? []) as $r) {
        if ((int)$r['id'] === (int)$id) {
            $r['status'] = $status; $r['note'] = trim($note);
            demo_tbl_save('corrections', $GLOBALS['SEED_CORRECTIONS'] ?? [], $r, (int)$id);
            return true;
        }
    }
    return false;
}
function corrections_pending_count() {
    $n = 0;
    foreach (correction_list() as $r) if (($r['status'] ?? '') === 'pending') $n++;
    return $n;
}

// ---------- 5. Parent-Teacher Meeting Booking ----------
function ptm_events() {
    if (!is_demo()) {
        $rs = db()->query("SELECT * FROM ptm_events ORDER BY event_date DESC, id DESC");
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('ptm_events', $GLOBALS['SEED_PTM_EVENTS'] ?? []);
    usort($list, fn($a, $b) => strcmp($b['event_date'] ?? '', $a['event_date'] ?? ''));
    return $list;
}
function ptm_event($id) {
    foreach (ptm_events() as $e) if ((int)$e['id'] === (int)$id) return $e;
    return null;
}
function ptm_slots($event_id) {
    if (!is_demo()) {
        $st = db()->prepare("SELECT * FROM ptm_slots WHERE event_id=? ORDER BY id");
        if (!$st) return [];
        $st->bind_param('i', $event_id); $st->execute();
        $rs = $st->get_result();
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    return array_values(array_filter(demo_tbl('ptm_slots', $GLOBALS['SEED_PTM_SLOTS'] ?? []), fn($r) => (int)($r['event_id'] ?? 0) === (int)$event_id));
}
function ptm_slot($id) {
    if (!is_demo()) {
        $st = db()->prepare("SELECT * FROM ptm_slots WHERE id=?");
        if (!$st) return null;
        $st->bind_param('i', $id); $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }
    foreach (demo_tbl('ptm_slots', $GLOBALS['SEED_PTM_SLOTS'] ?? []) as $r) if ((int)$r['id'] === (int)$id) return $r;
    return null;
}
function ptm_bookings($event_id = null) {
    if (!is_demo()) {
        $sql = "SELECT b.*, s.slot_time, s.event_id FROM ptm_bookings b JOIN ptm_slots s ON s.id=b.slot_id" . ($event_id !== null ? " WHERE s.event_id=?" : "") . " ORDER BY b.id DESC";
        $st = db()->prepare($sql);
        if (!$st) return [];
        if ($event_id !== null) $st->bind_param('i', $event_id);
        $st->execute();
        $rs = $st->get_result();
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('ptm_bookings', []);
    if ($event_id !== null) {
        $slot_ids = array_map(fn($s) => (int)$s['id'], ptm_slots($event_id));
        $list = array_values(array_filter($list, fn($b) => in_array((int)($b['slot_id'] ?? 0), $slot_ids, true)));
    }
    foreach ($list as &$b) { $s = ptm_slot($b['slot_id']); $b['slot_time'] = $s['slot_time'] ?? ''; $b['event_id'] = $s['event_id'] ?? null; }
    return array_reverse($list);
}
function ptm_slot_booked($slot_id) {
    foreach (ptm_bookings() as $b) if ((int)($b['slot_id'] ?? 0) === (int)$slot_id) return $b;
    return null;
}
function ptm_save_event($data, $id = null) {
    // সাবধান: ফরমে status ফিল্ড নেই — $data['status'] সরাসরি পড়লে NULL হয়ে
    // INSERT ব্যর্থ হতো ("Column 'status' cannot be null")। তাই ফলব্যাকসহ পড়া হয়।
    $status = in_array($data['status'] ?? 'open', ['open', 'closed'], true) ? ($data['status'] ?? 'open') : 'open';
    $row = ['title' => trim($data['title'] ?? ''), 'event_date' => trim($data['event_date'] ?? ''), 'description' => trim($data['description'] ?? ''), 'status' => $status];
    if ($row['title'] === '' || $row['event_date'] === '') return false;
    if (!is_demo()) {
        if ($id) {
            $st = db()->prepare("UPDATE ptm_events SET title=?, event_date=?, description=?, status=? WHERE id=?");
            if (!$st) return false;
            $st->bind_param('ssssi', $row['title'], $row['event_date'], $row['description'], $row['status'], $id);
            return $st->execute() ? (int)$id : false;
        }
        $st = db()->prepare("INSERT INTO ptm_events (title, event_date, description, status) VALUES (?,?,?,?)");
        if (!$st) return false;
        $st->bind_param('ssss', $row['title'], $row['event_date'], $row['description'], $row['status']);
        // সফল হলে নতুন ইভেন্টের id ফেরত দাও (আগে শুধু true ফিরত, ফলে স্লট
        // ভুল ইভেন্টে (id 1) বসে যেত)।
        return $st->execute() ? (int)db()->insert_id : false;
    }
    return demo_tbl_save('ptm_events', $GLOBALS['SEED_PTM_EVENTS'] ?? [], $row, $id);
}
function ptm_delete_event($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM ptm_events WHERE id=?");
        if (!$st) return false;
        $st->bind_param('i', $id); return $st->execute();
    }
    return demo_tbl_del('ptm_events', $id);
}
function ptm_save_slot($event_id, $slot_time) {
    $slot_time = trim($slot_time);
    if ($slot_time === '' || !ptm_event($event_id)) return false;
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO ptm_slots (event_id, slot_time) VALUES (?,?)");
        if (!$st) return false;
        $st->bind_param('is', $event_id, $slot_time);
        return $st->execute();
    }
    return demo_tbl_save('ptm_slots', $GLOBALS['SEED_PTM_SLOTS'] ?? [], ['event_id' => (int)$event_id, 'slot_time' => $slot_time]);
}
function ptm_delete_slot($id) {
    if (ptm_slot_booked($id)) return false;
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM ptm_slots WHERE id=?");
        if (!$st) return false;
        $st->bind_param('i', $id); return $st->execute();
    }
    return demo_tbl_del('ptm_slots', $id);
}
function ptm_book($slot_id, $data) {
    $slot = ptm_slot($slot_id);
    if (!$slot) return ['ok' => false, 'msg' => 'এই স্লটটি পাওয়া যায়নি।'];
    $ev = ptm_event($slot['event_id']);
    if (!$ev || ($ev['status'] ?? '') !== 'open') return ['ok' => false, 'msg' => 'এই সভার বুকিং এখন বন্ধ আছে।'];
    if (ptm_slot_booked($slot_id)) return ['ok' => false, 'msg' => 'দুঃখিত — এই স্লটটি ইতিমধ্যে বুক হয়ে গেছে। অন্য স্লট বেছে নিন।'];
    $row = ['slot_id' => (int)$slot_id, 'student_name' => trim($data['student_name'] ?? ''), 'class' => trim($data['class'] ?? ''), 'section' => trim($data['section'] ?? ''), 'roll' => trim($data['roll'] ?? ''), 'guardian_name' => trim($data['guardian_name'] ?? ''), 'guardian_phone' => trim($data['guardian_phone'] ?? '')];
    if ($row['student_name'] === '' || $row['guardian_name'] === '' || $row['guardian_phone'] === '') return ['ok' => false, 'msg' => 'শিক্ষার্থীর নাম, অভিভাবকের নাম ও ফোন নম্বর দিন।'];
    if (!is_demo()) {
        $st = db()->prepare("INSERT INTO ptm_bookings (slot_id, student_name, class, section, roll, guardian_name, guardian_phone) VALUES (?,?,?,?,?,?,?)");
        if (!$st) return ['ok' => false, 'msg' => 'বুকিং সংরক্ষণ করা যায়নি।'];
        $st->bind_param('issssss', $row['slot_id'], $row['student_name'], $row['class'], $row['section'], $row['roll'], $row['guardian_name'], $row['guardian_phone']);
        return $st->execute() ? ['ok' => true, 'msg' => 'বুকিং সম্পন্ন হয়েছে।'] : ['ok' => false, 'msg' => 'বুকিং সংরক্ষণ করা যায়নি — স্লটটি হয়তো এইমাত্র বুক হয়েছে।'];
    }
    $row['created_at'] = date('Y-m-d H:i:s');
    demo_tbl_save('ptm_bookings', [], $row);
    return ['ok' => true, 'msg' => 'বুকিং সম্পন্ন হয়েছে।'];
}
function ptm_bookings_count() { return count(ptm_bookings()); }

// ---------- 8. Digital Dispatch Register ----------
function dispatch_list($q = null) {
    if (!is_demo()) {
        if ($q !== null && trim($q) !== '') {
            $like = '%' . trim($q) . '%';
            $st = db()->prepare("SELECT * FROM dispatch_register WHERE dispatch_no LIKE ? OR subject LIKE ? ORDER BY id DESC");
            if (!$st) return [];
            $st->bind_param('ss', $like, $like); $st->execute();
            $rs = $st->get_result();
            return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
        }
        $rs = db()->query("SELECT * FROM dispatch_register ORDER BY id DESC");
        return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
    }
    $list = demo_tbl('dispatch', $GLOBALS['SEED_DISPATCH'] ?? []);
    if ($q !== null && trim($q) !== '') {
        $q = trim($q);
        $list = array_values(array_filter($list, fn($r) => mb_stripos($r['dispatch_no'] ?? '', $q) !== false || mb_stripos($r['subject'] ?? '', $q) !== false));
    }
    return array_reverse($list);
}
function dispatch_next_no() {
    $year = date('Y');
    $max = 0;
    foreach (dispatch_list() as $r) {
        if (preg_match('/^DISP-' . $year . '-(\\d+)$/', $r['dispatch_no'] ?? '', $m)) $max = max($max, (int)$m[1]);
    }
    return 'DISP-' . $year . '-' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
}
function dispatch_save($data, $id = null) {
    // PTM-এর status বাগের মতোই: $data['type'] সরাসরি পড়লে type ফিল্ড না থাকলে NULL হতো।
    $dtype = in_array($data['type'] ?? 'out', ['in', 'out'], true) ? ($data['type'] ?? 'out') : 'out';
    $row = ['dispatch_no' => trim($data['dispatch_no'] ?? '') ?: dispatch_next_no(), 'disp_date' => trim($data['disp_date'] ?? date('Y-m-d')), 'subject' => trim($data['subject'] ?? ''), 'from_name' => trim($data['from_name'] ?? ''), 'to_name' => trim($data['to_name'] ?? ''), 'type' => $dtype, 'file_link' => trim($data['file_link'] ?? '')];
    if ($row['subject'] === '') return false;
    if (!is_demo()) {
        if ($id) {
            $st = db()->prepare("UPDATE dispatch_register SET dispatch_no=?, disp_date=?, subject=?, from_name=?, to_name=?, type=?, file_link=? WHERE id=?");
            if (!$st) return false;
            $st->bind_param('sssssssi', $row['dispatch_no'], $row['disp_date'], $row['subject'], $row['from_name'], $row['to_name'], $row['type'], $row['file_link'], $id);
            return $st->execute();
        }
        $st = db()->prepare("INSERT INTO dispatch_register (dispatch_no, disp_date, subject, from_name, to_name, type, file_link) VALUES (?,?,?,?,?,?,?)");
        if (!$st) return false;
        $st->bind_param('sssssss', $row['dispatch_no'], $row['disp_date'], $row['subject'], $row['from_name'], $row['to_name'], $row['type'], $row['file_link']);
        return $st->execute();
    }
    return demo_tbl_save('dispatch', $GLOBALS['SEED_DISPATCH'] ?? [], $row, $id);
}
function dispatch_delete($id) {
    if (!is_demo()) {
        $st = db()->prepare("DELETE FROM dispatch_register WHERE id=?");
        if (!$st) return false;
        $st->bind_param('i', $id); return $st->execute();
    }
    return demo_tbl_del('dispatch', $id);
}

// ---------- 14. Virtual Campus Tour ----------
function get_tour_stops() {
    $list = crud_list('tour_stops');
    usort($list, fn($a, $b) => ((int)($a['sort_order'] ?? 0) <=> (int)($b['sort_order'] ?? 0)) ?: ((int)$a['id'] <=> (int)$b['id']));
    return $list;
}

// ---------- 7. Inventory ----------
function inventory_low_count() {
    $n = 0;
    foreach (crud_list('inventory') as $r) if ((int)($r['quantity'] ?? 0) <= (int)($r['threshold'] ?? 5)) $n++;
    return $n;
}
function diary_count() { return count(crud_list('diary_entries')); }

// ---------- 12. Global Website Search ----------
function site_search($q) {
    $q = trim((string)$q);
    if ($q === '') return [];
    $out = [];
    $score = function ($title, $body) use ($q) {
        if (mb_stripos($title, $q) !== false) return 3;
        if ($body !== '' && mb_stripos($body, $q) !== false) return 1;
        return 0;
    };
    foreach (crud_list('notices') as $n) {
        $s = $score($n['title'] ?? '', ($n['excerpt'] ?? '') . ' ' . ($n['body'] ?? ''));
        if ($s) $out[] = ['type' => 'নোটিশ', 'title' => $n['title'], 'desc' => $n['excerpt'] ?? '', 'url' => 'notice-detail.php?id=' . (int)$n['id'], 'score' => $s];
    }
    foreach (crud_list('teachers') as $t) {
        $s = $score($t['name'] ?? '', $t['designation'] ?? '');
        if ($s) $out[] = ['type' => 'শিক্ষক', 'title' => $t['name'], 'desc' => $t['designation'] ?? '', 'url' => 'teachers.php', 'score' => $s];
    }
    foreach (crud_list('events') as $e) {
        $s = $score($e['title'] ?? '', $e['description'] ?? '');
        if ($s) $out[] = ['type' => 'অনুষ্ঠান', 'title' => $e['title'], 'desc' => $e['description'] ?? '', 'url' => 'events.php', 'score' => $s];
    }
    foreach (crud_list('photo_albums') as $a) {
        $s = $score($a['title'] ?? '', $a['description'] ?? '');
        if ($s) $out[] = ['type' => 'ফটো অ্যালবাম', 'title' => $a['title'], 'desc' => $a['description'] ?? '', 'url' => 'album.php?id=' . (int)$a['id'], 'score' => $s];
    }
    foreach (crud_list('videos') as $v) {
        $s = $score($v['title'] ?? '', $v['description'] ?? '');
        if ($s) $out[] = ['type' => 'ভিডিও', 'title' => $v['title'], 'desc' => $v['description'] ?? '', 'url' => 'videos.php', 'score' => $s];
    }
    $pages = [
        ['পরীক্ষার ফলাফল', 'exam-results.php', 'পরীক্ষা, শ্রেণি ও রোল দিয়ে ফলাফল খুঁজুন'],
        ['অ্যাডমিট কার্ড', 'admit-card.php', 'পরীক্ষার অ্যাডমিট কার্ড ডাউনলোড করুন'],
        ['সনদপত্র', 'certificates.php', 'চারিত্রিক সনদপত্র, প্রশংসাপত্র ও স্থানান্তর সনদপত্র যাচাই'],
        ['অনলাইন ভর্তি', 'admission.php', 'ভর্তির আবেদন ফরম পূরণ করুন'],
        ['শ্রেণি রুটিন', 'routine.php', 'প্রতিদিনের ক্লাস রুটিন'],
        ['পাঠ্যসূচি', 'syllabus.php', 'শ্রেণিভিত্তিক পাঠ্যসূচি'],
        ['ফি প্রদান', 'fee-payment.php', 'বকেয়া ফি দেখুন ও বিকাশ/নগদে পরিশোধ করুন'],
        ['প্রতিষ্ঠানের তথ্য', 'institution-info.php', 'EIIN, শ্রেণি, শিক্ষার্থী সংখ্যাসহ প্রতিষ্ঠানের তথ্য'],
        ['প্রতিষ্ঠানের ইতিহাস', 'about.php', 'বিদ্যালয়ের ইতিহাস'],
        ['যোগাযোগ', 'contact.php', 'ঠিকানা, ফোন, ইমেইল ও যোগাযোগ ফরম'],
        ['ডিজিটাল পরিচয়পত্র', 'student-id.php', 'শিক্ষার্থীর QR পরিচয়পত্র দেখুন ও প্রিন্ট করুন'],
        ['পরিচয়পত্র যাচাই', 'verify-id.php', 'পরিচয়পত্রের কোড দিয়ে সত্যতা যাচাই করুন'],
        ['অগ্রগতি', 'progress.php', 'বিষয়ভিত্তিক অগ্রগতি ও জিপিএ'],
        ['আসন বিন্যাস', 'seating-plan.php', 'পরীক্ষার আসন খুঁজুন'],
        ['ফলাফল সংশোধন', 'result-correction.php', 'ফলাফলে ভুল থাকলে সংশোধনের আবেদন করুন'],
        ['অভিভাবক সভা', 'ptm-booking.php', 'অভিভাবক-শিক্ষক সাক্ষাতের সময় বুক করুন'],
        ['স্কুল ডায়েরি', 'diary.php', 'প্রতিদিনের বাড়ির কাজ ও ক্লাসের কাজ'],
        ['ক্যাম্পাস ভ্রমণ', 'campus-tour.php', 'বিদ্যালয় প্রাঙ্গণ ঘুরে দেখুন'],
    ];
    foreach ($pages as $p) {
        $s = $score($p[0], $p[2]);
        if ($s) $out[] = ['type' => 'পেজ', 'title' => $p[0], 'desc' => $p[2], 'url' => $p[1], 'score' => $s];
    }
    usort($out, fn($a, $b) => $b['score'] <=> $a['score']);
    return $out;
}

// ---------- 9. Annual Report ----------
function annual_report_stats($year) {
    $year = (string)$year;
    $by_class = ['6' => 0, '7' => 0, '8' => 0, '9' => 0, '10' => 0];
    foreach (get_students() as $s) if (isset($by_class[(string)($s['class'] ?? '')])) $by_class[(string)$s['class']]++;
    $teachers = 0; $staff = 0;
    foreach (get_teachers() as $t) { if (($t['type'] ?? 'teacher') === 'staff') $staff++; else $teachers++; }
    $exams = [];
    foreach (crud_list('exam_results') as $r) {
        if ((string)($r['year'] ?? '') !== $year) continue;
        $k = $r['exam'];
        if (!isset($exams[$k])) $exams[$k] = ['count' => 0, 'pass' => 0, 'gpa_sum' => 0.0, 'gpa_n' => 0];
        $exams[$k]['count']++;
        $g = (float)en_digits($r['gpa'] ?? '0');
        if ($g >= 1.0 && ($r['grade'] ?? '') !== 'F') $exams[$k]['pass']++;
        if ($g > 0) { $exams[$k]['gpa_sum'] += $g; $exams[$k]['gpa_n']++; }
    }
    $notices = 0;
    foreach (crud_list('notices') as $n) if (substr($n['publish_date'] ?? '', 0, 4) === $year) $notices++;
    $events = 0;
    foreach (crud_list('events') as $e) if (substr($e['event_date'] ?? '', 0, 4) === $year) $events++;
    $adm = ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
    foreach (admin_admissions() as $a) {
        $y = substr($a['created_at'] ?? '', 0, 4);
        if ($y !== '' && $y !== $year) continue;
        $adm['total']++;
        $st = $a['status'] ?? 'pending';
        if (isset($adm[$st])) $adm[$st]++;
    }
    $att_days = 0;
    if (!is_demo()) {
        $rs = db()->query("SELECT COUNT(DISTINCT att_date) c FROM attendance WHERE YEAR(att_date)=" . (int)$year);
        if ($rs) $att_days = (int)($rs->fetch_assoc()['c'] ?? 0);
    } else {
        $days = [];
        foreach ($_SESSION['demo_attendance'] ?? [] as $r) if (substr($r['att_date'] ?? '', 0, 4) === $year) $days[$r['att_date']] = true;
        $att_days = count($days);
    }
    return [
        'year' => $year, 'students_by_class' => $by_class, 'students_total' => array_sum($by_class),
        'teachers' => $teachers, 'staff' => $staff, 'exams' => $exams,
        'notices' => $notices, 'events' => $events, 'admissions' => $adm,
        'attendance_days' => $att_days, 'corrections' => count(correction_list()),
        'diary_entries' => diary_count(), 'inventory_items' => count(crud_list('inventory')),
    ];
}
