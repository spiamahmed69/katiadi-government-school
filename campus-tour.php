<?php
$page_title = 'ক্যাম্পাস ভ্রমণ';
$page_desc = 'বিদ্যালয় প্রাঙ্গণ ঘুরে দেখুন।';
$page_canonical_path = '/campus-tour.php';
require_once __DIR__ . '/includes/header.php';
$stops = get_tour_stops();
page_head('ক্যাম্পাস ভ্রমণ', 'বিদ্যালয়ের প্রধান স্থানগুলো ধাপে ধাপে ঘুরে দেখুন');
?>
<section class="section"><div class="container">
  <p class="note" style="margin-bottom:18px">ক্যাম্পাসের আসল ছবি শীঘ্রই যুক্ত করা হবে — ছবি ছাড়া স্থানগুলোতে আপাতত বিবরণ দেওয়া আছে।</p>
  <?php if (!$stops): ?>
    <div class="card"><div class="card-pad"><p class="empty">এখনো কোনো ভ্রমণ স্টপ যুক্ত করা হয়নি।</p></div></div>
  <?php else: ?>
  <div class="tour-list">
    <?php foreach ($stops as $i => $s): ?>
    <div class="tour-stop">
      <div class="tour-num"><?= bn($i + 1) ?></div>
      <?php if (!empty($s['image'])): ?>
        <img class="tour-img" src="<?= esc(img_url($s['image'])) ?>" alt="<?= esc($s['title']) ?>">
      <?php else: ?>
        <div class="tour-img tour-ph"><span><?= ic('image') ?></span><b>ছবি শীঘ্রই আসছে</b></div>
      <?php endif; ?>
      <div class="tour-body">
        <h3><?= esc($s['title']) ?></h3>
        <p><?= nl2br(esc($s['description'] ?? '')) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
