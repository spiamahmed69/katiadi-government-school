<?php
$page_title = 'পাঠ্যসূচি';
$page_desc = 'কটিয়াদি সরকারি স্কুলের শ্রেণিভিত্তিক পাঠ্যসূচি।';
$page_canonical_path = '/syllabus.php';
require_once __DIR__ . '/includes/header.php';
$class = $_GET['class'] ?? '';
$list = get_syllabus($class ?: null);
page_head('পাঠ্যসূচি', 'শ্রেণিভিত্তিক পাঠ্যসূচি দেখুন');
?>
<section class="section"><div class="container">
  <div class="filter-pills">
    <a href="syllabus.php" class="<?= $class === '' ? 'active' : '' ?>">সব শ্রেণি</a>
    <?php foreach (['6','7','8','9','10'] as $c): ?><a href="syllabus.php?class=<?= $c ?>" class="<?= $class === $c ? 'active' : '' ?>">শ্রেণি <?= bn($c) ?></a><?php endforeach; ?>
  </div>
  <?php if ($list): ?>
  <table class="tbl">
    <tr><th>শ্রেণি</th><th>বিষয়</th><th>শিরোনাম</th><th>বিবরণ</th></tr>
    <?php foreach ($list as $s): ?>
    <tr><td><?= bn($s['class']) ?></td><td><?= esc($s['subject']) ?></td><td><?= esc($s['title']) ?></td><td><?= esc($s['description']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?>
  <p class="empty">এই শ্রেণির জন্য কোনো পাঠ্যসূচি পাওয়া যায়নি।</p>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
