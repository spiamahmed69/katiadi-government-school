<?php
$page_title = 'অ্যাডমিট কার্ড';
$page_desc = 'পরীক্ষার অ্যাডমিট কার্ড ডাউনলোড করুন।';
$page_canonical_path = '/admit-card.php';
require_once __DIR__ . '/includes/header.php';
$result = null; $searched = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searched = true;
    $result = find_admit($_POST['exam'] ?? '', trim($_POST['register_no'] ?? ''));
}
page_head('অ্যাডমিট কার্ড', 'পরীক্ষা ও রেজিস্ট্রেশন নম্বর দিয়ে অ্যাডমিট কার্ড খুঁজুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="post" style="max-width:560px">
    <div class="form-grid">
      <div class="field"><label>পরীক্ষা</label>
        <select name="exam"><option>বার্ষিক পরীক্ষা</option><option>১ম সাময়িক পরীক্ষা</option><option>২য় সাময়িক পরীক্ষা</option></select>
      </div>
      <div class="field"><label>রেজিস্ট্রেশন নম্বর</label><input type="text" name="register_no" placeholder="যেমন: KGS-2026-001" value="<?= old('register_no') ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit" style="background:var(--purple)"><?= ic('search') ?> খুঁজুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($result):
      $st = get_student($result['student_id']);
    ?>
    <div class="result-card">
      <h3><?= ic('award') ?> অ্যাডমিট কার্ড</h3>
      <table class="tbl">
        <tr><th>শিক্ষার্থীর নাম</th><td><?= esc($st['name'] ?? '') ?></td></tr>
        <tr><th>পরীক্ষা</th><td><?= esc($result['exam']) ?> <?= bn($result['year']) ?></td></tr>
        <tr><th>শ্রেণি / শাখা / রোল</th><td><?= bn($result['class']) ?> / <?= esc($result['section']) ?> / <?= bn($result['roll']) ?></td></tr>
        <tr><th>রেজিস্ট্রেশন নম্বর</th><td><?= esc($result['register_no']) ?></td></tr>
        <tr><th>আসন নম্বর</th><td><?= bn($result['seat']) ?></td></tr>
        <tr><th>পরীক্ষা কেন্দ্র</th><td><?= esc($result['venue']) ?></td></tr>
      </table>
      <p class="note">এই অ্যাডমিট কার্ডটি ডেমো রেকর্ড থেকে দেখানো হচ্ছে। মূল অ্যাডমিট কার্ড বিদ্যালয় অফিস থেকে সংগ্রহ করুন।</p>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">দুঃখিত — এই তথ্যের সাথে মিলে এমন কোনো অ্যাডমিট কার্ড পাওয়া যায়নি। পরীক্ষা ও রেজিস্ট্রেশন নম্বর ঠিক আছে কিনা যাচাই করুন, অথবা বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
