<?php
$page_title = 'সনদপত্র';
$page_desc = 'সনদপত্র যাচাই করুন।';
$page_canonical_path = '/certificates.php';
require_once __DIR__ . '/includes/header.php';
$result = null; $searched = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searched = true;
    $result = find_certificate($_POST['type'] ?? '', trim($_POST['register_no'] ?? ''));
}
page_head('সনদপত্র', 'সনদপত্রের ধরন ও রেজিস্ট্রেশন নম্বর দিয়ে যাচাই করুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="post" style="max-width:560px">
    <div class="form-grid">
      <div class="field"><label>সনদপত্রের ধরন</label>
        <select name="type"><option>চারিত্রিক সনদপত্র</option><option>প্রশংসাপত্র</option><option>স্থানান্তর সনদপত্র</option><option>টেস্টিমোনিয়াল</option></select>
      </div>
      <div class="field"><label>রেজিস্ট্রেশন নম্বর</label><input type="text" name="register_no" placeholder="যেমন: KGS-2026-001" value="<?= old('register_no') ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> খুঁজুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($result):
      $st = get_student($result['student_id']);
    ?>
    <div class="result-card">
      <h3><?= ic('check') ?> <?= esc($result['type']) ?></h3>
      <table class="tbl">
        <tr><th>শিক্ষার্থীর নাম</th><td><?= esc($st['name'] ?? '') ?></td></tr>
        <tr><th>রেজিস্ট্রেশন নম্বর</th><td><?= esc($result['register_no']) ?></td></tr>
        <tr><th>ইস্যুর তারিখ</th><td><?= bn_date($result['issue_date']) ?></td></tr>
        <tr><th>বিবরণ</th><td><?= esc($result['details']) ?></td></tr>
      </table>
      <p class="note">এই সনদপত্রটি ডেমো রেকর্ড থেকে দেখানো হচ্ছে। মূল সনদপত্র বিদ্যালয় অফিস থেকে সংগ্রহ করুন।</p>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">দুঃখিত — এই তথ্যের সাথে মিলে এমন কোনো সনদপত্র পাওয়া যায়নি। সনদপত্রের ধরন ও রেজিস্ট্রেশন নম্বর ঠিক আছে কিনা যাচাই করুন, অথবা বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
