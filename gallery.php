<?php
$page_title = 'ফটো গ্যালারি';
$page_desc = 'কটিয়াদি সরকারি স্কুলের ফটো গ্যালারি।';
$page_canonical_path = '/gallery.php';
require_once __DIR__ . '/includes/header.php';
$albums = get_albums();
page_head('ফটো গ্যালারি', 'বিদ্যালয়ের বিভিন্ন অনুষ্ঠান ও কার্যক্রমের ছবি');
?>
<section class="section"><div class="container">
  <div class="gal-grid">
    <?php foreach ($albums as $a): ?>
    <a class="gal-item" href="album.php?id=<?= (int)$a['id'] ?>">
      <img src="<?= esc(img_url($a['cover'])) ?>" alt="<?= esc($a['title']) ?>" loading="lazy">
      <span class="gal-cap"><?= esc($a['title']) ?> (<?= bn(count(get_photos($a['id']))) ?>টি ছবি)</span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$albums): ?><p class="empty">এখনো কোনো অ্যালবাম যুক্ত করা হয়নি।</p><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
