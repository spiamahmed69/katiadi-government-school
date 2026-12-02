<?php
$page_title = 'একাডেমিক অগ্রগতি';
$page_desc = 'বিষয়ভিত্তিক অগ্রগতি ও জিপিএ দেখুন।';
$page_canonical_path = '/progress.php';
require_once __DIR__ . '/includes/header.php';
$u = current_user();
if (!$u || !in_array($u['role'], ['student', 'teacher', 'admin'], true)) { redirect('login.php?role=student'); }
$student_id = (int)($_GET['student_id'] ?? 0);
if ($u['role'] === 'student') $student_id = (int)($u['student_id'] ?? 0);
if ($u['role'] === 'teacher' && !$student_id) $student_id = 0;
$st = $student_id ? get_student($student_id) : null;
$prog = $st ? student_progress($student_id) : null;
page_head('একাডেমিক অগ্রগতি', $st ? $st['name'] . ' — শ্রেণি ' . $st['class'] . ' (শাখা ' . $st['section'] . ', রোল ' . $st['roll'] . ')' : 'শিক্ষার্থী নির্বাচন করুন');
?>
<section class="section"><div class="container">
  <?php if ($u['role'] !== 'student'): ?>
  <form class="form-card" method="get" style="max-width:560px;margin-bottom:20px">
    <div class="form-grid">
      <div class="field"><label>শিক্ষার্থী</label>
        <select name="student_id">
          <option value="">নির্বাচন করুন</option>
          <?php foreach (get_students() as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $student_id === (int)$s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?> — শ্রেণি <?= bn($s['class']) ?>, রোল <?= bn($s['roll']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="margin-top:12px"><button class="btn" type="submit">দেখুন</button></div>
  </form>
  <?php endif; ?>
  <?php if (!$st): ?>
    <div class="card"><div class="card-pad"><p class="empty">কোনো শিক্ষার্থী নির্বাচন করা হয়নি।</p></div></div>
  <?php elseif (!$prog['results']): ?>
    <div class="card"><div class="card-pad"><p class="empty">এই শিক্ষার্থীর কোনো পরীক্ষার ফলাফল পাওয়া যায়নি।</p></div></div>
  <?php else: ?>
  <div class="two-col">
    <div class="card"><div class="card-head"><h3><?= ic('trophy') ?> জিপিএ ধারা</h3></div><div class="card-pad">
      <?php foreach ($prog['gpa_trend'] as $g): $pct = min(100, round($g['gpa'] / 5 * 100)); ?>
      <div class="marks-row"><div><?= esc($g['label']) ?><div class="bar"><i style="width:<?= $pct ?>%"></i></div></div><b><?= bn($g['gpa']) ?> (<?= esc($g['grade']) ?>)</b></div>
      <?php endforeach; ?>
    </div></div>
    <div class="card"><div class="card-head"><h3><?= ic('book') ?> বিষয়ভিত্তিক সারাংশ</h3></div><div class="card-pad">
      <?php foreach ($prog['summary'] as $s): $pct = min(100, round($s['avg'])); ?>
      <div class="marks-row"><div><?= esc($s['subject']) ?> <span class="note">(গড় <?= bn($s['avg']) ?>, সর্বোচ্চ <?= bn($s['best']) ?>, সর্বশেষ <?= bn($s['latest']) ?>)</span><div class="bar"><i style="width:<?= $pct ?>%"></i></div></div><b><?= bn($s['avg']) ?></b></div>
      <?php endforeach; ?>
      <?php $weak = $prog['summary'][0] ?? null; $best = end($prog['summary']); ?>
      <?php if ($weak && $best): ?><p class="note" style="margin-top:10px">সবচেয়ে ভালো: <b><?= esc($best['subject']) ?></b> (গড় <?= bn($best['avg']) ?>) &nbsp;|&nbsp; আরও মনোযোগ দরকার: <b><?= esc($weak['subject']) ?></b> (গড় <?= bn($weak['avg']) ?>)</p><?php endif; ?>
    </div></div>
  </div>
  <div class="card dash-sec"><div class="card-head"><h3><?= ic('file') ?> সব পরীক্ষার ফলাফল</h3></div><div class="card-pad">
    <table class="tbl"><tr><th>পরীক্ষা</th><th>মোট নম্বর</th><th>জিপিএ</th><th>গ্রেড</th></tr>
    <?php foreach ($prog['results'] as $r): ?><tr><td><?= esc($r['exam']) ?> <?= bn($r['year']) ?></td><td><?= bn($r['total']) ?></td><td><?= bn($r['gpa']) ?></td><td><?= esc($r['grade']) ?></td></tr><?php endforeach; ?>
    </table>
    <p class="note">এই তথ্য বিদ্যালয়ের রেকর্ড থেকে নেওয়া হয়েছে।</p>
  </div></div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
