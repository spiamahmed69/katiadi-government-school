<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$album = get_album($id);
if (!$album) { http_response_code(404); $page_title = 'অ্যালবাম পাওয়া যায়নি'; require_once __DIR__ . '/includes/header.php'; page_head('অ্যালবাম পাওয়া যায়নি', 'দুঃখিত, এই অ্যালবামটি খুঁজে পাওয়া যায়নি।'); echo '<section class="section"><div class="container" style="text-align:center"><a class="btn" href="gallery.php">গ্যালারিতে ফিরুন</a></div></section>'; require_once __DIR__ . '/includes/footer.php'; exit; }
$page_title = $album['title'];
$page_desc = $album['description'];
$page_canonical_path = '/album.php?id=' . $id;
require_once __DIR__ . '/includes/header.php';
$photos = get_photos($id);
page_head($album['title'], $album['description'], ['<a href="gallery.php">ফটো গ্যালারি</a>']);
?>
<section class="section"><div class="container">
  <div class="gal-grid">
    <?php foreach ($photos as $p): ?>
    <div class="gal-item">
      <img src="<?= esc(img_url($p['image'])) ?>" alt="<?= esc($p['caption']) ?>" loading="lazy">
      <span class="gal-cap"><?= esc($p['caption']) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (!$photos): ?><p class="empty">এই অ্যালবামে এখনো কোনো ছবি নেই।</p><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
