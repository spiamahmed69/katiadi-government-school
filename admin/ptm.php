<?php
$admin_title = 'অভিভাবক-শিক্ষক সভা';
require_once __DIR__ . '/admin-head.php';
$msg = ''; $msg_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'event') {
    if (trim($_POST['title'] ?? '') === '' || trim($_POST['event_date'] ?? '') === '') {
        $msg = 'সভা তৈরি করা যায়নি — শিরোনাম ও তারিখ দিন।'; $msg_type = 'error';
    } else {
        $id = ptm_save_event($_POST);
        if ($id) {
            $slots = preg_split('/\r?\n/', trim($_POST['slots'] ?? ''));
            foreach ($slots as $s) { $s = trim($s); if ($s !== '') ptm_save_slot($id, $s); }
            $msg = 'সভা তৈরি করা হয়েছে।';
        } else { $msg = 'সভা সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।'; $msg_type = 'error'; }
    }
}
if (($_GET['del_event'] ?? '') !== '') { ptm_delete_event((int)$_GET['del_event']); flash('success', 'সভা মুছে ফেলা হয়েছে।'); redirect('ptm.php'); }
$events = ptm_events();
?>
<?php if ($msg): ?><div class="imgbb-note" style="color:<?= $msg_type === 'error' ? '#991B1B' : '#065F46' ?>"><?= esc($msg) ?></div><?php endif; ?>
<div class="panel">
  <h3>নতুন সভা তৈরি করুন</h3>
  <form method="post">
    <input type="hidden" name="form" value="event">
    <div class="form-grid">
      <div class="field"><label>সভার শিরোনাম</label><input type="text" name="title" placeholder="যেমন: ৬ষ্ঠ শ্রেণির অভিভাবক সভা" required></div>
      <div class="field"><label>তারিখ</label><input type="date" name="event_date" value="<?= date('Y-m-d') ?>" required></div>
      <div class="field full"><label>বিবরণ (ঐচ্ছিক)</label><textarea name="description" rows="2"></textarea></div>
      <div class="field full"><label>সময়সূচি (প্রতি লাইনে একটি সময়, যেমন: সকাল ১০:০০)</label><textarea name="slots" rows="4" placeholder="সকাল ১০:০০&#10;সকাল ১০:৩০&#10;সকাল ১১:০০"></textarea></div>
    </div>
    <button class="btn gold" type="submit">সভা তৈরি করুন</button>
  </form>
</div>
<?php foreach ($events as $ev): $slots = ptm_slots((int)$ev['id']); $bks = ptm_bookings((int)$ev['id']); ?>
<div class="panel">
  <h3><?= esc($ev['title']) ?> — <?= bn_date($ev['event_date']) ?> <a class="btn small" style="float:right" href="ptm.php?del_event=<?= (int)$ev['id'] ?>" onclick="return confirm('সভাটি মুছবেন?')">মুছুন</a></h3>
  <?php if (!empty($ev['description'])): ?><p class="imgbb-note"><?= esc($ev['description']) ?></p><?php endif; ?>
  <p>সময়সূচি: <?php foreach ($slots as $s): ?><span class="badge <?= ptm_slot_booked((int)$s['id']) ? 'unread' : 'read' ?>"><?= esc($s['slot_time']) ?><?= ptm_slot_booked((int)$s['id']) ? ' (বুক)' : '' ?></span> <?php endforeach; ?></p>
  <?php if ($bks): ?>
  <table>
    <tr><th>সময়</th><th>শিক্ষার্থী</th><th>শ্রেণি/রোল</th><th>অভিভাবক</th><th>ফোন</th></tr>
    <?php foreach ($bks as $b): $sl = ptm_slot((int)$b['slot_id']); ?>
    <tr><td><?= esc($sl['slot_time'] ?? '') ?></td><td><?= esc($b['student_name']) ?></td><td><?= bn($b['class']) ?> / <?= bn($b['roll']) ?></td><td><?= esc($b['guardian_name']) ?></td><td><?= esc($b['guardian_phone']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">এখনো কোনো বুকিং হয়নি।</p><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$events): ?><div class="panel"><p class="empty">এখনো কোনো সভা তৈরি করা হয়নি।</p></div><?php endif; ?>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
