<?php
$page_title = 'নোটিশ বোর্ড';
$page_desc = 'কটিয়াদি সরকারি স্কুলের সব নোটিশ।';
$page_canonical_path = '/notice.php';
require_once __DIR__ . '/includes/header.php';
$page = max(1, (int)($_GET['page'] ?? 1));
list($notices, $total) = get_notices(6, ($page - 1) * 6);
$pages = max(1, (int)ceil($total / 6));
page_head('নোটিশ বোর্ড', 'বিদ্যালয়ের সর্বশেষ নোটিশসমূহ');
?>
<section class="section"><div class="container">
  <div class="notice-grid">
    <?php foreach ($notices as $n): ?>
    <article class="ncard">
      <div class="nimg"><?= ic('file') ?></div>
      <div class="nbody">
        <span class="notice-date"><?= ic('clock', 'ic-xs') ?> <?= bn_date($n['publish_date']) ?> | <?= esc($n['category']) ?></span>
        <h3><?= esc($n['title']) ?></h3>
        <p><?= esc($n['excerpt']) ?></p>
        <a class="pill" href="notice-detail.php?id=<?= (int)$n['id'] ?>">বিস্তারিত পড়ুন &gt;</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if (!$notices): ?><p class="empty">এখনো কোনো নোটিশ প্রকাশিত হয়নি।</p><?php endif; ?>
  <div style="margin-top:24px"><?= pager('notice.php?', $page, $pages) ?></div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
