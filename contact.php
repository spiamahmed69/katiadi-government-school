<?php
$page_title = 'যোগাযোগ';
$page_desc = 'কটিয়াদি সরকারি স্কুলের সাথে যোগাযোগ করুন।';
$page_canonical_path = '/contact.php';
require_once __DIR__ . '/includes/header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'সেশন মেয়াদ শেষ হয়েছে — আবার চেষ্টা করুন।'); }
    elseif (trim($_POST['name'] ?? '') === '' || trim($_POST['email'] ?? '') === '' || trim($_POST['message'] ?? '') === '') { flash('error', 'নাম, ইমেইল ও বার্তা পূরণ করুন।'); }
    else {
        save_contact(trim($_POST['name']), trim($_POST['email']), trim($_POST['phone'] ?? ''), trim($_POST['subject'] ?? ''), trim($_POST['message']));
        flash('success', 'আপনার বার্তা পাঠানো হয়েছে। শীঘ্রই যোগাযোগ করা হবে।');
    }
}
page_head('যোগাযোগ করুন', 'যেকোনো তথ্য বা সহায়তার জন্য বার্তা পাঠান');
?>
<section class="section"><div class="container">
  <?php show_flash(); ?>
  <div class="two-col">
    <form class="form-card" method="post" style="margin:0">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="form-grid">
        <div class="field"><label>নাম <i>*</i></label><input type="text" name="name" value="<?= old('name') ?>" required></div>
        <div class="field"><label>ইমেইল <i>*</i></label><input type="email" name="email" value="<?= old('email') ?>" required></div>
        <div class="field"><label>ফোন</label><input type="tel" name="phone" value="<?= old('phone') ?>"></div>
        <div class="field"><label>বিষয়</label><input type="text" name="subject" value="<?= old('subject') ?>"></div>
        <div class="field full"><label>বার্তা <i>*</i></label><textarea name="message" rows="5" required><?= old('message') ?></textarea></div>
      </div>
      <div style="margin-top:16px"><button class="btn btn-block" type="submit">পাঠান</button></div>
    </form>
    <div class="card"><div class="card-pad">
      <h3 style="margin-bottom:12px">যোগাযোগের তথ্য</h3>
      <div class="contact-row"><?= ic('pin') ?><div><b><?= esc(t('contact.address_label')) ?></b><?= esc(t('address')) ?></div></div>
      <div class="contact-row"><?= ic('phone') ?><div><b><?= esc(t('contact.phone_label')) ?></b><?= esc(t('phone')) ?></div></div>
      <div class="contact-row"><?= ic('mail') ?><div><b><?= esc(t('contact.email_label')) ?></b><?= esc(t('email')) ?></div></div>
      <div class="contact-row"><?= ic('zap') ?><div><b>EIIN</b><?= esc(t('eiin')) ?></div></div>
      <div class="contact-row"><?= ic('clock') ?><div><b>অফিস সময়</b>শনি — বৃহস্পতিবার, সকাল ৯টা — বিকেল ৪টা</div></div>
    </div></div>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
