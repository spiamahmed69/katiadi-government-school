<?php
$page_title = 'অনলাইন ভর্তি';
$page_desc = 'কটিয়াদি সরকারি স্কুলে অনলাইনে ভর্তির আবেদন করুন।';
$page_canonical_path = '/admission.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/imgbb.php';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'সেশন মেয়াদ শেষ হয়েছে — আবার চেষ্টা করুন।'); }
    else {
        $req = ['student_first', 'student_last', 'class', 'mobile', 'father_name', 'mother_name'];
        $missing = false;
        foreach ($req as $r) if (trim($_POST[$r] ?? '') === '') $missing = true;
        if ($missing) { flash('error', 'তারকা (*) চিহ্নিত তথ্যগুলো পূরণ করুন।'); }
        elseif (empty($_POST['terms'])) { flash('error', 'শর্তাবলি মেনে নিতে হবে।'); }
        else {
            $d = [];
            foreach (['student_first','student_last','class','admission_date','gender','dob','blood_group','mobile','email','religion','present_address','permanent_address','city','prev_school','prev_qualification','remarks','father_name','mother_name'] as $k) $d[$k] = trim($_POST[$k] ?? '');
            $d['photo'] = handle_image_upload('photo', '', '');
            $d['document'] = store_upload_file('document', true); // PDF/ছবি — ImgBB-তে যায় না, সার্ভারেই থাকে
            save_admission($d);
            $done = true;
            flash('success', 'আপনার ভর্তির আবেদন জমা হয়েছে। যাচাই শেষে ফোনে জানানো হবে।');
        }
    }
}
page_head('অনলাইন ভর্তি ফরম', 'নতুন শিক্ষাবর্ষে ভর্তির জন্য আবেদন করুন');
?>
<section class="section"><div class="container">
  <?php show_flash(); ?>
  <?php if ($done): ?>
    <div class="result-card" style="text-align:center">
      <h3><?= ic('check') ?> আবেদন জমা হয়েছে</h3>
      <p>আপনার আবেদনটি সফলভাবে জমা হয়েছে। কর্তৃপক্ষ যাচাই করে আপনার মোবাইল নম্বরে জানাবেন।</p>
      <a class="btn" href="index.php">হোমে ফিরুন</a>
    </div>
  <?php else: ?>
  <p class="note">অনুগ্রহ করে সঠিক তথ্য দিয়ে ফরমটি পূরণ করুন। ভুল তথ্য দিলে আবেদন বাতিল হতে পারে।</p>
  <form class="form-card" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div style="text-align:center;margin-bottom:16px"><span class="pill green">নতুন ভর্তি</span></div>
    <div class="form-sec">
      <h3><?= ic('cap') ?> শিক্ষাগত তথ্য</h3>
      <div class="form-grid">
        <div class="field"><label>বিদ্যালয়ের নাম</label><input type="text" value="<?= esc(t('name')) ?>" readonly></div>
        <div class="field"><label>শ্রেণি <i>*</i></label>
          <select name="class" required>
            <option value="">শ্রেণি নির্বাচন করুন</option>
            <?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= old('class') === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>ভর্তির তারিখ</label><input type="date" name="admission_date" value="<?= old('admission_date', date('Y-m-d')) ?>"></div>
      </div>
    </div>
    <div class="form-sec">
      <h3><?= ic('user') ?> শিক্ষার্থীর তথ্য</h3>
      <div class="form-grid">
        <div class="field"><label>নামের প্রথমাংশ <i>*</i></label><input type="text" name="student_first" value="<?= old('student_first') ?>" required></div>
        <div class="field"><label>নামের শেষাংশ <i>*</i></label><input type="text" name="student_last" value="<?= old('student_last') ?>" required></div>
        <div class="field"><label>লিঙ্গ</label><select name="gender"><option>ছেলে</option><option>মেয়ে</option></select></div>
        <div class="field"><label>জন্ম তারিখ</label><input type="date" name="dob" value="<?= old('dob') ?>"></div>
        <div class="field"><label>রক্তের গ্রুপ</label><select name="blood_group"><option value="">নির্বাচন করুন</option><?php foreach (['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg): ?><option><?= $bg ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>মোবাইল <i>*</i></label><input type="tel" name="mobile" value="<?= old('mobile') ?>" placeholder="01XXXXXXXXX" required></div>
        <div class="field"><label>ইমেইল</label><input type="email" name="email" value="<?= old('email') ?>"></div>
        <div class="field"><label>ধর্ম</label><input type="text" name="religion" value="<?= old('religion') ?>"></div>
        <div class="field full"><label>বর্তমান ঠিকানা</label><textarea name="present_address" rows="2"><?= old('present_address') ?></textarea></div>
        <div class="field full"><label>স্থায়ী ঠিকানা</label><textarea name="permanent_address" rows="2"><?= old('permanent_address') ?></textarea></div>
        <div class="field"><label>শহর</label><input type="text" name="city" value="<?= old('city', 'কটিয়াদি') ?>"></div>
      </div>
    </div>
    <div class="form-sec">
      <h3><?= ic('book') ?> পূর্ববর্তী বিদ্যালয়ের তথ্য</h3>
      <div class="form-grid">
        <div class="field"><label>পূর্ববর্তী বিদ্যালয়ের নাম</label><input type="text" name="prev_school" value="<?= old('prev_school') ?>"></div>
        <div class="field"><label>সর্বশেষ যোগ্যতা</label><input type="text" name="prev_qualification" value="<?= old('prev_qualification') ?>"></div>
        <div class="field full"><label>মন্তব্য</label><textarea name="remarks" rows="2"><?= old('remarks') ?></textarea></div>
      </div>
    </div>
    <div class="form-sec">
      <h3><?= ic('users') ?> অভিভাবকের তথ্য</h3>
      <div class="form-grid">
        <div class="field"><label>পিতার নাম <i>*</i></label><input type="text" name="father_name" value="<?= old('father_name') ?>" required></div>
        <div class="field"><label>মাতার নাম <i>*</i></label><input type="text" name="mother_name" value="<?= old('mother_name') ?>" required></div>
      </div>
    </div>
    <div class="form-sec">
      <h3><?= ic('upload') ?> কাগজপত্র আপলোড</h3>
      <div class="form-grid">
        <div class="field"><label>শিক্ষার্থীর ছবি</label><input type="file" name="photo" accept="image/*"><p class="hint">ঐচ্ছিক — পাসপোর্ট সাইজ ছবি।</p></div>
        <div class="field"><label>প্রয়োজনীয় কাগজপত্র</label><input type="file" name="document" accept="image/*,.pdf"><p class="hint">ঐচ্ছিক — জন্ম নিবন্ধন / পূর্ববর্তী শ্রেণির সনদ।</p></div>
      </div>
    </div>
    <div class="form-sec">
      <h3><?= ic('info') ?> শর্তাবলি</h3>
      <p style="color:var(--muted);font-size:14.5px">আবেদনপত্রে দেওয়া সব তথ্য সঠিক বলে ঘোষণা করছি। ভুল তথ্য পাওয়া গেলে ভর্তি বাতিল হতে পারে।</p>
      <label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-weight:600"><input type="checkbox" name="terms" value="1" style="width:auto"> আমি শর্তাবলি মেনে নিচ্ছি</label>
    </div>
    <button class="btn btn-block" type="submit" style="background:var(--green)">জমা দিন</button>
  </form>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
