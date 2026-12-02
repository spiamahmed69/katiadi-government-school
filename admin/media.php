<?php
$admin_title = 'মিডিয়া লাইব্রেরি';
require_once __DIR__ . '/admin-head.php';
require_once __DIR__ . '/../includes/imgbb.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $url = handle_image_upload('new_image', 'new_image_url', '');
    if ($url !== '') flash('success', 'ছবি আপলোড হয়েছে: ' . $url);
    elseif (!empty($GLOBALS['IMGBB_LAST_ERROR'])) flash('error', 'আপলোড ব্যর্থ: ' . $GLOBALS['IMGBB_LAST_ERROR']);
    else flash('error', 'কোনো ছবি বাছাই করা হয়নি।');
    redirect('media.php');
}
$items = collect_site_images();
$by_status = ['imgbb' => 0, 'local' => 0, 'remote' => 0, 'missing' => 0];
foreach ($items as $it) $by_status[$it['status']]++;
?>
<?php show_flash(); ?>
<p class="imgbb-note"><?= esc(imgbb_status_text()) ?></p>
<div class="panel">
  <h3>নতুন ছবি আপলোড</h3>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>ছবি বাছাই করুন (JPG/PNG/GIF/WebP, সর্বোচ্চ ৩২ MB)</label>
    <input type="file" name="new_image" accept="image/*">
    <label>অথবা ছবির লিংক বসান</label>
    <input type="text" name="new_image_url" placeholder="https://i.ibb.co/...">
    <button class="btn gold" type="submit">আপলোড করুন</button>
  </form>
  <p style="color:#5A647A;font-size:13px;margin-top:8px">আপলোড করা ছবির লিংকটি কপি করে নোটিশ, শিক্ষক, অ্যালবাম বা যেকোনো ছবির ঘরে বসাতে পারবেন।</p>
</div>
<div class="panel">
  <h3>সাইটের সব ছবি (<?= bn(count($items)) ?>টি) — ImgBB <?= bn($by_status['imgbb']) ?>টি, স্থানীয় <?= bn($by_status['local']) ?>টি, অন্য লিংক <?= bn($by_status['remote']) ?>টি, ফাইল নেই <?= bn($by_status['missing']) ?>টি</h3>
  <?php if ($items): ?>
  <table>
    <tr><th>ছবি</th><th>কোথায় ব্যবহৃত</th><th>বর্তমান ঠিকানা</th><th>অবস্থা</th></tr>
    <?php foreach ($items as $it): ?>
    <tr>
      <td><img src="<?= esc(admin_img_url($it['value'])) ?>" alt="" class="thumb" onerror="this.style.display='none'"></td>
      <td><?= esc($it['label']) ?><br><small style="color:#888"><?= esc($it['table']) ?><?= $it['id'] ? ' #' . bn($it['id']) : '' ?></small></td>
      <td style="word-break:break-all;font-size:13px"><?= esc($it['value']) ?></td>
      <td>
        <?php if ($it['status'] === 'imgbb'): ?><span class="badge read">ImgBB</span>
        <?php elseif ($it['status'] === 'local'): ?><span class="badge pending">স্থানীয়</span>
        <?php elseif ($it['status'] === 'remote'): ?><span class="badge">অন্য লিংক</span>
        <?php else: ?><span class="badge unread">ফাইল নেই</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <p style="margin-top:12px"><a class="btn gold small" href="imgbb-migrate.php">স্থানীয় ছবিগুলো ImgBB-তে নিন</a></p>
  <?php else: ?><p class="empty">কোনো ছবি পাওয়া যায়নি।</p><?php endif; ?>
</div>
<div class="panel">
  <h3>টেমপ্লেটের ছবি (সার্ভারেই থাকে)</h3>
  <p style="color:#5A647A;font-size:14px">ফ্যাভিকন, অ্যাপ আইকন ও সাইটম্যাপের ছোট আইকনগুলো (assets/img/favicon.png, apple-touch-icon.png, icon-512.png) ব্রাউজার সরাসরি সার্ভার থেকে চায় — এগুলো ImgBB-তে নেওয়া হয় না।</p>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
