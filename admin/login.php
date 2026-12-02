<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
$u = current_user();
if ($u && $u['role'] === 'admin') { redirect('index.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logged = login_user($_POST['identity'] ?? '', $_POST['password'] ?? '');
    if ($logged && $logged['role'] === 'admin') { redirect('index.php'); }
    $err = 'ইমেইল বা পাসওয়ার্ড ভুল হয়েছে।';
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>অ্যাডমিন লগইন | <?= esc(t('name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="login-box">
  <h1>অ্যাডমিন লগইন</h1>
  <p><?= esc(t('name')) ?> — অ্যাডমিন প্যানেল</p>
  <?php if ($err): ?><div class="alert error"><?= esc($err) ?></div><?php endif; ?>
  <form method="post">
    <label>ইমেইল</label>
    <input type="email" name="identity" placeholder="admin@katiadischool.local" required>
    <label>পাসওয়ার্ড</label>
    <input type="password" name="password" required>
    <button class="btn gold" type="submit" style="width:100%">লগইন করুন</button>
  </form>
  <p style="margin-top:16px;font-size:13px">ডেমো অ্যাকাউন্ট: admin@katiadischool.local / change-me</p>
  <p style="margin-top:8px"><a href="../index.php">← সাইটে ফিরুন</a></p>
</div>
</body>
</html>
