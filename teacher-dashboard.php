<?php
$page_title = 'শিক্ষক ড্যাশবোর্ড';
require_once __DIR__ . '/includes/header.php';
$u = current_user();
if (!$u || $u['role'] !== 'teacher') { redirect('login.php?role=teacher'); }
$cls = $u['class']; $sec = $u['section'];
$tab = $_GET['tab'] ?? 'overview';
if (!in_array($tab, ['overview', 'attendance', 'students', 'marks', 'notices', 'messages', 'diary', 'ptm'], true)) $tab = 'overview';
$msg = ''; $msg_type = 'success';
// ---------- আমার ক্লাস / বিষয় / শিক্ষার্থী ----------
$my_routines = get_routines($cls, $sec);
$today = today_bn_day();
$today_routines = array_values(array_filter($my_routines, fn($r) => ($r['day'] ?? '') === $today));
$my_subjects = array_values(array_unique(array_map(fn($r) => $r['subject'], $my_routines)));
$all_students = get_students();
$my_students = array_values(array_filter($all_students, fn($s) => (string)($s['class'] ?? '') === (string)$cls && ($s['section'] ?? '') === $sec));
$my_classes = [];
foreach ($my_routines as $r) { $k = $r['class'] . '|' . ($r['section'] ?? ''); $my_classes[$k]['class'] = $r['class']; $my_classes[$k]['section'] = $r['section'] ?? ''; $my_classes[$k]['subjects'][$r['subject']] = true; }
foreach ($my_classes as $k => $c) { $my_classes[$k]['students'] = count(array_filter($all_students, fn($s) => (string)($s['class'] ?? '') === (string)$c['class'] && ($s['section'] ?? '') === $c['section'])); }
// ---------- পরিসংখ্যান ----------
$att_sum = attendance_class_summary($cls, $sec);
$messages_all = admin_contacts();
$unread_msgs = 0; foreach ($messages_all as $m) if (empty($m['is_read'])) $unread_msgs++;
$my_results = array_values(array_filter(crud_list('exam_results'), fn($r) => (string)($r['class'] ?? '') === (string)$cls));
$upcoming_exams = array_values(array_unique(array_map(fn($r) => $r['exam'], $my_results)));
list($notices, $nt) = get_notices(5, 0);
$events = array_values(array_filter(get_events(10), fn($e) => ($e['event_date'] ?? '') >= date('Y-m-d')));
$events = array_slice($events, 0, 4);
// ---------- হাজিরা ফরমের অবস্থা ----------
$att_date = $_GET['att_date'] ?? date('Y-m-d');
$att_class = $_GET['att_class'] ?? $cls;
$att_section = $_GET['att_section'] ?? $sec;
$att_subjects = array_values(array_unique(array_map(fn($r) => $r['subject'], get_routines($att_class, $att_section))));
$att_subject = $_GET['att_subject'] ?? ($att_subjects[0] ?? '');
$att_students = array_values(array_filter($all_students, fn($s) => (string)($s['class'] ?? '') === (string)$att_class && ($s['section'] ?? '') === $att_section));
$saved_att = ($att_subject !== '') ? attendance_get($att_date, $att_class, $att_section, $att_subject) : [];
// ---------- POST কাজ ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { $msg = 'সেশন মেয়াদ শেষ হয়েছে — আবার চেষ্টা করুন।'; $msg_type = 'error'; }
    elseif (($_POST['action'] ?? '') === 'attendance') {
        $rows = [];
        foreach ($_POST['att'] ?? [] as $sid => $st) $rows[(int)$sid] = $st === 'absent' ? 'absent' : 'present';
        if (attendance_save($_POST['att_date'] ?? $att_date, $_POST['att_class'] ?? $att_class, $_POST['att_section'] ?? $att_section, $_POST['att_subject'] ?? $att_subject, $rows)) {
            $msg = 'হাজিরা সংরক্ষণ করা হয়েছে — উপস্থিত ' . bn(count(array_filter($rows, fn($v) => $v === 'present'))) . ' জন, অনুপস্থিত ' . bn(count(array_filter($rows, fn($v) => $v === 'absent'))) . ' জন।';
            $att_date = $_POST['att_date']; $att_class = $_POST['att_class']; $att_section = $_POST['att_section']; $att_subject = $_POST['att_subject'];
            $saved_att = attendance_get($att_date, $att_class, $att_section, $att_subject);
        } else { $msg = 'হাজিরা সংরক্ষণ করা যায়নি — ডাটাবেজে attendance টেবিল আছে কি না দেখুন।'; $msg_type = 'error'; }
    }
    elseif (($_POST['action'] ?? '') === 'marks') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $st = $sid ? get_student($sid) : null;
        $subs = parse_subject_marks($_POST['subjects'] ?? '');
        $year = en_digits(trim($_POST['year'] ?? date('Y')));
        $total = (int)($_POST['total'] ?? 0);
        if ($total <= 0) foreach ($subs as $s) $total += $s['marks'];
        if ($st && $subs) {
            $existing = null;
            foreach (crud_list('exam_results') as $r) if ((int)$r['student_id'] === $sid && $r['exam'] === $_POST['exam'] && (string)$r['year'] === (string)$year) { $existing = $r; break; }
            $ok = crud_save('exam_results', ['student_id' => $sid, 'exam' => $_POST['exam'], 'year' => $year, 'class' => $st['class'], 'section' => $st['section'], 'roll' => $st['roll'], 'subjects' => $_POST['subjects'], 'total' => $total, 'gpa' => $_POST['gpa'] ?? '', 'grade' => $_POST['grade'] ?? ''], $existing['id'] ?? null);
            $msg = $ok ? 'নম্বর সংরক্ষণ করা হয়েছে — ' . esc($st['name']) . ', মোট ' . bn($total) . '।' : 'নম্বর সংরক্ষণ করা যায়নি।';
            if (!$ok) $msg_type = 'error';
        } else { $msg = 'শিক্ষার্থী ও বিষয়ভিত্তিক নম্বর ঠিকভাবে দিন।'; $msg_type = 'error'; }
    }
    elseif (($_POST['action'] ?? '') === 'notice') {
        $ok = crud_save('notices', ['title' => trim($_POST['title'] ?? ''), 'category' => $_POST['category'] ?? 'সাধারণ', 'publish_date' => $_POST['publish_date'] ?? date('Y-m-d'), 'excerpt' => trim($_POST['excerpt'] ?? ''), 'body' => trim($_POST['body'] ?? ''), 'image' => '', 'is_pinned' => 0]);
        $msg = $ok ? 'নোটিশ প্রকাশ করা হয়েছে।' : 'নোটিশ সংরক্ষণ করা যায়নি।';
        if (!$ok) $msg_type = 'error';
    }
    elseif (($_POST['action'] ?? '') === 'diary') {
        $ok = crud_save('diary_entries', ['class' => $_POST['class'] ?? $cls, 'section' => $_POST['section'] ?? $sec, 'entry_date' => $_POST['entry_date'] ?? date('Y-m-d'), 'homework' => trim($_POST['homework'] ?? ''), 'classwork' => trim($_POST['classwork'] ?? ''), 'remarks' => trim($_POST['remarks'] ?? ''), 'created_by' => $u['name']]);
        $msg = $ok ? 'ডায়েরি লেখা সংরক্ষণ করা হয়েছে।' : 'ডায়েরি সংরক্ষণ করা যায়নি।';
        if (!$ok) $msg_type = 'error';
    }
    elseif (($_POST['action'] ?? '') === 'ptm_event') {
        $id = ptm_save_event($_POST);
        if ($id) {
            $slots = preg_split('/\r?\n/', trim($_POST['slots'] ?? ''));
            foreach ($slots as $s) { $s = trim($s); if ($s !== '') ptm_save_slot($id, $s); }
            $msg = 'সভা তৈরি করা হয়েছে।';
        } else { $msg = 'সভা তৈরি করা যায়নি — শিরোনাম ও তারিখ দিন।'; $msg_type = 'error'; }
    }
}
$tab_url = fn($t) => 'teacher-dashboard.php?tab=' . $t;
page_head('শিক্ষক ড্যাশবোর্ড', 'স্বাগতম, ' . $u['name']);
?>
<section class="section"><div class="container">
  <div class="dash-topbar">
    <p class="hello">আজ <b><?= esc($today) ?></b> — আপনার কর্মক্ষেত্র</p>
    <a class="btn btn-outline" href="logout.php"><?= ic('logout', 'ic-xs') ?> লগআউট</a>
  </div>
  <?php if ($msg): ?><div class="alert <?= esc($msg_type) ?>"><?= $msg ?></div><?php endif; ?>

  <div class="profile-hero">
    <div class="profile-avatar"><?= esc(initials($u['name'])) ?></div>
    <div>
      <h2><?= esc($u['name']) ?></h2>
      <p><?= esc($u['email']) ?><?= !empty($u['phone']) ? ' &nbsp;|&nbsp; ' . esc($u['phone']) : '' ?></p>
      <div class="profile-chips">
        <span>শিক্ষক</span>
        <?php if ($cls): ?><span>দায়িত্বপ্রাপ্ত শ্রেণি <?= bn($cls) ?> (শাখা <?= esc($sec) ?>)</span><?php endif; ?>
        <?php if ($my_subjects): ?><span>বিষয়: <?= esc(implode(', ', array_slice($my_subjects, 0, 3))) ?><?= count($my_subjects) > 3 ? ' +' . bn(count($my_subjects) - 3) . 'টি' : '' ?></span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="center" style="margin:18px 0 4px;display:flex;gap:8px;flex-wrap:wrap;justify-content:center">
    <?php foreach (['overview' => 'ওভারভিউ', 'attendance' => 'হাজিরা', 'students' => 'শিক্ষার্থী', 'marks' => 'নম্বর', 'notices' => 'নোটিশ', 'messages' => 'বার্তা', 'diary' => 'ডায়েরি', 'ptm' => 'সভা'] as $k => $label): ?>
    <a class="pill" href="<?= $tab_url($k) ?>" style="<?= $tab === $k ? 'background:var(--gold);color:#111;border-color:var(--gold)' : '' ?>"><?= $label ?><?= $k === 'messages' && $unread_msgs > 0 ? ' (' . bn($unread_msgs) . ')' : '' ?></a>
    <?php endforeach; ?>
  </div>

  <?php if ($tab === 'overview'): ?>
  <div class="stat-grid">
    <div class="stat-card"><div class="ic-box"><?= ic('calendar') ?></div><div><b><?= bn(count($today_routines)) ?></b><span>আজকের ক্লাস</span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('users') ?></div><div><b><?= bn(count($my_students)) ?></b><span>আমার শ্রেণির শিক্ষার্থী</span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('check') ?></div><div><b><?= bn($att_sum['days']) ?> দিন</b><span>হাজিরা নেওয়া হয়েছে</span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('mail') ?></div><div><b><?= bn($unread_msgs) ?></b><span>অপঠিত বার্তা</span></div></div>
  </div>
  <div class="two-col">
    <div class="card">
      <div class="card-head"><h3><?= ic('calendar') ?> আজকের ক্লাস (<?= esc($today) ?>)</h3><a href="routine.php">পূর্ণ রুটিন &gt;</a></div>
      <div class="card-pad">
        <?php if ($today_routines): ?>
        <table class="tbl"><tr><th>পিরিয়ড</th><th>বিষয়</th><th>সময়</th></tr>
        <?php foreach ($today_routines as $r): ?><tr><td><?= esc($r['period']) ?></td><td><?= esc($r['subject']) ?></td><td><?= esc($r['time_range']) ?></td></tr><?php endforeach; ?>
        </table>
        <?php else: ?><p class="empty">আজ (<?= esc($today) ?>) আপনার কোনো ক্লাস নেই।</p><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= ic('users') ?> আমার ক্লাসসমূহ</h3></div>
      <div class="card-pad">
        <?php if ($my_classes): ?>
        <table class="tbl"><tr><th>শ্রেণি</th><th>বিষয়</th><th>শিক্ষার্থী</th></tr>
        <?php foreach ($my_classes as $c): ?><tr><td>শ্রেণি <?= bn($c['class']) ?> (<?= esc($c['section']) ?>)</td><td><?= esc(implode(', ', array_keys($c['subjects']))) ?></td><td><?= bn($c['students']) ?> জন</td></tr><?php endforeach; ?>
        </table>
        <?php else: ?><p class="empty">আপনার কোনো ক্লাস নির্ধারণ করা হয়নি।</p><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="two-col dash-sec">
    <div class="card">
      <div class="card-head"><h3><?= ic('bell') ?> সর্বশেষ নোটিশ</h3><a href="<?= $tab_url('notices') ?>">নোটিশ লিখুন &gt;</a></div>
      <ul class="notice-list">
        <?php if ($notices): foreach ($notices as $n): ?>
        <li><span class="notice-date"><?= bn_short_date($n['publish_date']) ?></span><h4><a href="notice-detail.php?id=<?= (int)$n['id'] ?>"><?= esc($n['title']) ?></a></h4></li>
        <?php endforeach; else: ?><li><p class="empty">কোনো নোটিশ পাওয়া যায়নি।</p></li><?php endif; ?>
      </ul>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= ic('calendar') ?> আসন্ন অনুষ্ঠান</h3><a href="events.php">সব অনুষ্ঠান &gt;</a></div>
      <div class="card-pad">
        <?php if ($events): foreach ($events as $e): $d = strtotime($e['event_date']); ?>
        <div class="evt-item"><div class="evt-date"><b><?= bn(date('j', $d)) ?></b><span><?= ['','জানু','ফেব','মার্চ','এপ্রি','মে','জুন','জুল','আগ','সেপ্টে','অক্টো','নভে','ডিসে'][(int)date('n', $d)] ?></span></div>
        <div><b><?= esc($e['title']) ?></b><p class="note"><?= esc($e['location'] ?? '') ?> — <?= bn_date($e['event_date']) ?></p></div></div>
        <?php endforeach; else: ?><p class="empty">কোনো আসন্ন অনুষ্ঠান পাওয়া যায়নি।</p><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="dash-sec">
    <h3 style="margin-bottom:12px">দ্রুত লিংক</h3>
    <div class="ql-grid">
      <a href="routine.php"><?= ic('calendar') ?> ক্লাস রুটিন</a>
      <a href="syllabus.php"><?= ic('book') ?> পাঠ্যসূচি</a>
      <a href="notice.php"><?= ic('bell') ?> নোটিশ বোর্ড</a>
      <a href="exam-results.php"><?= ic('trophy') ?> পরীক্ষার ফলাফল</a>
      <a href="teachers.php"><?= ic('users') ?> শিক্ষকবৃন্দ</a>
      <a href="institution-info.php"><?= ic('info') ?> প্রতিষ্ঠানের তথ্য</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'attendance'): ?>
  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('check') ?> হাজিরা নিন</h3><span class="pill-info">রেকর্ড করা দিন: <?= bn($att_sum['days']) ?>টি</span></div>
    <div class="card-pad">
      <form method="get" action="teacher-dashboard.php">
        <input type="hidden" name="tab" value="attendance">
        <div class="form-row">
          <div class="field"><label>তারিখ</label><input type="date" name="att_date" value="<?= esc($att_date) ?>"></div>
          <div class="field"><label>শ্রেণি</label><select name="att_class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= (string)$att_class === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>শাখা</label><select name="att_section"><?php foreach (['ক','খ','গ'] as $s): ?><option value="<?= $s ?>" <?= $att_section === $s ? 'selected' : '' ?>>শাখা <?= $s ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>বিষয়</label><select name="att_subject"><?php foreach ($att_subjects as $s): ?><option value="<?= esc($s) ?>" <?= $att_subject === $s ? 'selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?><?php if (!$att_subjects): ?><option value="">— বিষয় নেই —</option><?php endif; ?></select></div>
        </div>
        <button class="btn" type="submit"><?= ic('search', 'ic-xs') ?> তালিকা দেখুন</button>
      </form>
      <?php if ($att_students && $att_subject !== ''): ?>
      <form method="post" style="margin-top:18px">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="attendance">
        <input type="hidden" name="att_date" value="<?= esc($att_date) ?>">
        <input type="hidden" name="att_class" value="<?= esc($att_class) ?>">
        <input type="hidden" name="att_section" value="<?= esc($att_section) ?>">
        <input type="hidden" name="att_subject" value="<?= esc($att_subject) ?>">
        <p style="font-weight:600;margin-bottom:10px"><?= bn_date($att_date) ?> — শ্রেণি <?= bn($att_class) ?> (<?= esc($att_section) ?>), বিষয়: <?= esc($att_subject) ?> <?= $saved_att ? '<span class="pill-ok">সংরক্ষিত আছে</span>' : '' ?></p>
        <table class="tbl"><tr><th>রোল</th><th>নাম</th><th>হাজিরা</th></tr>
        <?php foreach ($att_students as $s): $cur = $saved_att[(int)$s['id']] ?? 'present'; ?>
        <tr><td><?= bn($s['roll']) ?></td><td><?= esc($s['name']) ?></td><td>
          <label class="att-radio"><input type="radio" name="att[<?= (int)$s['id'] ?>]" value="present" <?= $cur === 'present' ? 'checked' : '' ?>> উপস্থিত</label>
          <label class="att-radio abs"><input type="radio" name="att[<?= (int)$s['id'] ?>]" value="absent" <?= $cur === 'absent' ? 'checked' : '' ?>> অনুপস্থিত</label>
        </td></tr>
        <?php endforeach; ?></table>
        <button class="btn btn-gold" type="submit" style="margin-top:14px"><?= ic('check', 'ic-xs') ?> হাজিরা সংরক্ষণ করুন</button>
      </form>
      <?php elseif ($att_subject === ''): ?><p class="empty" style="margin-top:14px">এই শ্রেণি-শাখার কোনো রুটিন/বিষয় পাওয়া যায়নি — অ্যাডমিন থেকে রুটিন যোগ করুন।</p>
      <?php else: ?><p class="empty" style="margin-top:14px">এই শ্রেণি-শাখায় কোনো শিক্ষার্থী পাওয়া যায়নি।</p><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'students'): ?>
  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('users') ?> শিক্ষার্থী তালিকা</h3><span><?= bn(count($my_students)) ?> জন (আমার শ্রেণি)</span></div>
    <div class="card-pad">
      <form method="get" action="teacher-dashboard.php" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <input type="hidden" name="tab" value="students">
        <input class="search-box" type="search" name="q" placeholder="নাম বা রোল দিয়ে খুঁজুন…" value="<?= esc($_GET['q'] ?? '') ?>">
        <label style="display:flex;align-items:center;gap:6px;font-weight:600"><input type="checkbox" name="all" value="1" <?= isset($_GET['all']) ? 'checked' : '' ?>> সব শ্রেণির শিক্ষার্থী</label>
        <button class="btn" type="submit"><?= ic('search', 'ic-xs') ?> খুঁজুন</button>
      </form>
      <?php
      $q = trim($_GET['q'] ?? '');
      $list = isset($_GET['all']) ? $all_students : $my_students;
      if ($q !== '') $list = array_values(array_filter($list, fn($s) => mb_stripos($s['name'], $q) !== false || mb_stripos((string)$s['roll'], $q) !== false));
      ?>
      <?php if ($list): ?>
      <table class="tbl"><tr><th>নাম</th><th>শ্রেণি</th><th>রোল</th><th>অভিভাবক</th><th>ফোন</th><th>হাজিরা</th></tr>
      <?php foreach ($list as $s): $sa = attendance_for_student($s['id']); ?>
      <tr><td><?= esc($s['name']) ?></td><td><?= bn($s['class']) ?> (<?= esc($s['section']) ?>)</td><td><?= bn($s['roll']) ?></td><td><?= esc($s['guardian_name'] ?? '—') ?></td><td><?= esc($s['guardian_phone'] ?? '—') ?></td><td><?= $sa['total'] > 0 ? bn($sa['present']) . '/' . bn($sa['total']) : '—' ?></td></tr>
      <?php endforeach; ?></table>
      <?php else: ?><p class="empty">কোনো শিক্ষার্থী পাওয়া যায়নি।</p><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'marks'): ?>
  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('trophy') ?> পরীক্ষার নম্বর</h3><span>আমার শ্রেণি: <?= bn(count($my_results)) ?>টি ফলাফল</span></div>
    <div class="card-pad">
      <?php if ($my_results): ?>
      <table class="tbl"><tr><th>শিক্ষার্থী</th><th>পরীক্ষা</th><th>বছর</th><th>মোট</th><th>জিপিএ</th><th>গ্রেড</th></tr>
      <?php foreach ($my_results as $r): ?>
      <tr><td><?= esc(student_name($r['student_id'])) ?> (রোল <?= bn($r['roll']) ?>)</td><td><?= esc($r['exam']) ?></td><td><?= bn($r['year']) ?></td><td><?= bn($r['total']) ?></td><td><?= bn($r['gpa']) ?></td><td><?= esc($r['grade']) ?></td></tr>
      <?php endforeach; ?></table>
      <?php else: ?><p class="empty">আপনার শ্রেণির কোনো ফলাফল পাওয়া যায়নি।</p><?php endif; ?>
      <h4 style="margin:20px 0 10px">নতুন নম্বর যোগ করুন</h4>
      <?php if ($my_students): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="marks">
        <div class="form-row">
          <div class="field"><label>শিক্ষার্থী</label><select name="student_id"><?php foreach ($my_students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= esc($s['name']) ?> (রোল <?= bn($s['roll']) ?>)</option><?php endforeach; ?></select></div>
          <div class="field"><label>পরীক্ষা</label><select name="exam"><option>বার্ষিক পরীক্ষা</option><option>১ম সাময়িক পরীক্ষা</option><option>২য় সাময়িক পরীক্ষা</option></select></div>
          <div class="field"><label>বছর</label><input type="text" name="year" value="<?= bn(date('Y')) ?>"></div>
          <div class="field"><label>জিপিএ</label><input type="text" name="gpa" placeholder="৫.০০"></div>
        </div>
        <div class="field" style="margin-bottom:12px"><label>বিষয়ভিত্তিক নম্বর (প্রতি লাইনে একটি — যেমন: বাংলা: ৮৫)</label><textarea name="subjects" rows="5" style="width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:8px;font-family:inherit" placeholder="বাংলা: ৮৫&#10;ইংরেজি: ৮০&#10;গণিত: ৯২"></textarea></div>
        <div class="form-row" style="grid-template-columns:repeat(2,1fr)">
          <div class="field"><label>মোট নম্বর (খালি রাখলে হিসাব হবে)</label><input type="number" name="total" min="0"></div>
          <div class="field"><label>গ্রেড</label><input type="text" name="grade" placeholder="A+"></div>
        </div>
        <button class="btn btn-gold" type="submit"><?= ic('check', 'ic-xs') ?> নম্বর সংরক্ষণ করুন</button>
      </form>
      <?php else: ?><p class="empty">আপনার শ্রেণিতে কোনো শিক্ষার্থী নেই — তাই নম্বর যোগ করা যাচ্ছে না।</p><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'notices'): ?>
  <div class="two-col dash-sec">
    <div class="card">
      <div class="card-head"><h3><?= ic('bell') ?> সর্বশেষ নোটিশ</h3></div>
      <ul class="notice-list">
        <?php if ($notices): foreach ($notices as $n): ?>
        <li><span class="notice-date"><?= bn_short_date($n['publish_date']) ?></span><h4><a href="notice-detail.php?id=<?= (int)$n['id'] ?>"><?= esc($n['title']) ?></a></h4></li>
        <?php endforeach; else: ?><li><p class="empty">কোনো নোটিশ পাওয়া যায়নি।</p></li><?php endif; ?>
      </ul>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= ic('edit') ?> নতুন নোটিশ লিখুন</h3></div>
      <div class="card-pad">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="notice">
          <div class="field" style="margin-bottom:12px"><label>শিরোনাম</label><input type="text" name="title" required style="width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:8px;font-family:inherit"></div>
          <div class="form-row" style="grid-template-columns:repeat(2,1fr)">
            <div class="field"><label>ধরন</label><select name="category"><option>সাধারণ</option><option>পরীক্ষা</option><option>ভর্তি</option><option>ছুটি</option><option>জরুরি</option></select></div>
            <div class="field"><label>প্রকাশের তারিখ</label><input type="date" name="publish_date" value="<?= date('Y-m-d') ?>"></div>
          </div>
          <div class="field" style="margin-bottom:12px"><label>সংক্ষিপ্ত বিবরণ</label><textarea name="excerpt" rows="2" style="width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:8px;font-family:inherit"></textarea></div>
          <div class="field" style="margin-bottom:12px"><label>বিস্তারিত</label><textarea name="body" rows="4" style="width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:8px;font-family:inherit"></textarea></div>
          <button class="btn btn-gold" type="submit"><?= ic('bell', 'ic-xs') ?> নোটিশ প্রকাশ করুন</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'diary'): ?>
  <?php $my_diary = array_slice(diary_list($cls, $sec), 0, 5); ?>
  <div class="two-col">
    <div class="card"><div class="card-head"><h3><?= ic('book') ?> ডায়েরি লিখুন</h3></div><div class="card-pad">
      <form method="post">
        <input type="hidden" name="action" value="diary">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <div class="form-grid">
          <div class="field"><label>শ্রেণি</label><select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= (string)$cls === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>শাখা</label><select name="section"><option <?= $sec === 'ক' ? 'selected' : '' ?>>ক</option><option <?= $sec === 'খ' ? 'selected' : '' ?>>খ</option></select></div>
          <div class="field"><label>তারিখ</label><input type="date" name="entry_date" value="<?= date('Y-m-d') ?>"></div>
          <div class="field full"><label>বাড়ির কাজ</label><textarea name="homework" rows="3"></textarea></div>
          <div class="field full"><label>ক্লাসের কাজ</label><textarea name="classwork" rows="3"></textarea></div>
          <div class="field full"><label>মন্তব্য</label><textarea name="remarks" rows="2"></textarea></div>
        </div>
        <button class="btn btn-gold" type="submit">ডায়েরি সংরক্ষণ করুন</button>
      </form>
    </div></div>
    <div class="card"><div class="card-head"><h3><?= ic('book') ?> আপনার শ্রেণির সর্বশেষ ডায়েরি</h3><a href="diary.php">সব দেখুন &gt;</a></div><div class="card-pad">
      <?php if ($my_diary): foreach ($my_diary as $d): ?>
      <p><b><?= bn_date($d['entry_date']) ?></b> — <?= esc(mb_substr($d['homework'] ?: $d['classwork'] ?: '', 0, 90)) ?></p>
      <?php endforeach; else: ?><p class="empty">এখনো কোনো ডায়েরি লেখা হয়নি।</p><?php endif; ?>
    </div></div>
  </div>
  <?php endif; ?>

  <?php if ($tab === 'ptm'): ?>
  <?php $ptm_events_all = ptm_events(); ?>
  <div class="card dash-sec"><div class="card-head"><h3><?= ic('calendar') ?> নতুন সভা তৈরি করুন</h3></div><div class="card-pad">
    <form method="post">
      <input type="hidden" name="action" value="ptm_event">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <div class="form-grid">
        <div class="field"><label>সভার শিরোনাম</label><input type="text" name="title" placeholder="যেমন: ৬ষ্ঠ শ্রেণির অভিভাবক সভা" required></div>
        <div class="field"><label>তারিখ</label><input type="date" name="event_date" value="<?= date('Y-m-d') ?>" required></div>
        <div class="field full"><label>বিবরণ (ঐচ্ছিক)</label><textarea name="description" rows="2"></textarea></div>
        <div class="field full"><label>সময়সূচি (প্রতি লাইনে একটি সময়)</label><textarea name="slots" rows="3" placeholder="সকাল ১০:০০&#10;সকাল ১০:৩০"></textarea></div>
      </div>
      <button class="btn btn-gold" type="submit">সভা তৈরি করুন</button>
    </form>
  </div></div>
  <?php foreach ($ptm_events_all as $ev): $bks = ptm_bookings((int)$ev['id']); ?>
  <div class="card dash-sec"><div class="card-head"><h3><?= esc($ev['title']) ?></h3><span><?= bn_date($ev['event_date']) ?></span></div><div class="card-pad">
    <?php if ($bks): ?>
    <table class="tbl"><tr><th>সময়</th><th>শিক্ষার্থী</th><th>শ্রেণি/রোল</th><th>অভিভাবক</th><th>ফোন</th></tr>
    <?php foreach ($bks as $b): $sl = ptm_slot((int)$b['slot_id']); ?>
    <tr><td><?= esc($sl['slot_time'] ?? '') ?></td><td><?= esc($b['student_name']) ?></td><td><?= bn($b['class']) ?> / <?= bn($b['roll']) ?></td><td><?= esc($b['guardian_name']) ?></td><td><?= esc($b['guardian_phone']) ?></td></tr>
    <?php endforeach; ?></table>
    <?php else: ?><p class="empty">এই সভায় এখনো কোনো বুকিং হয়নি।</p><?php endif; ?>
  </div></div>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($tab === 'messages'): ?>
  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('mail') ?> শিক্ষার্থী/অভিভাবকদের বার্তা</h3><span><?= bn($unread_msgs) ?>টি অপঠিত</span></div>
    <div class="card-pad">
      <?php if ($messages_all): ?>
      <table class="tbl"><tr><th>নাম</th><th>বিষয়</th><th>বার্তা</th><th>অবস্থা</th></tr>
      <?php foreach (array_slice($messages_all, 0, 10) as $m): ?>
      <tr><td><?= esc($m['name']) ?><br><span style="color:var(--muted);font-size:13px"><?= esc($m['phone'] ?? '') ?></span></td><td><?= esc($m['subject'] ?? '—') ?></td><td><?= esc(mb_substr($m['message'] ?? '', 0, 120)) ?></td><td><?= empty($m['is_read']) ? '<span class="pill-due">অপঠিত</span>' : '<span class="pill-ok">পঠিত</span>' ?></td></tr>
      <?php endforeach; ?></table>
      <p class="note" style="margin-top:12px">বার্তার উত্তর অ্যাডমিন প্যানেল থেকে দেওয়া হয় — প্রয়োজনে অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
      <?php else: ?><p class="empty">কোনো বার্তা পাওয়া যায়নি।</p><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
