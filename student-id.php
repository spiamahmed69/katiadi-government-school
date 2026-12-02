<?php
$page_title = 'ডিজিটাল পরিচয়পত্র';
$page_desc = 'শিক্ষার্থীর QR পরিচয়পত্র দেখুন ও প্রিন্ট করুন।';
$page_canonical_path = '/student-id.php';
require_once __DIR__ . '/includes/header.php';
$u = current_user();
if (!$u || $u['role'] !== 'student') { redirect('login.php?role=student'); }
$my = $u['student_id'] ? get_student($u['student_id']) : null;
$code = $my ? student_code($my) : '';
$verify_url = $code ? verify_url_for($code) : '';
/* QR সার্ভার-সাইড PNG হিসেবে বানানো হয় (includes/qr.php) — ব্রাউজারের
   JS/SVG-এর উপর নির্ভর করে না, তাই JS বন্ধ থাকলেও QR দেখাবে। */
require_once __DIR__ . '/includes/qr.php';
$qr_src = ($code && $verify_url) ? qr_img_src($code, $verify_url) : '';
page_head('ডিজিটাল পরিচয়পত্র', 'আপনার পরিচয়পত্রটি প্রিন্ট করে সংরক্ষণ করুন');
?>
<section class="section"><div class="container">
  <?php if ($my && $code): ?>
  <div class="print-area">
    <div class="id-card">
      <div class="id-card-head">
        <span class="logo-tile">ক</span>
        <div><b><?= esc(t('name')) ?></b><span><?= esc(t('address')) ?> &nbsp;|&nbsp; EIIN: <?= esc(t('eiin')) ?></span></div>
      </div>
      <div class="id-card-body">
        <div class="id-photo"><?= esc(initials($my['name'])) ?></div>
        <div class="id-info">
          <h2><?= esc($my['name']) ?></h2>
          <table class="tbl">
            <tr><th>পরিচয়পত্র নম্বর</th><td><b><?= esc($code) ?></b></td></tr>
            <tr><th>শ্রেণি / শাখা / রোল</th><td><?= bn($my['class']) ?> / <?= esc($my['section']) ?> / <?= bn($my['roll']) ?></td></tr>
            <tr><th>রেজিস্ট্রেশন নম্বর</th><td><?= esc($my['register_no'] ?? '—') ?></td></tr>
            <tr><th>অভিভাবক</th><td><?= esc($my['guardian_name'] ?? '—') ?></td></tr>
          </table>
        </div>
        <div class="id-qr">
          <div class="qr-box">
            <?php if ($qr_src): ?>
            <img class="qr-img" src="<?= esc($qr_src) ?>" width="140" height="140" alt="QR কোড — সত্যতা যাচাই">
            <?php else: ?>
            <p class="empty">QR কোড তৈরি করা যায়নি।</p>
            <?php endif; ?>
          </div>
          <p class="note">QR স্ক্যান করে সত্যতা যাচাই করুন</p>
        </div>
      </div>
      <div class="id-card-foot"><span>প্রধান শিক্ষকের স্বাক্ষর</span><span>এই কার্ডটি বিদ্যালয়ের সম্পত্তি</span></div>
    </div>
  </div>
  <div class="no-print" style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap">
    <button class="btn btn-gold" type="button" onclick="window.print()"><?= ic('download', 'ic-xs') ?> প্রিন্ট করুন</button>
    <a class="btn" href="verify-id.php?code=<?= esc(rawurlencode($code)) ?>">যাচাই পেজ দেখুন</a>
    <a class="btn" href="student-dashboard.php">ড্যাশবোর্ডে ফিরুন</a>
  </div>
  <?php else: ?>
  <div class="card"><div class="card-pad"><p class="empty">আপনার শিক্ষার্থী প্রোফাইল পাওয়া যায়নি — বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div></div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
