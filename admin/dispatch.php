<?php
$admin_title = 'ডিসপ্যাচ রেজিস্টার';
require_once __DIR__ . '/admin-head.php';
$msg = ''; $msg_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'add') {
    $ok = dispatch_save($_POST);
    $msg = $ok ? 'ডিসপ্যাচ নথিভুক্ত হয়েছে।' : 'সংরক্ষণ করা যায়নি — সব তথ্য দিন।';
    if (!$ok) $msg_type = 'error';
}
if (($_GET['del'] ?? '') !== '') { dispatch_delete((int)$_GET['del']); flash('success', 'মুছে ফেলা হয়েছে।'); redirect('dispatch.php'); }
$q = trim($_GET['q'] ?? '');
$rows = dispatch_list($q !== '' ? $q : null);
$next = dispatch_next_no();
?>
<?php if ($msg): ?><div class="imgbb-note" style="color:<?= $msg_type === 'error' ? '#991B1B' : '#065F46' ?>"><?= esc($msg) ?></div><?php endif; ?>
<div class="panel">
  <h3>নতুন চিঠি নথিভুক্ত করুন (পরবর্তী নম্বর: <?= esc($next) ?>)</h3>
  <form method="post">
    <input type="hidden" name="form" value="add">
    <div class="form-grid">
      <div class="field"><label>তারিখ</label><input type="date" name="disp_date" value="<?= date('Y-m-d') ?>" required></div>
      <div class="field"><label>ধরন</label><select name="type"><option value="out">প্রেরিত (বহির্গমন)</option><option value="in">প্রাপ্ত (অন্তর্গমন)</option></select></div>
      <div class="field full"><label>বিষয়</label><input type="text" name="subject" placeholder="চিঠির বিষয়" required></div>
      <div class="field"><label>প্রেরক</label><input type="text" name="from_name" placeholder="যেমন: প্রধান শিক্ষক" required></div>
      <div class="field"><label>প্রাপক</label><input type="text" name="to_name" placeholder="যেমন: জেলা শিক্ষা অফিস" required></div>
      <div class="field full"><label>ফাইলের লিংক (ঐচ্ছিক)</label><input type="text" name="file_link" placeholder="https://..."></div>
    </div>
    <button class="btn gold" type="submit">নথিভুক্ত করুন</button>
  </form>
</div>
<div class="panel">
  <h3>রেজিস্টার (<?= bn(count($rows)) ?>টি)</h3>
  <form method="get" style="margin-bottom:12px">
    <input type="text" name="q" placeholder="নম্বর বা বিষয় দিয়ে খুঁজুন" value="<?= esc($q) ?>" style="padding:9px 12px;border:1.5px solid #ddd;border-radius:8px;width:min(320px,100%)">
    <button class="btn small" type="submit">খুঁজুন</button>
  </form>
  <?php if ($rows): ?>
  <table>
    <tr><th>নম্বর</th><th>তারিখ</th><th>বিষয়</th><th>প্রেরক → প্রাপক</th><th>ধরন</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= esc($r['dispatch_no']) ?></b></td>
      <td><?= bn_date($r['disp_date']) ?></td>
      <td><?= esc($r['subject']) ?></td>
      <td><?= esc($r['from_name']) ?> → <?= esc($r['to_name']) ?></td>
      <td><?= ($r['type'] ?? '') === 'in' ? 'প্রাপ্ত' : 'প্রেরিত' ?></td>
      <td><?php if (!empty($r['file_link'])): ?><a class="btn small" href="<?= esc($r['file_link']) ?>" target="_blank" rel="noopener">ফাইল</a> <?php endif; ?><a class="btn small" href="dispatch.php?del=<?= (int)$r['id'] ?>" onclick="return confirm('মুছবেন?')">মুছুন</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">কোনো চিঠি নথিভুক্ত হয়নি।</p><?php endif; ?>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
