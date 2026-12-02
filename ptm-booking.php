<?php
$page_title = 'অভিভাবক-শিক্ষক সাক্ষাৎ';
$page_desc = 'অভিভাবক সভার সময় বুক করুন।';
$page_canonical_path = '/ptm-booking.php';
require_once __DIR__ . '/includes/header.php';
$msg = ''; $msg_type = 'success';
$book_event = (int)($_GET['event'] ?? 0);
$book_slot = (int)($_GET['slot'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'book') {
    if (!csrf_check()) { $msg = 'সেশন মেয়াদ শেষ হয়েছে — আবার চেষ্টা করুন।'; $msg_type = 'error'; }
    else {
        $res = ptm_book((int)($_POST['slot_id'] ?? 0), $_POST);
        $msg = $res['msg']; $msg_type = $res['ok'] ? 'success' : 'error';
        if ($res['ok']) { $book_slot = 0; }
    }
}
$events = array_values(array_filter(ptm_events(), fn($e) => ($e['status'] ?? '') === 'open' && ($e['event_date'] ?? '') >= date('Y-m-d')));
page_head('অভিভাবক-শিক্ষক সাক্ষাৎ', 'সন্তানের অগ্রগতি নিয়ে শিক্ষকের সাথে সাক্ষাতের সময় বুক করুন');
?>
<section class="section"><div class="container">
  <?php if ($msg): ?><div class="alert <?= esc($msg_type) ?>"><?= esc($msg) ?></div><?php endif; ?>
  <?php if ($book_slot):
    $slot = ptm_slot($book_slot); $ev = $slot ? ptm_event($slot['event_id']) : null;
  ?>
    <?php if ($slot && $ev && !ptm_slot_booked($book_slot)): ?>
    <form class="form-card" method="post" style="max-width:640px;margin-bottom:24px">
      <input type="hidden" name="form" value="book">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="slot_id" value="<?= (int)$book_slot ?>">
      <h3 style="margin-bottom:6px"><?= esc($ev['title']) ?></h3>
      <p class="note" style="margin-bottom:14px"><?= bn_date($ev['event_date']) ?> — সময়: <?= esc($slot['slot_time']) ?></p>
      <div class="form-grid">
        <div class="field"><label>শিক্ষার্থীর নাম</label><input type="text" name="student_name" required></div>
        <div class="field"><label>শ্রেণি</label><select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>">শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>শাখা</label><select name="section"><option>ক</option><option>খ</option></select></div>
        <div class="field"><label>রোল</label><input type="text" name="roll" required></div>
        <div class="field"><label>অভিভাবকের নাম</label><input type="text" name="guardian_name" required></div>
        <div class="field"><label>অভিভাবকের ফোন</label><input type="text" name="guardian_phone" placeholder="01XXXXXXXXX" required></div>
      </div>
      <div style="margin-top:16px"><button class="btn btn-block" type="submit">বুকিং নিশ্চিত করুন</button></div>
    </form>
    <?php endif; ?>
  <?php endif; ?>
  <?php if (!$events): ?>
    <div class="card"><div class="card-pad"><p class="empty">এই মুহূর্তে কোনো অভিভাবক সভার বুকিং খোলা নেই। নতুন সভার তারিখ জানতে নোটিশ বোর্ড দেখুন।</p></div></div>
  <?php endif; ?>
  <?php foreach ($events as $ev): $slots = ptm_slots((int)$ev['id']); ?>
  <div class="card dash-sec"><div class="card-head"><h3><?= ic('calendar') ?> <?= esc($ev['title']) ?></h3><span><?= bn_date($ev['event_date']) ?></span></div><div class="card-pad">
    <?php if (!empty($ev['description'])): ?><p class="note" style="margin-bottom:12px"><?= esc($ev['description']) ?></p><?php endif; ?>
    <?php if (!$slots): ?><p class="empty">এই সভার জন্য এখনো কোনো সময় নির্ধারণ করা হয়নি।</p>
    <?php else: ?>
    <div class="slot-grid">
      <?php foreach ($slots as $s): $bk = ptm_slot_booked((int)$s['id']); ?>
      <div class="slot <?= $bk ? 'taken' : 'free' ?>">
        <b><?= esc($s['slot_time']) ?></b>
        <?php if ($bk): ?><span class="pill-due">বুক হয়েছে</span>
        <?php else: ?><a class="btn small btn-gold" href="ptm-booking.php?event=<?= (int)$ev['id'] ?>&slot=<?= (int)$s['id'] ?>">বুক করুন</a><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div></div>
  <?php endforeach; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
