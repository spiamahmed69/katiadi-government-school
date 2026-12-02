<?php
$admin_title = 'ড্যাশবোর্ড';
require_once __DIR__ . '/admin-head.php';
require_once __DIR__ . '/../includes/imgbb.php';
$st = admin_stats();
$counts = [
    'নোটিশ' => $st['notices'],
    'শিক্ষক ও কর্মচারী' => $st['teachers'],
    'শিক্ষার্থী' => $st['students'],
    'অনুষ্ঠান' => $st['events'],
    'ভর্তির আবেদন' => $st['admissions'],
    'অপেক্ষমাণ আবেদন' => $st['admissions_pending'],
    'যোগাযোগ বার্তা' => $st['contacts'],
    'অপঠিত বার্তা' => $st['contacts_unread'],
    'আজকের ভিজিটর' => $st['visitors_today'],
    'মোট ভিজিটর' => $st['visitors_total'],
    'অপেক্ষমাণ সংশোধন আবেদন' => corrections_pending_count(),
    'কম মজুদের পণ্য' => inventory_low_count(),
    'সভার বুকিং' => ptm_bookings_count(),
];
$recent_adm = array_slice(admin_admissions(), 0, 5);
$recent_con = array_slice(admin_contacts(), 0, 5);
?>
<?php if (!imgbb_configured()): ?><div class="imgbb-note"><?= esc(imgbb_status_text()) ?></div><?php endif; ?>
<div class="cards">
  <?php foreach ($counts as $k => $v): ?>
  <div class="stat"><b><?= bn($v) ?></b><span><?= esc($k) ?></span></div>
  <?php endforeach; ?>
</div>
<div class="panel">
  <h3>দ্রুত কাজ</h3>
  <p>
    <a class="btn small" href="texts.php">সাইটের লেখা বদলান</a>
    <a class="btn small" href="crud.php?table=notices&action=add">নতুন নোটিশ</a>
    <a class="btn small" href="crud.php?table=teachers&action=add">নতুন শিক্ষক</a>
    <a class="btn small" href="crud.php?table=events&action=add">নতুন অনুষ্ঠান</a>
    <a class="btn small" href="seating.php">আসন বিন্যাস</a>
    <a class="btn small" href="corrections.php">সংশোধন আবেদন</a>
    <a class="btn small" href="ptm.php">অভিভাবক সভা</a>
    <a class="btn small" href="annual-report.php">বার্ষিক প্রতিবেদন</a>
    <a class="btn small gold" href="imgbb-migrate.php">ছবি ImgBB-তে নিন</a>
    <a class="btn small" href="media.php">মিডিয়া লাইব্রেরি</a>
    <a class="btn small" href="../index.php" target="_blank">সাইট দেখুন</a>
  </p>
</div>
<div class="panel">
  <h3>সর্বশেষ ভর্তির আবেদন</h3>
  <?php if ($recent_adm): ?>
  <table><tr><th>নাম</th><th>শ্রেণি</th><th>পিতার নাম</th><th>মোবাইল</th><th>অবস্থা</th><th></th></tr>
  <?php foreach ($recent_adm as $a): ?>
  <tr><td><?= esc(trim(($a['student_first'] ?? '') . ' ' . ($a['student_last'] ?? ''))) ?></td><td><?= bn($a['class'] ?? '') ?></td><td><?= esc($a['father_name'] ?? '') ?></td><td><?= esc($a['mobile'] ?? '') ?></td><td><span class="badge <?= esc($a['status'] ?? 'pending') ?>"><?= esc($a['status'] ?? 'pending') ?></span></td><td><a class="btn small" href="admissions.php?view=<?= (int)$a['id'] ?>">বিস্তারিত</a></td></tr>
  <?php endforeach; ?></table>
  <?php else: ?><p class="empty">এখনো কোনো ভর্তির আবেদন আসেনি।</p><?php endif; ?>
  <p style="margin-top:10px"><a class="btn small" href="admissions.php">সব আবেদন দেখুন</a></p>
</div>
<div class="panel">
  <h3>সর্বশেষ যোগাযোগ বার্তা</h3>
  <?php if ($recent_con): ?>
  <table><tr><th>নাম</th><th>ইমেইল</th><th>বার্তা</th><th>অবস্থা</th><th></th></tr>
  <?php foreach ($recent_con as $c): ?>
  <tr><td><?= esc($c['name']) ?></td><td><?= esc($c['email']) ?></td><td><?= esc(mb_substr($c['message'], 0, 80)) ?></td><td><span class="badge <?= !empty($c['is_read']) ? 'read' : 'unread' ?>"><?= !empty($c['is_read']) ? 'পঠিত' : 'অপঠিত' ?></span></td><td><a class="btn small" href="contacts.php?view=<?= (int)($c['id'] ?? 0) ?>">পড়ুন</a></td></tr>
  <?php endforeach; ?></table>
  <?php else: ?><p class="empty">এখনো কোনো বার্তা আসেনি।</p><?php endif; ?>
  <p style="margin-top:10px"><a class="btn small" href="contacts.php">সব বার্তা দেখুন</a></p>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
