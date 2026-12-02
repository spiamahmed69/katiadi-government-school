<?php
$page_title = 'ভিডিও গ্যালারি';
$page_desc = 'কটিয়াদি সরকারি স্কুলের ভিডিও গ্যালারি।';
$page_canonical_path = '/videos.php';
require_once __DIR__ . '/includes/header.php';
$videos = crud_list('videos');
page_head('ভিডিও গ্যালারি', 'বিদ্যালয়ের বিভিন্ন অনুষ্ঠানের ভিডিও');
?>
<section class="section"><div class="container">
  <div class="gal-grid">
    <?php foreach ($videos as $v): ?>
    <a class="gal-item" href="#" data-video="<?= esc($v['youtube_id']) ?>" data-title="<?= esc($v['title']) ?>" data-note="এই ভিডিওটি এখনো যুক্ত করা হয়নি — অ্যাডমিন প্যানেলের ভিডিও গ্যালারি থেকে YouTube লিংক যোগ করুন।">
      <img src="<?= esc(img_url($v['thumb'])) ?>" alt="<?= esc($v['title']) ?>" loading="lazy">
      <span class="play"><span><?= ic('play') ?></span></span>
      <span class="gal-cap"><?= esc($v['title']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$videos): ?><p class="empty">এখনো কোনো ভিডিও যুক্ত করা হয়নি।</p><?php endif; ?>
  <p class="note" style="text-align:center">ভিডিও লিংক অ্যাডমিন প্যানেলের ভিডিও গ্যালারি থেকে যোগ করা যায়।</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
