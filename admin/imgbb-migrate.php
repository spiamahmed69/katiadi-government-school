<?php
$admin_title = 'ImgBB মাইগ্রেশন';
require_once __DIR__ . '/admin-head.php';
require_once __DIR__ . '/../includes/imgbb.php';
if (function_exists('set_time_limit')) @set_time_limit(120);

$results = [];
$remaining = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check() && isset($_POST['migrate'])) {
    $items = collect_site_images();
    $sel = array_map('intval', $_POST['items'] ?? []);
    // একবারে সর্বোচ্চ ৫টি — শেয়ার্ড হোস্টিংয়ে টাইমআউট এড়াতে।
    $todo = array_slice($sel, 0, 5);
    $remaining = max(0, count($sel) - count($todo));
    foreach ($todo as $idx) {
        $it = $items[$idx] ?? null;
        if (!$it) continue;
        $label = $it['label'] . ' (' . $it['value'] . ')';
        if ($it['status'] === 'imgbb') { $results[] = ['label' => $label, 'ok' => true, 'msg' => 'আগে থেকেই ImgBB-তে আছে — বাদ দেওয়া হয়েছে।']; continue; }
        if ($it['status'] !== 'local') { $results[] = ['label' => $label, 'ok' => false, 'msg' => 'স্থানীয় ফাইল পাওয়া যায়নি — বাদ দেওয়া হয়েছে।']; continue; }
        if (!imgbb_configured()) { $results[] = ['label' => $label, 'ok' => false, 'msg' => 'ImgBB চাবি বসানো হয়নি।']; continue; }
        $res = imgbb_upload_local($it['local_path']);
        if (!$res['ok']) { $results[] = ['label' => $label, 'ok' => false, 'msg' => $res['error']]; continue; }
        $saved = $it['kind'] === 'text'
            ? save_text($it['key'], $res['url'])
            : update_image_field($it['table'], $it['id'], $it['column'], $res['url']);
        $results[] = ['label' => $label, 'ok' => (bool)$saved, 'msg' => $saved ? ('ImgBB লিংক সংরক্ষিত: ' . $res['url']) : 'আপলোড হয়েছে, কিন্তু ডাটাবেজে লিংক বসানো যায়নি।'];
    }
    if (!$remaining && empty($results)) flash('error', 'মাইগ্রেট করার মতো ছবি বাছাই করা হয়নি।');
}
$items = collect_site_images();
$local_idx = [];
foreach ($items as $i => $it) if ($it['status'] === 'local') $local_idx[] = $i;
$imgbb_n = 0; foreach ($items as $it) if ($it['status'] === 'imgbb') $imgbb_n++;
?>
<?php show_flash(); ?>
<p class="imgbb-note"><?= esc(imgbb_status_text()) ?></p>
<?php if ($results): ?>
<div class="panel">
  <h3>মাইগ্রেশনের ফলাফল</h3>
  <table>
    <tr><th>ছবি</th><th>ফলাফল</th></tr>
    <?php foreach ($results as $r): ?>
    <tr><td><?= esc($r['label']) ?></td><td><span class="badge <?= $r['ok'] ? 'read' : 'unread' ?>"><?= $r['ok'] ? 'সফল' : 'ব্যর্থ' ?></span> <?= esc($r['msg']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php if ($remaining > 0): ?>
  <form method="post" style="margin-top:14px">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="migrate" value="1">
    <?php
    $items2 = collect_site_images();
    $left = [];
    foreach ($items2 as $i => $it) if ($it['status'] === 'local') $left[] = $i;
    foreach ($left as $i): ?><input type="hidden" name="items[]" value="<?= (int)$i ?>"><?php endforeach; ?>
    <button class="btn gold" type="submit">পরের ৫টি মাইগ্রেট করুন (আরও <?= bn(count($left)) ?>টি বাকি)</button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>
<div class="panel">
  <h3>স্থানীয় ছবি → ImgBB</h3>
  <p style="color:#5A647A;font-size:14px">এই পাতা সাইটের সব ছবি খুঁজে বের করে। যেগুলো এখনো সার্ভারে আছে, সেগুলো ImgBB-তে আপলোড করে ডাটাবেজের লিংক বদলে দেবে — এরপর ছবিগুলো ImgBB থেকে আসবে। ইতিমধ্যে ImgBB-তে থাকা ছবি আবার আপলোড হবে না, তাই পাতাটি বারবার চালানো নিরাপদ।</p>
  <p style="color:#5A647A;font-size:14px">মোট ছবি <?= bn(count($items)) ?>টি — ImgBB-তে আছে <?= bn($imgbb_n) ?>টি, স্থানীয় <?= bn(count($local_idx)) ?>টি।</p>
  <?php if (!$local_idx): ?>
    <p class="empty">সব ছবি ইতিমধ্যে ImgBB-তে আছে — মাইগ্রেট করার কিছু নেই।</p>
  <?php else: ?>
  <?php if (imgbb_configured()): ?><form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="migrate" value="1">
  <?php endif; ?>
  <table>
    <tr><th></th><th>ছবি</th><th>কোথায় ব্যবহৃত</th><th>বর্তমান ঠিকানা</th></tr>
    <?php foreach ($local_idx as $i): $it = $items[$i]; ?>
    <tr>
      <td><?php if (imgbb_configured()): ?><input type="checkbox" name="items[]" value="<?= (int)$i ?>" checked style="width:auto"><?php endif; ?></td>
      <td><img src="<?= esc(admin_img_url($it['value'])) ?>" alt="" class="thumb" onerror="this.style.display='none'"></td>
      <td><?= esc($it['label']) ?></td>
      <td style="word-break:break-all;font-size:13px"><?= esc($it['value']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php if (imgbb_configured()): ?>
    <button class="btn gold" type="submit" style="margin-top:12px">বাছাই করা ছবি ImgBB-তে নিন (একবারে ৫টি)</button>
  </form>
  <?php else: ?>
    <p class="empty" style="margin-top:12px">উপরের ছবিগুলো এখনো সার্ভারে আছে। ImgBB চাবি বসানো হলে এখান থেকেই এক ক্লিকে মাইগ্রেট করা যাবে।</p>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
