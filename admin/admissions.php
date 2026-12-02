<?php
$admin_title = 'ভর্তির আবেদন';
require_once __DIR__ . '/admin-head.php';
if (isset($_GET['status'], $_GET['id'])) {
    set_admission_status((int)$_GET['id'], $_GET['status']);
    flash('success', 'অবস্থা হালনাগাদ হয়েছে।');
    redirect('admissions.php');
}
if (isset($_GET['delete'])) {
    delete_admission((int)$_GET['delete']);
    flash('success', 'আবেদন মুছে ফেলা হয়েছে।');
    redirect('admissions.php');
}
$view = isset($_GET['view']) ? admin_admission((int)$_GET['view']) : null;
?>
<?php show_flash(); ?>
<?php if ($view): ?>
<div class="panel">
  <h3>আবেদনের বিস্তারিত — <?= esc(trim(($view['student_first'] ?? '') . ' ' . ($view['student_last'] ?? ''))) ?></h3>
  <table>
    <tr><th style="width:200px">শিক্ষার্থীর নাম</th><td><?= esc(trim(($view['student_first'] ?? '') . ' ' . ($view['student_last'] ?? ''))) ?></td></tr>
    <tr><th>শ্রেণি</th><td><?= bn($view['class'] ?? '') ?></td></tr>
    <tr><th>ভর্তির তারিখ</th><td><?= esc($view['admission_date'] ?? '') ?></td></tr>
    <tr><th>লিঙ্গ</th><td><?= esc($view['gender'] ?? '') ?></td></tr>
    <tr><th>জন্ম তারিখ</th><td><?= esc($view['dob'] ?? '') ?></td></tr>
    <tr><th>রক্তের গ্রুপ</th><td><?= esc($view['blood_group'] ?? '') ?></td></tr>
    <tr><th>মোবাইল</th><td><?= esc($view['mobile'] ?? '') ?></td></tr>
    <tr><th>ইমেইল</th><td><?= esc($view['email'] ?? '') ?></td></tr>
    <tr><th>ধর্ম</th><td><?= esc($view['religion'] ?? '') ?></td></tr>
    <tr><th>বর্তমান ঠিকানা</th><td><?= esc($view['present_address'] ?? '') ?></td></tr>
    <tr><th>স্থায়ী ঠিকানা</th><td><?= esc($view['permanent_address'] ?? '') ?></td></tr>
    <tr><th>শহর</th><td><?= esc($view['city'] ?? '') ?></td></tr>
    <tr><th>পূর্ববর্তী বিদ্যালয়</th><td><?= esc($view['prev_school'] ?? '') ?></td></tr>
    <tr><th>সর্বশেষ যোগ্যতা</th><td><?= esc($view['prev_qualification'] ?? '') ?></td></tr>
    <tr><th>মন্তব্য</th><td><?= esc($view['remarks'] ?? '') ?></td></tr>
    <tr><th>পিতার নাম</th><td><?= esc($view['father_name'] ?? '') ?></td></tr>
    <tr><th>মাতার নাম</th><td><?= esc($view['mother_name'] ?? '') ?></td></tr>
    <tr><th>শিক্ষার্থীর ছবি</th><td><?php if (!empty($view['photo'])): ?><a href="<?= esc(admin_img_url($view['photo'])) ?>" target="_blank"><img src="<?= esc(admin_img_url($view['photo'])) ?>" alt="" class="thumb"></a><?php else: ?>—<?php endif; ?></td></tr>
    <tr><th>কাগজপত্র</th><td><?php if (!empty($view['document'])): ?><a href="<?= esc(admin_img_url($view['document'])) ?>" target="_blank">ফাইল দেখুন</a><?php else: ?>—<?php endif; ?></td></tr>
    <tr><th>অবস্থা</th><td><span class="badge <?= esc($view['status'] ?? 'pending') ?>"><?= esc($view['status'] ?? 'pending') ?></span></td></tr>
    <tr><th>জমার তারিখ</th><td><?= esc($view['created_at'] ?? '') ?></td></tr>
  </table>
  <p style="margin-top:14px">
    <a class="btn gold small" href="admissions.php?status=approved&id=<?= (int)$view['id'] ?>">অনুমোদন</a>
    <a class="btn small" href="admissions.php?status=rejected&id=<?= (int)$view['id'] ?>">বাতিল</a>
    <a class="btn small danger" href="admissions.php?delete=<?= (int)$view['id'] ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
    <a class="btn small" href="admissions.php">সব আবেদন</a>
  </p>
</div>
<?php else:
$rows = admin_admissions(); ?>
<div class="panel">
  <h3>ভর্তির আবেদনসমূহ (<?= bn(count($rows)) ?>টি)</h3>
  <?php if ($rows): ?>
  <table>
    <tr><th>শিক্ষার্থী</th><th>শ্রেণি</th><th>মোবাইল</th><th>পিতার নাম</th><th>পূর্বের বিদ্যালয়</th><th>অবস্থা</th><th>কার্যক্রম</th></tr>
    <?php foreach ($rows as $a): ?>
    <tr>
      <td><?= esc(trim(($a['student_first'] ?? '') . ' ' . ($a['student_last'] ?? ''))) ?></td>
      <td><?= bn($a['class'] ?? '') ?></td>
      <td><?= esc($a['mobile'] ?? '') ?></td>
      <td><?= esc($a['father_name'] ?? '') ?></td>
      <td><?= esc($a['prev_school'] ?? '') ?></td>
      <td><span class="badge <?= esc($a['status'] ?? 'pending') ?>"><?= esc($a['status'] ?? 'pending') ?></span></td>
      <td>
        <a class="btn small" href="admissions.php?view=<?= (int)$a['id'] ?>">বিস্তারিত</a>
        <a class="btn small" href="admissions.php?status=approved&id=<?= (int)$a['id'] ?>">অনুমোদন</a>
        <a class="btn small" href="admissions.php?status=rejected&id=<?= (int)$a['id'] ?>">বাতিল</a>
        <a class="btn small danger" href="admissions.php?delete=<?= (int)$a['id'] ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">এখনো কোনো ভর্তির আবেদন আসেনি।</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
