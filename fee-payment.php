<?php
$page_title = 'ফি প্রদান';
$page_desc = 'বিদ্যালয়ের ফি অনলাইনে প্রদান করুন।';
$page_canonical_path = '/fee-payment.php';
require_once __DIR__ . '/includes/header.php';
$fees = []; $searched = false; $paid = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['txn_id'])) {
        save_contact(trim($_POST['payer_name'] ?? 'অজানা'), trim($_POST['payer_email'] ?? ''), trim($_POST['payer_phone'] ?? ''), 'ফি প্রদান — লেনদেন আইডি: ' . trim($_POST['txn_id']), 'মাধ্যম: ' . ($_POST['method'] ?? '') . ' | শ্রেণি: ' . ($_POST['class'] ?? '') . ' | রোল: ' . ($_POST['roll'] ?? ''));
        $paid = true;
        flash('success', 'আপনার ফি প্রদানের তথ্য জমা হয়েছে। যাচাই শেষে জানানো হবে।');
    } else {
        $searched = true;
        $fees = find_fee($_POST['class'] ?? '', $_POST['section'] ?? '', trim($_POST['roll'] ?? ''));
    }
}
page_head('ফি প্রদান', 'শ্রেণি, শাখা ও রোল দিয়ে বকেয়া ফি খুঁজুন');
?>
<section class="section"><div class="container">
  <?php show_flash(); ?>
  <form class="form-card" method="post" style="max-width:560px">
    <div class="form-grid">
      <div class="field"><label>শ্রেণি</label>
        <select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>">শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>শাখা</label>
        <select name="section"><option>ক</option><option>খ</option></select>
      </div>
      <div class="field full"><label>রোল / আইডি</label><input type="text" name="roll" placeholder="যেমন: ১" value="<?= old('roll') ?>"></div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit" style="background:var(--red)"><?= ic('search') ?> বকেয়া খুঁজুন</button></div>
  </form>
  <?php if ($searched): ?>
  <div class="lookup-result">
    <?php if ($fees): $total_due = 0; foreach ($fees as $f) $total_due += (int)$f['due']; ?>
    <div class="result-card">
      <h3><?= ic('file') ?> বকেয়া ফি</h3>
      <table class="tbl">
        <tr><th>মাস</th><th>মোট ফি</th><th>বকেয়া</th><th>অবস্থা</th></tr>
        <?php foreach ($fees as $f): ?>
        <tr><td><?= esc($f['month']) ?></td><td>৳<?= bn($f['amount']) ?></td><td>৳<?= bn($f['due']) ?></td><td><?= $f['status'] === 'paid' ? 'পরিশোধিত' : 'বকেয়া' ?></td></tr>
        <?php endforeach; ?>
        <tr class="total"><td>মোট বকেয়া</td><td colspan="3">৳<?= bn($total_due) ?></td></tr>
      </table>
      <h3 style="margin-top:22px">ফি প্রদানের নির্দেশনা</h3>
      <p style="color:var(--muted)">বিকাশ বা নগদে টাকা পাঠিয়ে নিচের ফরমে লেনদেন আইডি জমা দিন। নম্বরটি অ্যাডমিন প্যানেল থেকে হালনাগাদ করা হয় — বর্তমানে বিদ্যালয়ের ফোন নম্বরে যোগাযোগ করুন: <b><?= esc(t('phone')) ?></b></p>
      <form method="post" style="margin-top:14px">
        <div class="form-grid">
          <div class="field"><label>আপনার নাম</label><input type="text" name="payer_name" required></div>
          <div class="field"><label>মোবাইল</label><input type="tel" name="payer_phone" required></div>
          <div class="field"><label>ইমেইল</label><input type="email" name="payer_email"></div>
          <div class="field"><label>মাধ্যম</label><select name="method"><option>বিকাশ</option><option>নগদ</option><option>রকেট</option></select></div>
          <div class="field"><label>শ্রেণি</label><input type="text" name="class" value="<?= esc($_POST['class'] ?? '') ?>"></div>
          <div class="field"><label>রোল</label><input type="text" name="roll" value="<?= esc($_POST['roll'] ?? '') ?>"></div>
          <div class="field full"><label>লেনদেন আইডি (Transaction ID)</label><input type="text" name="txn_id" placeholder="যেমন: 9HX7K2LMNP" required></div>
        </div>
        <div style="margin-top:14px"><button class="btn btn-block" type="submit">লেনদেন আইডি জমা দিন</button></div>
      </form>
    </div>
    <?php else: ?>
    <div class="result-card" style="text-align:center"><p class="empty">দুঃখিত — এই তথ্যের সাথে মিলে এমন কোনো ফি রেকর্ড পাওয়া যায়নি। শ্রেণি, শাখা ও রোল ঠিক আছে কিনা যাচাই করুন, অথবা বিদ্যালয় অফিসে যোগাযোগ করুন।</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
