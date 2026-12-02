<?php
$page_title = 'স্কুল ডায়েরি';
$page_desc = 'প্রতিদিনের বাড়ির কাজ ও ক্লাসের কাজ দেখুন।';
$page_canonical_path = '/diary.php';
require_once __DIR__ . '/includes/header.php';
$u = current_user();
$class = trim($_GET['class'] ?? ($u['class'] ?? ''));
$section = trim($_GET['section'] ?? ($u['section'] ?? ''));
$date = trim($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) $date = date('Y-m-d');
$entries = ($class !== '' && $section !== '') ? diary_list($class, $section, $date) : [];
$latest = ($class !== '' && $section !== '') ? array_slice(diary_list($class, $section), 0, 5) : [];
page_head('স্কুল ডায়েরি', 'শ্রেণি ও তারিখ দিয়ে প্রতিদিনের বাড়ির কাজ ও ক্লাসের কাজ দেখুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="get" style="max-width:640px">
    <div class="form-grid">
      <div class="field"><label>শ্রেণি</label>
        <select name="class"><option value="">নির্বাচন করুন</option><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= $class === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>শাখা</label>
        <select name="section"><option value="">নির্বাচন করুন</option><?php foreach (['ক','খ'] as $s): ?><option <?= $section === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>তারিখ</label><input type="date" name="date" value="<?= esc($date) ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> ডায়েরি দেখুন</button></div>
  </form>
  <?php if ($class !== '' && $section !== ''): ?>
  <div class="lookup-result">
    <?php if ($entries): foreach ($entries as $e): ?>
    <div class="result-card">
      <h3><?= ic('book') ?> <?= bn_date($e['entry_date']) ?> — শ্রেণি <?= bn($e['class']) ?> (শাখা <?= esc($e['section']) ?>)</h3>
      <?php if (!empty($e['homework'])): ?><h4>বাড়ির কাজ</h4><p><?= nl2br(esc($e['homework'])) ?></p><?php endif; ?>
      <?php if (!empty($e['classwork'])): ?><h4>ক্লাসের কাজ</h4><p><?= nl2br(esc($e['classwork'])) ?></p><?php endif; ?>
      <?php if (!empty($e['remarks'])): ?><h4>মন্তব্য</h4><p><?= nl2br(esc($e['remarks'])) ?></p><?php endif; ?>
      <?php if (!empty($e['created_by'])): ?><p class="note">লিখেছেন: <?= esc($e['created_by']) ?></p><?php endif; ?>
    </div>
    <?php endforeach; else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">এই তারিখের কোনো ডায়েরি লেখা হয়নি।</p></div>
    <?php endif; ?>
    <?php if ($latest): ?>
    <div class="card dash-sec"><div class="card-head"><h3><?= ic('book') ?> এই শ্রেণির সর্বশেষ ডায়েরি</h3></div><div class="card-pad">
      <?php foreach ($latest as $e): ?><p><a href="diary.php?class=<?= esc($e['class']) ?>&section=<?= esc($e['section']) ?>&date=<?= esc($e['entry_date']) ?>"><?= bn_date($e['entry_date']) ?></a> — <?= esc(mb_substr($e['homework'] ?: $e['classwork'] ?: '', 0, 80)) ?></p><?php endforeach; ?>
    </div></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
