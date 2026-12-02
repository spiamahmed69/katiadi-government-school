<?php
$page_title = 'পরীক্ষার ফলাফল';
$page_desc = 'পরীক্ষার ফলাফল দেখুন।';
$page_canonical_path = '/exam-results.php';
require_once __DIR__ . '/includes/header.php';
$result = null; $searched = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searched = true;
    $result = find_result($_POST['exam'] ?? '', $_POST['year'] ?? '', $_POST['class'] ?? '', $_POST['section'] ?? '', trim($_POST['roll'] ?? ''));
}
page_head('পরীক্ষার ফলাফল', 'পরীক্ষা, শ্রেণি ও রোল দিয়ে ফলাফল খুঁজুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="post" style="max-width:640px">
    <div class="form-grid">
      <div class="field"><label>পরীক্ষা</label>
        <select name="exam"><option>বার্ষিক পরীক্ষা</option><option>১ম সাময়িক পরীক্ষা</option><option>২য় সাময়িক পরীক্ষা</option></select>
      </div>
      <div class="field"><label>শিক্ষাবর্ষ</label>
        <select name="year"><option>2026</option><option>2025</option></select>
      </div>
      <div class="field"><label>শ্রেণি</label>
        <select name="class"><option value="">নির্বাচন করুন</option><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>">শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>শাখা</label>
        <select name="section"><option value="">শাখা নির্বাচন করুন</option><option>ক</option><option>খ</option></select>
      </div>
      <div class="field full"><label>রোল নম্বর</label><input type="text" name="roll" placeholder="যেমন: ১" value="<?= old('roll') ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> ফলাফল দেখুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($result):
      $st = get_student($result['student_id']);
      $subs = [];
      foreach (explode("\n", $result['subjects']) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = explode(':', $line, 2);
        $subs[] = [trim($parts[0]), trim($parts[1] ?? '')];
      }
    ?>
    <div class="result-card">
      <h3><?= ic('file') ?> ফলাফল — <?= esc($result['exam']) ?> <?= bn($result['year']) ?></h3>
      <table class="tbl">
        <tr><th>শিক্ষার্থীর নাম</th><td><?= esc($st['name'] ?? '') ?></td></tr>
        <tr><th>শ্রেণি / শাখা / রোল</th><td><?= bn($result['class']) ?> / <?= esc($result['section']) ?> / <?= bn($result['roll']) ?></td></tr>
        <tr><th>রেজিস্ট্রেশন নম্বর</th><td><?= esc($st['register_no'] ?? '') ?></td></tr>
      </table>
      <table class="subject-rows">
        <tr><th>বিষয়</th><th>প্রাপ্ত নম্বর</th></tr>
        <?php foreach ($subs as $s): ?><tr><td><?= esc($s[0]) ?></td><td><?= bn($s[1]) ?></td></tr><?php endforeach; ?>
      </table>
      <p>মোট নম্বর: <b><?= bn($result['total']) ?></b> &nbsp;|&nbsp; জিপিএ: <span class="gpa-big"><?= bn($result['gpa']) ?></span> &nbsp;|&nbsp; গ্রেড: <b><?= esc($result['grade']) ?></b></p>
      <p class="note">এই ফলাফলটি ডেমো রেকর্ড থেকে দেখানো হচ্ছে। মূল ফলাফলের জন্য বিদ্যালয় অফিসে যোগাযোগ করুন।</p>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">দুঃখিত — এই তথ্যের সাথে মিলে এমন কোনো ফলাফল পাওয়া যায়নি। পরীক্ষা, শ্রেণি, শাখা ও রোল ঠিক আছে কিনা যাচাই করুন, অথবা বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
