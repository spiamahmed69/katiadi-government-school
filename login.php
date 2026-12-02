<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$role = $_GET['role'] ?? 'admin';
if (!in_array($role, ['admin', 'teacher', 'student'], true)) $role = 'admin';
$role_bn = $role === 'admin' ? 'অ্যাডমিন' : ($role === 'teacher' ? 'শিক্ষক' : 'শিক্ষার্থী');
function dash_url($r) { return $r === 'admin' ? 'admin/index.php' : ($r === 'teacher' ? 'teacher-dashboard.php' : 'student-dashboard.php'); }
function role_bn($r) { return $r === 'admin' ? 'অ্যাডমিন' : ($r === 'teacher' ? 'শিক্ষক' : 'শিক্ষার্থী'); }
// অন্য অ্যাকাউন্টে লগইন: আগের সেশন পুরোপুরি ছেড়ে তারপর ফরম দেখাও।
if (isset($_GET['switch'])) {
    logout_user(true);
    redirect('login.php?role=' . $role);
}
$u = current_user();
$err = '';
$logged_out = isset($_GET['logged_out']);
if (!$u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $logged = login_user($_POST['identity'] ?? '', $_POST['password'] ?? '');
    if ($logged && $logged['role'] === $role) {
        redirect(dash_url($role));
    } elseif ($logged) {
        logout_user();
        $err = 'এই অ্যাকাউন্টটি ' . $role_bn . ' লগইনের জন্য নয়। সঠিক লগইন পাতা ব্যবহার করুন।';
    } else {
        $err = 'ইমেইল/মোবাইল বা পাসওয়ার্ড ভুল হয়েছে।';
    }
}
$page_title = $role === 'admin' ? t('login.admin_title') : ($role === 'teacher' ? t('login.teacher_title') : t('login.student_title'));
$page_desc = 'লগইন করে ড্যাশবোর্ডে প্রবেশ করুন।';
$page_canonical_path = '/login.php?role=' . $role;
require_once __DIR__ . '/includes/header.php';
page_head($page_title, 'ইমেইল বা মোবাইল নম্বর ও পাসওয়ার্ড দিয়ে লগইন করুন');
?>
<section class="section"><div class="container" style="max-width:480px">
  <?php if ($logged_out): ?><div class="alert success">সফলভাবে লগআউট হয়েছে।</div><?php endif; ?>
  <?php if ($u): ?>
    <div class="form-card" style="text-align:center">
      <p style="font-size:17px;font-weight:600;margin-bottom:6px">আপনি <b><?= esc($u['name']) ?></b> হিসেবে লগইন করা আছেন (<?= role_bn($u['role']) ?>)</p>
      <p class="note">অন্য অ্যাকাউন্টে লগইন করতে হলে আগে বর্তমান অ্যাকাউন্ট থেকে লগআউট করতে হবে।</p>
      <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px">
        <a class="btn btn-block" href="<?= dash_url($u['role']) ?>"><?= ic('dashboard', 'ic-xs') ?> আমার ড্যাশবোর্ড</a>
        <a class="btn btn-outline btn-block" href="logout.php"><?= ic('logout', 'ic-xs') ?> লগআউট করুন</a>
        <a class="btn btn-gold btn-block" href="login.php?role=<?= $role ?>&amp;switch=1"><?= ic('user', 'ic-xs') ?> অন্য অ্যাকাউন্টে লগইন করুন (<?= $role_bn ?>)</a>
      </div>
    </div>
  <?php else: ?>
    <?php if ($err): ?><div class="alert error"><?= esc($err) ?></div><?php endif; ?>
    <form class="form-card" method="post">
      <div class="field" style="margin-bottom:14px"><label>ইমেইল বা মোবাইল নম্বর</label><input type="text" name="identity" placeholder="ইমেইল বা 01XXXXXXXXX" required></div>
      <div class="field" style="margin-bottom:14px"><label>পাসওয়ার্ড</label><input type="password" name="password" required></div>
      <button class="btn btn-block" type="submit"><?= ic('lock', 'ic-xs') ?> লগইন করুন</button>
    </form>
  <?php endif; ?>
  <p class="note" style="text-align:center">ডেমো অ্যাকাউন্ট — অ্যাডমিন: admin@katiadischool.local / change-me | শিক্ষক: teacher@katiadischool.local / demo123 | শিক্ষার্থী: student@katiadischool.local / demo123</p>
  <div class="center" style="margin-top:14px">
    <a class="pill" href="login.php?role=admin">অ্যাডমিন</a>
    <a class="pill" href="login.php?role=teacher">শিক্ষক</a>
    <a class="pill" href="login.php?role=student">শিক্ষার্থী</a>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
