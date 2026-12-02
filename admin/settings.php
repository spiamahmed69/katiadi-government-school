<?php
$admin_title = 'সেটিংস';
require_once __DIR__ . '/admin-head.php';
require_once __DIR__ . '/../includes/imgbb.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['site_url', 'facebook_url', 'youtube_url', 'last_updated'] as $k) {
        set_setting($k, trim($_POST[$k] ?? ''));
    }
    flash('success', 'সেটিংস সংরক্ষণ করা হয়েছে।');
}
?>
<?php show_flash(); ?>
<div class="panel">
  <h3>সাইট সেটিংস</h3>
  <form method="post">
    <label>সাইট URL</label>
    <input type="text" name="site_url" value="<?= esc(get_setting('site_url', SITE_URL)) ?>">
    <label>ফেসবুক পেজ URL</label>
    <input type="text" name="facebook_url" value="<?= esc(get_setting('facebook_url', t('facebook'))) ?>">
    <label>ইউটিউব চ্যানেল URL</label>
    <input type="text" name="youtube_url" value="<?= esc(get_setting('youtube_url', 'https://www.youtube.com/@katiadischool')) ?>">
    <label>সর্বশেষ হালনাগাদ</label>
    <input type="date" name="last_updated" value="<?= esc(get_setting('last_updated', date('Y-m-d'))) ?>">
    <button class="btn gold" type="submit">সেভ করুন</button>
  </form>
</div>
<div class="panel">
  <h3>ছবি (ImgBB)</h3>
  <p class="imgbb-note"><?= esc(imgbb_status_text()) ?></p>
  <p style="color:#5A647A;font-size:14px">ImgBB চাবি শুধু লাইভ সার্ভারের <code>includes/config.php</code>-এ বসানো হয় — অ্যাডমিন প্যানেল, কোড বা রেপোতে কখনো চাবি রাখা হয় না। চাবি বসানো থাকলে নতুন ছবি ImgBB-তে আপলোড হবে; আর পুরোনো ছবিগুলো <a href="imgbb-migrate.php">ImgBB মাইগ্রেশন</a> পাতা থেকে নেওয়া যাবে।</p>
</div>
<div class="panel">
  <h3>সতর্কতা</h3>
  <p style="color:#5A647A;font-size:14px">ডিফল্ট অ্যাডমিন পাসওয়ার্ড (change-me) প্রথম লগইনের পরই বদলে নিন।</p>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
