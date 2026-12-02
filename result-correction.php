<?php
$page_title = 'ফলাফল সংশোধনের আবেদন';
$page_desc = 'ফলাফলে ভুল থাকলে সংশোধনের আবেদন করুন ও অবস্থা দেখুন।';
$page_canonical_path = '/result-correction.php';
require_once __DIR__ . '/includes/header.php';
$msg = ''; $msg_type = 'success'; $new_code = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'apply') {
    if (!csrf_check()) { $msg = 'সেশন মেয়াদ শেষ হয়েছে — আবার চেষ্টা করুন।'; $msg_type = 'error'; }
    else {
        $code = correction_submit($_POST);
        if ($code) { $new_code = $code; $msg = 'আবেদন জমা হয়েছে।'; }
        else { $msg = 'আবেদন জমা হয়নি — সব তথ্য ঠিকভাবে দিন।'; $msg_type = 'error'; }
    }
}
$track = trim($_GET['code'] ?? '');
$tracked = $track !== '' ? correction_get_by_code($track) : null;
page_head('ফলাফল সংশোধনের আবেদন', 'ফলাফলে কোনো ভুল থাকলে আবেদন করুন — ট্র্যাকিং কোড দিয়ে অবস্থা দেখতে পারবেন');
?>
<section class="section"><div class="container">
  <?php if ($msg): ?><div class="alert <?= esc($msg_type) ?>"><?= esc($msg) ?></div><?php endif; ?>
  <?php if ($new_code): ?>
  <div class="result-card" style="margin-bottom:20px">
    <h3><?= ic('check') ?> আপনার ট্র্যাকিং কোড</h3>
    <p style="font-size:24px;font-weight:700;color:var(--navy)"><?= esc($new_code) ?></p>
    <p class="note">এই কোডটি সংরক্ষণ করুন — এটি দিয়ে আবেদনের অবস্থা দেখতে পারবেন।</p>
  </div>
  <?php endif; ?>
  <div class="two-col">
    <form class="form-card" method="post">
      <input type="hidden" name="form" value="apply">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <h3 style="margin-bottom:12px">নতুন আবেদন</h3>
      <div class="form-grid">
        <div class="field"><label>পরীক্ষা</label><select name="exam"><option>বার্ষিক পরীক্ষা</option><option>১ম সাময়িক পরীক্ষা</option><option>২য় সাময়িক পরীক্ষা</option></select></div>
        <div class="field"><label>শিক্ষাবর্ষ</label><select name="year"><option>2026</option><option>2025</option></select></div>
        <div class="field"><label>শ্রেণি</label><select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>">শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>শাখা</label><select name="section"><option>ক</option><option>খ</option></select></div>
        <div class="field"><label>রোল নম্বর</label><input type="text" name="roll" placeholder="যেমন: ১" required></div>
        <div class="field"><label>বিষয়</label><input type="text" name="subject" placeholder="যেমন: গণিত" required></div>
        <div class="field full"><label>সমস্যার বিবরণ</label><textarea name="problem" placeholder="কী ভুল হয়েছে, বিস্তারিত লিখুন" required></textarea></div>
      </div>
      <div style="margin-top:16px"><button class="btn btn-block" type="submit">আবেদন জমা দিন</button></div>
    </form>
    <form class="form-card" method="get">
      <h3 style="margin-bottom:12px">আবেদনের অবস্থা দেখুন</h3>
      <div class="form-grid">
        <div class="field full"><label>ট্র্যাকিং কোড</label><input type="text" name="code" placeholder="KGS-CR-XXXXXX" value="<?= esc($track) ?>" required></div>
      </div>
      <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> অবস্থা দেখুন</button></div>
      <?php if ($track !== ''): ?>
        <?php if ($tracked): ?>
        <div class="lookup-result"><div class="result-card">
          <p>অবস্থা:
            <?php if ($tracked['status'] === 'approved'): ?><span class="pill-ok">অনুমোদিত</span>
            <?php elseif ($tracked['status'] === 'rejected'): ?><span class="pill-due">বাতিল</span>
            <?php else: ?><span class="pill-info">অপেক্ষমাণ</span><?php endif; ?>
          </p>
          <table class="tbl">
            <tr><th>পরীক্ষা</th><td><?= esc($tracked['exam']) ?> <?= bn($tracked['year']) ?></td></tr>
            <tr><th>বিষয়</th><td><?= esc($tracked['subject']) ?></td></tr>
            <tr><th>সমস্যা</th><td><?= esc($tracked['problem']) ?></td></tr>
            <?php if (!empty($tracked['note'])): ?><tr><th>অফিসের মন্তব্য</th><td><?= esc($tracked['note']) ?></td></tr><?php endif; ?>
          </table>
        </div></div>
        <?php else: ?><p class="empty" style="margin-top:14px">এই কোডের কোনো আবেদন পাওয়া যায়নি।</p><?php endif; ?>
      <?php endif; ?>
    </form>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
