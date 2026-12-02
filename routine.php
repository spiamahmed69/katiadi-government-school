<?php
$page_title = 'শ্রেণি রুটিন';
$page_desc = 'কটিয়াদি সরকারি স্কুলের সাপ্তাহিক শ্রেণি রুটিন।';
$page_canonical_path = '/routine.php';
require_once __DIR__ . '/includes/header.php';
$class = $_GET['class'] ?? '6';
$section = $_GET['section'] ?? 'ক';
$routines = get_routines($class, $section);
$days = ['শনিবার','রবিবার','সোমবার','মঙ্গলবার','বুধবার','বৃহস্পতিবার'];
$periods = ['১ম','২য়','৩য়','৪র্থ','৫ম','৬ষ্ঠ'];
$times = ['১ম' => '০৯:০০ - ০৯:৪৫','২য়' => '০৯:৪৫ - ১০:৩০','৩য়' => '১০:৩০ - ১১:১৫','৪র্থ' => '১১:৩০ - ১২:১৫','৫ম' => '১২:১৫ - ১৩:০০','৬ষ্ঠ' => '১৩:৩০ - ১৪:১৫'];
$grid = [];
foreach ($routines as $r) $grid[$r['day']][$r['period']] = $r;
$rtime = function ($row, $p) use ($times) {
  $t = trim((string)($row['time_range'] ?? ''));
  return $t !== '' ? $t : $times[$p];
};
page_head('শ্রেণি রুটিন', 'সাপ্তাহিক ক্লাস রুটিন — শ্রেণি ও শাখা নির্বাচন করুন');
?>
<section class="section"><div class="container">
  <form class="form-card routine-filter" method="get" style="max-width:560px;margin-bottom:20px">
    <div class="form-grid">
      <div class="field"><label>শ্রেণি</label>
        <select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= $class === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>শাখা</label>
        <select name="section"><option <?= $section === 'ক' ? 'selected' : '' ?>>ক</option><option <?= $section === 'খ' ? 'selected' : '' ?>>খ</option></select>
      </div>
    </div>
    <div style="margin-top:14px"><button class="btn btn-block" type="submit">রুটিন দেখুন</button></div>
  </form>
  <?php if ($routines): ?>
  <div class="routine-table-wrap">
    <p class="scroll-hint">টেবিলটি বাম-ডানে স্ক্রল করা যাবে</p>
    <div class="tbl-scroll">
      <table class="tbl">
        <tr><th>দিন / পিরিয়ড</th><?php foreach ($periods as $p): ?><th><?= $p ?><br><small><?= $times[$p] ?></small></th><?php endforeach; ?></tr>
        <?php foreach ($days as $d): ?>
        <tr><th><?= $d ?></th><?php foreach ($periods as $p): ?><td><?= esc($grid[$d][$p]['subject'] ?? '—') ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <div class="routine-cards" aria-label="শ্রেণি রুটিন — দিন অনুযায়ী">
    <?php foreach ($days as $d): ?>
    <section class="day-card">
      <h3><span><?= $d ?></span><span class="day-meta">শ্রেণি <?= bn($class) ?> · শাখা <?= esc($section) ?></span></h3>
      <?php foreach ($periods as $p):
        $row = $grid[$d][$p] ?? null;
        $teacher = trim((string)($row['teacher'] ?? ''));
      ?>
      <div class="period-row">
        <span class="period-badge"><?= $p ?><small>পিরিয়ড</small></span>
        <div class="period-body">
          <b><?= esc($row['subject'] ?? '—') ?></b>
          <span class="period-time"><?= esc($rtime($row, $p)) ?></span>
          <?php if ($teacher !== ''): ?><span class="period-teacher"><?= esc($teacher) ?></span><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
  </div>
  <p class="note">নমুনা রুটিন — সঠিক রুটিন অ্যাডমিন প্যানেল থেকে হালনাগাদ করুন।</p>
  <?php else: ?>
  <p class="empty">এই শ্রেণি ও শাখার জন্য কোনো রুটিন পাওয়া যায়নি।</p>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
