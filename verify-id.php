<?php
$page_title = 'পরিচয়পত্র যাচাই';
$page_desc = 'পরিচয়পত্রের কোড দিয়ে সত্যতা যাচাই করুন।';
$page_canonical_path = '/verify-id.php';
require_once __DIR__ . '/includes/header.php';
$code = trim($_GET['code'] ?? $_POST['code'] ?? '');
$searched = $code !== '';
$st = $searched ? verify_student_by_code($code) : null;
page_head('পরিচয়পত্র যাচাই', 'পরিচয়পত্রের নম্বরটি লিখুন অথবা QR কোড স্ক্যান করুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="get" style="max-width:560px">
    <div class="form-grid">
      <div class="field full"><label>পরিচয়পত্র নম্বর (যেমন: KGS-2026-001)</label>
        <input type="text" name="code" placeholder="KGS-2026-001" value="<?= esc($code) ?>" required>
      </div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> যাচাই করুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($st): ?>
    <div class="result-card">
      <h3><?= ic('check') ?> সত্যতা যাচাই হয়েছে</h3>
      <div class="verify-box">
        <div class="profile-avatar"><?= esc(initials($st['name'])) ?></div>
        <div>
          <h2><?= esc($st['name']) ?></h2>
          <p>পরিচয়পত্র নম্বর: <b><?= esc(student_code($st)) ?></b></p>
          <p>শ্রেণি <?= bn($st['class']) ?> &nbsp;|&nbsp; শাখা <?= esc($st['section']) ?> &nbsp;|&nbsp; রোল <?= bn($st['roll']) ?></p>
          <p class="note">এই শিক্ষার্থী <?= esc(t('name')) ?>-এর একজন শিক্ষার্থী হিসেবে যাচাই করা হয়েছে।</p>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">দুঃখিত — এই নম্বরের কোনো পরিচয়পত্র পাওয়া যায়নি। নম্বরটি ঠিক আছে কিনা যাচাই করুন, অথবা বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
