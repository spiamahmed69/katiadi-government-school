<?php
$page_title = 'শিক্ষার্থী ড্যাশবোর্ড';
require_once __DIR__ . '/includes/header.php';
$u = current_user();
if (!$u || $u['role'] !== 'student') { redirect('login.php?role=student'); }
$my = $u['student_id'] ? get_student($u['student_id']) : null;
$cls = $u['class']; $sec = $u['section'];
// সর্বশেষ ফলাফল (পরীক্ষার তারিখ/বছর অনুযায়ী)
$my_results = [];
if ($u['student_id']) foreach (crud_list('exam_results') as $r) if ((int)$r['student_id'] === (int)$u['student_id']) $my_results[] = $r;
// সর্বশেষ = সবচেয়ে বড় বছর, তারপর বার্ষিক > ২য় সাময়িক > ১ম সাময়িক
$exam_rank = ['বার্ষিক পরীক্ষা' => 3, '২য় সাময়িক পরীক্ষা' => 2, '১ম সাময়িক পরীক্ষা' => 1];
usort($my_results, function ($a, $b) use ($exam_rank) {
    $c = strcmp((string)($b['year'] ?? ''), (string)($a['year'] ?? ''));
    if ($c !== 0) return $c;
    return ($exam_rank[$b['exam']] ?? 0) <=> ($exam_rank[$a['exam']] ?? 0);
});
$latest = $my_results[0] ?? null;
$marks = $latest ? parse_subject_marks($latest['subjects'] ?? '') : [];
$gpa_num = $latest ? (float)en_digits($latest['gpa'] ?? '0') : 0;
$gpa_pct = $gpa_num > 0 ? min(100, round($gpa_num / 5 * 100)) : 0;
// আজকের রুটিন
$today = today_bn_day();
$today_routines = array_values(array_filter(get_routines($cls, $sec), fn($r) => ($r['day'] ?? '') === $today));
// ফি
$my_fees = [];
if ($u['student_id']) foreach (crud_list('fee_records') as $f) if ((int)$f['student_id'] === (int)$u['student_id']) $my_fees[] = $f;
$total_due = 0; $total_paid = 0;
foreach ($my_fees as $f) { $total_due += (int)($f['due'] ?? 0); if (($f['status'] ?? '') === 'paid') $total_paid += (int)($f['amount'] ?? 0); }
// হাজিরা
$att = $u['student_id'] ? attendance_for_student($u['student_id']) : ['present' => 0, 'absent' => 0, 'total' => 0];
$att_pct = $att['total'] > 0 ? round($att['present'] / $att['total'] * 100) : null;
list($notices, $nt) = get_notices(5, 0);
$events = array_values(array_filter(get_events(10), fn($e) => ($e['event_date'] ?? '') >= date('Y-m-d')));
$events = array_slice($events, 0, 4);
page_head('শিক্ষার্থী ড্যাশবোর্ড', 'স্বাগতম, ' . $u['name']);
?>
<section class="section"><div class="container">
  <div class="dash-topbar">
    <p class="hello">আজ <b><?= esc($today) ?></b>, <?= bn(date('j')) ?> <?= ['','জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'][(int)date('n')] ?> <?= bn(date('Y')) ?> — আপনার ড্যাশবোর্ড</p>
    <a class="btn btn-outline" href="logout.php"><?= ic('logout', 'ic-xs') ?> লগআউট</a>
  </div>

  <div class="profile-hero">
    <div class="profile-avatar"><?= esc(initials($u['name'])) ?></div>
    <div>
      <h2><?= esc($u['name']) ?></h2>
      <p><?= $my ? 'রেজিস্ট্রেশন: ' . esc($my['register_no'] ?? '—') . ' &nbsp;|&nbsp; অভিভাবক: ' . esc($my['guardian_name'] ?? '—') : 'শিক্ষার্থী' ?></p>
      <div class="profile-chips">
        <span>শ্রেণি <?= bn($cls ?: '—') ?></span>
        <span>শাখা <?= esc($sec ?: '—') ?></span>
        <span>রোল <?= bn($u['roll'] ?: '—') ?></span>
        <?php if ($latest): ?><span><?= esc($latest['exam']) ?> <?= bn($latest['year']) ?></span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><div class="ic-box"><?= ic('trophy') ?></div><div><b><?= $latest ? bn($latest['gpa']) : '—' ?></b><span>সর্বশেষ জিপিএ<?= $latest ? ' (' . esc($latest['grade']) . ')' : '' ?></span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('check') ?></div><div><b><?= $att_pct !== null ? bn($att_pct) . '%' : '—' ?></b><span>হাজিরা<?= $att['total'] > 0 ? ' (' . bn($att['present']) . '/' . bn($att['total']) . ' দিন)' : ' (এখনো নেওয়া হয়নি)' ?></span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('money') ?></div><div><b><?= $total_due > 0 ? '৳' . bn($total_due) : 'পরিশোধিত' ?></b><span>ফি বকেয়া<?= $my_fees ? ' (' . bn(count($my_fees)) . 'টি রেকর্ড)' : '' ?></span></div></div>
    <div class="stat-card"><div class="ic-box"><?= ic('bell') ?></div><div><b><?= bn($nt) ?></b><span>মোট নোটিশ</span></div></div>
  </div>

  <div class="two-col">
    <div>
      <div class="card">
        <div class="card-head"><h3><?= ic('trophy') ?> সর্বশেষ ফলাফল</h3><a href="exam-results.php">সব ফলাফল &gt;</a></div>
        <div class="card-pad">
          <?php if ($latest): ?>
          <div class="gpa-wrap">
            <svg class="gpa-ring" viewBox="0 0 110 110">
              <circle class="ring-bg" cx="55" cy="55" r="46"></circle>
              <circle class="ring-fg" cx="55" cy="55" r="46" stroke-dasharray="289" stroke-dashoffset="<?= 289 - round(289 * $gpa_pct / 100) ?>"></circle>
              <text x="55" y="62" text-anchor="middle"><?= bn($latest['gpa']) ?></text>
            </svg>
            <div>
              <b style="font-size:18px"><?= esc($latest['exam']) ?> — <?= bn($latest['year']) ?></b>
              <p class="note" style="margin-top:4px">মোট নম্বর: <?= bn($latest['total']) ?> &nbsp;|&nbsp; গ্রেড: <?= esc($latest['grade']) ?> &nbsp;|&nbsp; বিষয়: <?= bn(count($marks)) ?>টি</p>
            </div>
          </div>
          <?php if ($marks): ?>
          <div style="margin-top:14px">
            <?php foreach ($marks as $m): $pct = min(100, round($m['marks'])); ?>
            <div class="marks-row"><div><?= esc($m['subject']) ?><div class="bar"><i style="width:<?= $pct ?>%"></i></div></div><b><?= bn($m['marks']) ?></b></div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <?php else: ?><p class="empty">আপনার কোনো ফলাফল পাওয়া যায়নি।</p><?php endif; ?>
        </div>
      </div>

      <div class="card dash-sec">
        <div class="card-head"><h3><?= ic('money') ?> ফি-এর অবস্থা</h3><a href="fee-payment.php">ফি প্রদান &gt;</a></div>
        <div class="card-pad">
          <?php if ($my_fees): ?>
          <table class="tbl"><tr><th>মাস</th><th>পরিমাণ</th><th>অবস্থা</th></tr>
          <?php foreach ($my_fees as $f): ?>
          <tr><td><?= esc($f['month']) ?></td><td>৳<?= bn($f['amount']) ?><?= (int)($f['due'] ?? 0) > 0 ? ' <span style="color:#991B1B">(বকেয়া ৳' . bn($f['due']) . ')</span>' : '' ?></td><td><?= ($f['status'] ?? '') === 'paid' ? '<span class="pill-ok">পরিশোধিত</span>' : '<span class="pill-due">বকেয়া</span>' ?></td></tr>
          <?php endforeach; ?></table>
          <?php else: ?><p class="empty">আপনার কোনো ফি রেকর্ড পাওয়া যায়নি।</p><?php endif; ?>
        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-head"><h3><?= ic('calendar') ?> আজকের ক্লাস (<?= esc($today) ?>)</h3><a href="routine.php">পূর্ণ রুটিন &gt;</a></div>
        <div class="card-pad">
          <?php if ($today_routines): ?>
          <table class="tbl"><tr><th>পিরিয়ড</th><th>বিষয়</th><th>সময়</th></tr>
          <?php foreach ($today_routines as $r): ?><tr><td><?= esc($r['period']) ?></td><td><?= esc($r['subject']) ?><?= !empty($r['teacher']) ? ' <span style="color:var(--muted)">(' . esc($r['teacher']) . ')</span>' : '' ?></td><td><?= esc($r['time_range']) ?></td></tr><?php endforeach; ?>
          </table>
          <?php else: ?><p class="empty">আজ (<?= esc($today) ?>) আপনার কোনো ক্লাস নেই।</p><?php endif; ?>
        </div>
      </div>

      <div class="card dash-sec">
        <div class="card-head"><h3><?= ic('check') ?> হাজিরার সারাংশ</h3></div>
        <div class="card-pad">
          <?php if ($att['total'] > 0): ?>
          <p style="font-weight:600;margin-bottom:8px">উপস্থিতি <?= bn($att_pct) ?>% — <?= bn($att['present']) ?> দিন উপস্থিত, <?= bn($att['absent']) ?> দিন অনুপস্থিত (মোট <?= bn($att['total']) ?> দিন)</p>
          <div class="att-bar"><i style="width:<?= $att_pct ?>%"></i></div>
          <?php else: ?><p class="empty">এখনো কোনো হাজিরা নেওয়া হয়নি।</p><?php endif; ?>
        </div>
      </div>

      <div class="card dash-sec">
        <div class="card-head"><h3><?= ic('bell') ?> সর্বশেষ নোটিশ</h3><a href="notice.php">সব দেখুন &gt;</a></div>
        <ul class="notice-list">
          <?php if ($notices): foreach ($notices as $n): ?>
          <li><span class="notice-date"><?= bn_short_date($n['publish_date']) ?></span><h4><a href="notice-detail.php?id=<?= (int)$n['id'] ?>"><?= esc($n['title']) ?></a></h4></li>
          <?php endforeach; else: ?><li><p class="empty">কোনো নোটিশ পাওয়া যায়নি।</p></li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('calendar') ?> আসন্ন অনুষ্ঠান</h3><a href="events.php">সব অনুষ্ঠান &gt;</a></div>
    <div class="card-pad">
      <?php if ($events): ?>
      <?php foreach ($events as $e): $d = strtotime($e['event_date']); ?>
      <div class="evt-item">
        <div class="evt-date"><b><?= bn(date('j', $d)) ?></b><span><?= ['','জানু','ফেব','মার্চ','এপ্রি','মে','জুন','জুল','আগ','সেপ্টে','অক্টো','নভে','ডিসে'][(int)date('n', $d)] ?></span></div>
        <div><b><?= esc($e['title']) ?></b><p class="note"><?= esc($e['location'] ?? '') ?> — <?= bn_date($e['event_date']) ?></p></div>
      </div>
      <?php endforeach; ?>
      <?php else: ?><p class="empty">কোনো আসন্ন অনুষ্ঠান পাওয়া যায়নি।</p><?php endif; ?>
    </div>
  </div>

  <?php $today_diary = ($u['class'] ?? '') !== '' ? diary_list($u['class'], $u['section'] ?? '', date('Y-m-d')) : []; ?>
  <div class="card dash-sec">
    <div class="card-head"><h3><?= ic('book') ?> আজকের ডায়েরি</h3><a href="diary.php">সব ডায়েরি &gt;</a></div>
    <div class="card-pad">
      <?php if ($today_diary): foreach ($today_diary as $d): ?>
      <?php if (!empty($d['homework'])): ?><h4>বাড়ির কাজ</h4><p><?= nl2br(esc($d['homework'])) ?></p><?php endif; ?>
      <?php if (!empty($d['classwork'])): ?><h4>ক্লাসের কাজ</h4><p><?= nl2br(esc($d['classwork'])) ?></p><?php endif; ?>
      <?php if (!empty($d['remarks'])): ?><h4>মন্তব্য</h4><p><?= nl2br(esc($d['remarks'])) ?></p><?php endif; ?>
      <?php endforeach; else: ?><p class="empty">আজকের কোনো ডায়েরি লেখা হয়নি।</p><?php endif; ?>
    </div>
  </div>

  <div class="dash-sec">
    <h3 style="margin-bottom:12px">দ্রুত লিংক</h3>
    <div class="ql-grid">
      <a href="exam-results.php"><?= ic('trophy') ?> ফলাফল</a>
      <a href="admit-card.php"><?= ic('award') ?> অ্যাডমিট কার্ড</a>
      <a href="routine.php"><?= ic('calendar') ?> ক্লাস রুটিন</a>
      <a href="syllabus.php"><?= ic('book') ?> পাঠ্যসূচি</a>
      <a href="certificates.php"><?= ic('file') ?> সনদপত্র</a>
      <a href="fee-payment.php"><?= ic('money') ?> ফি প্রদান</a>
      <a href="student-id.php"><?= ic('users') ?> পরিচয়পত্র</a>
      <a href="progress.php"><?= ic('trophy') ?> অগ্রগতি</a>
      <a href="diary.php"><?= ic('book') ?> ডায়েরি</a>
    </div>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
