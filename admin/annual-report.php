<?php
$admin_title = 'বার্ষিক প্রতিবেদন';
require_once __DIR__ . '/admin-head.php';
$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2020 || $year > (int)date('Y') + 1) $year = (int)date('Y');
$st = annual_report_stats($year);
?>
<div class="panel">
  <form method="get">
    <div class="form-grid">
      <div class="field"><label>শিক্ষাবর্ষ</label>
        <select name="year">
          <?php for ($y = (int)date('Y'); $y >= 2024; $y--): ?><option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= bn($y) ?></option><?php endfor; ?>
        </select>
      </div>
    </div>
    <button class="btn" type="submit">প্রতিবেদন দেখুন</button>
    <button class="btn gold" type="button" onclick="window.print()">প্রিন্ট করুন</button>
  </form>
</div>
<div class="panel print-area">
  <h2 style="text-align:center"><?= esc(t('name')) ?></h2>
  <p style="text-align:center">বার্ষিক প্রতিবেদন — <?= bn($year) ?> শিক্ষাবর্ষ</p>
  <p class="imgbb-note">এই প্রতিবেদনটি বিদ্যালয়ের রেকর্ড (ডাটাবেজ) থেকে তৈরি — কোনো সংখ্যা অনুমান করে বসানো হয়নি। যেখানে তথ্য নেই, সেখানে "তথ্য নেই" লেখা আছে।</p>
  <h3>শিক্ষার্থী (শ্রেণিভিত্তিক)</h3>
  <table>
    <tr><th>শ্রেণি</th><th>শিক্ষার্থী সংখ্যা</th></tr>
    <?php foreach ($st['students_by_class'] as $c => $n): ?><tr><td>শ্রেণি <?= bn($c) ?></td><td><?= bn($n) ?> জন</td></tr><?php endforeach; ?>
    <tr><td><b>মোট শিক্ষার্থী</b></td><td><b><?= bn($st['students_total']) ?> জন</b></td></tr>
  </table>
  <h3>শিক্ষক ও কর্মচারী</h3>
  <p>শিক্ষক: <b><?= bn($st['teachers']) ?> জন</b> &nbsp;|&nbsp; কর্মচারী: <b><?= bn($st['staff']) ?> জন</b></p>
  <h3>পরীক্ষার ফলাফল (<?= bn($year) ?>)</h3>
  <?php if ($st['exams']): ?>
  <table>
    <tr><th>পরীক্ষা</th><th>পরীক্ষার্থী</th><th>উত্তীর্ণ</th><th>পাসের হার</th><th>গড় জিপিএ</th></tr>
    <?php foreach ($st['exams'] as $name => $e): $rate = $e['count'] ? round($e['pass'] / $e['count'] * 100, 1) : 0; $avg = $e['gpa_n'] ? round($e['gpa_sum'] / $e['gpa_n'], 2) : 0; ?>
    <tr><td><?= esc($name) ?></td><td><?= bn($e['count']) ?> জন</td><td><?= bn($e['pass']) ?> জন</td><td><?= bn($rate) ?>%</td><td><?= bn($avg) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">এই বছরের কোনো পরীক্ষার ফলাফল পাওয়া যায়নি।</p><?php endif; ?>
  <h3>অন্যান্য কার্যক্রম</h3>
  <table>
    <tr><th>বিষয়</th><th>সংখ্যা</th></tr>
    <tr><td>প্রকাশিত নোটিশ</td><td><?= bn($st['notices']) ?>টি</td></tr>
    <tr><td>অনুষ্ঠান</td><td><?= bn($st['events']) ?>টি</td></tr>
    <tr><td>ভর্তির আবেদন</td><td><?= bn($st['admissions']['total']) ?>টি (অনুমোদিত <?= bn($st['admissions']['approved']) ?>, অপেক্ষমাণ <?= bn($st['admissions']['pending']) ?>, বাতিল <?= bn($st['admissions']['rejected']) ?>)</td></tr>
    <tr><td>হাজিরা নেওয়ার দিন</td><td><?= bn($st['attendance_days']) ?> দিন</td></tr>
    <tr><td>ফলাফল সংশোধনের আবেদন</td><td><?= bn($st['corrections']) ?>টি</td></tr>
    <tr><td>স্কুল ডায়েরির লেখা</td><td><?= bn($st['diary_entries']) ?>টি</td></tr>
    <tr><td>ইনভেন্টরি আইটেম</td><td><?= bn($st['inventory_items']) ?>টি</td></tr>
  </table>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
