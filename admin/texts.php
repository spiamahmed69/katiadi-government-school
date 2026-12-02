<?php
$admin_title = 'সাইটের লেখা (Site Content)';
require_once __DIR__ . '/admin-head.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $k => $v) {
        if (strpos($k, 'txt_') === 0) save_text(substr($k, 4), $v);
    }
    flash('success', 'সাইটের লেখা হালনাগাদ হয়েছে।');
}
$groups = all_texts();
$group_labels = ['school' => 'প্রতিষ্ঠান', 'hero' => 'হিরো সেকশন', 'ticker' => 'নোটিশ টিকার', 'stats' => 'পরিসংখ্যান', 'sections' => 'হোমপেজ সেকশন', 'about' => 'প্রতিষ্ঠানের ইতিহাস', 'messages' => 'বাণী', 'contact' => 'যোগাযোগ', 'footer' => 'ফুটার', 'login' => 'লগইন পাতা'];
?>
<?php show_flash(); ?>
<div class="sample-note">এই পাতা থেকে সাইটের সব লেখা বদলানো যাবে — সেভ করার সাথে সাথে লাইভ সাইটে দেখা যাবে। "নমুনা তথ্য" চিহ্নিত লেখাগুলো সঠিক তথ্য দিয়ে বদলে নিন।</div>
<form method="post">
<?php foreach ($groups as $g => $rows): ?>
  <div class="group-head"><?= esc($group_labels[$g] ?? $g) ?></div>
  <div class="panel">
    <?php foreach ($rows as $r): ?>
    <label><?= esc($r['label']) ?> <small style="color:#888">— <?= esc($r['key']) ?></small></label>
    <?php if (strlen($r['value']) > 90): ?>
    <textarea name="txt_<?= esc($r['key']) ?>"><?= esc($r['value']) ?></textarea>
    <?php else: ?>
    <input type="text" name="txt_<?= esc($r['key']) ?>" value="<?= esc($r['value']) ?>">
    <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<button class="btn gold" type="submit">সব লেখা সেভ করুন</button>
</form>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
