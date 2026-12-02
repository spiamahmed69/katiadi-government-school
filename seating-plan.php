<?php
$page_title = 'পরীক্ষার আসন বিন্যাস';
$page_desc = 'পরীক্ষার আসন খুঁজুন।';
$page_canonical_path = '/seating-plan.php';
require_once __DIR__ . '/includes/header.php';
$exams = array_values(array_unique(array_map(fn($r) => $r['exam'], seating_rooms())));
$exam = trim($_GET['exam'] ?? ($_POST['exam'] ?? ($exams[0] ?? '')));
$class = trim($_GET['class'] ?? ($_POST['class'] ?? ''));
$roll = trim($_GET['roll'] ?? ($_POST['roll'] ?? ''));
$searched = $exam !== '' && $class !== '' && $roll !== '';
$found = $searched ? seating_lookup($exam, $class, $roll) : null;
$rooms = $exam !== '' ? seating_rooms($exam) : [];
page_head('পরীক্ষার আসন বিন্যাস', 'পরীক্ষা, শ্রেণি ও রোল দিয়ে আপনার আসন খুঁজুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="get" style="max-width:640px">
    <div class="form-grid">
      <div class="field"><label>পরীক্ষা</label>
        <select name="exam"><?php foreach ($exams as $e): ?><option <?= $exam === $e ? 'selected' : '' ?>><?= esc($e) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>শ্রেণি</label>
        <select name="class"><option value="">নির্বাচন করুন</option><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= $class === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field full"><label>রোল নম্বর</label><input type="text" name="roll" placeholder="যেমন: ১" value="<?= esc($roll) ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> আসন খুঁজুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($found): ?>
    <div class="result-card">
      <h3><?= ic('check') ?> আপনার আসন পাওয়া গেছে</h3>
      <table class="tbl">
        <tr><th>শিক্ষার্থী</th><td><?= esc($found['student_name'] ?? '') ?></td></tr>
        <tr><th>পরীক্ষা</th><td><?= esc($exam) ?></td></tr>
        <tr><th>কক্ষ</th><td><b><?= esc($found['room']['room_name'] ?? '—') ?></b></td></tr>
        <tr><th>আসন নম্বর</th><td><b><?= bn($found['seat_no']) ?></b></td></tr>
      </table>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">এই পরীক্ষার জন্য আপনার আসন পাওয়া যায়নি — আসন বিন্যাস এখনো তৈরি হয়নি অথবা রোলটি ভুল। বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($rooms): ?>
  <div class="card dash-sec"><div class="card-head"><h3><?= ic('grid') ?> <?= esc($exam) ?> — কক্ষসমূহ</h3></div><div class="card-pad">
    <table class="tbl"><tr><th>কক্ষ</th><th>শ্রেণি</th><th>ধারণক্ষমতা</th><th>বিন্যস্ত আসন</th></tr>
    <?php foreach ($rooms as $rm):
      $cnt = 0; foreach (seating_assignments($exam, $rm['class']) as $a) if ((int)$a['room_id'] === (int)$rm['id']) $cnt++;
    ?><tr><td><?= esc($rm['room_name']) ?></td><td><?= bn($rm['class']) ?></td><td><?= bn($rm['capacity']) ?> জন</td><td><?= bn($cnt) ?> জন</td></tr><?php endforeach; ?>
    </table>
  </div></div>
  <?php elseif (!$exams): ?>
  <div class="card dash-sec"><div class="card-pad"><p class="empty">এখনো কোনো পরীক্ষার আসন বিন্যাস তৈরি হয়নি।</p></div></div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
