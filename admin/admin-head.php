<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
$u = current_user();
if (!$u || $u['role'] !== 'admin') { redirect('../login.php?role=admin'); }
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>অ্যাডমিন — <?= esc($admin_title ?? 'ড্যাশবোর্ড') ?> | <?= esc(t('name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="icon" href="../assets/img/favicon.png">
</head>
<body>
<div class="admin-wrap">
<aside class="sidebar">
  <h2><?= ic('book') ?> <?= esc(t('name')) ?><br><span>অ্যাডমিন প্যানেল</span></h2>
  <nav>
    <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>"><?= ic('grid') ?> ড্যাশবোর্ড</a>
    <a href="texts.php" class="<?= $current_page === 'texts.php' ? 'active' : '' ?>"><?= ic('edit') ?> সাইটের লেখা (Site Content)</a>
    <a href="crud.php?table=notices" class="<?= ($_GET['table'] ?? '') === 'notices' ? 'active' : '' ?>"><?= ic('bell') ?> নোটিশ</a>
    <a href="crud.php?table=teachers" class="<?= ($_GET['table'] ?? '') === 'teachers' ? 'active' : '' ?>"><?= ic('users') ?> শিক্ষক ও কর্মচারী</a>
    <a href="crud.php?table=events" class="<?= ($_GET['table'] ?? '') === 'events' ? 'active' : '' ?>"><?= ic('calendar') ?> অনুষ্ঠান</a>
    <a href="crud.php?table=photo_albums" class="<?= ($_GET['table'] ?? '') === 'photo_albums' ? 'active' : '' ?>"><?= ic('image') ?> ফটো অ্যালবাম</a>
    <a href="crud.php?table=photos" class="<?= ($_GET['table'] ?? '') === 'photos' ? 'active' : '' ?>"><?= ic('image') ?> ফটো</a>
    <a href="crud.php?table=videos" class="<?= ($_GET['table'] ?? '') === 'videos' ? 'active' : '' ?>"><?= ic('video') ?> ভিডিও</a>
    <a href="crud.php?table=achievements" class="<?= ($_GET['table'] ?? '') === 'achievements' ? 'active' : '' ?>"><?= ic('award') ?> অর্জনসমূহ</a>
    <a href="crud.php?table=messages" class="<?= ($_GET['table'] ?? '') === 'messages' ? 'active' : '' ?>"><?= ic('quote') ?> বাণী</a>
    <a href="admissions.php" class="<?= $current_page === 'admissions.php' ? 'active' : '' ?>"><?= ic('file') ?> ভর্তির আবেদন</a>
    <a href="contacts.php" class="<?= $current_page === 'contacts.php' ? 'active' : '' ?>"><?= ic('mail') ?> যোগাযোগ বার্তা</a>
    <a href="crud.php?table=students" class="<?= ($_GET['table'] ?? '') === 'students' ? 'active' : '' ?>"><?= ic('users') ?> শিক্ষার্থী</a>
    <a href="crud.php?table=exam_results" class="<?= ($_GET['table'] ?? '') === 'exam_results' ? 'active' : '' ?>"><?= ic('check') ?> পরীক্ষার ফলাফল</a>
    <a href="crud.php?table=admit_cards" class="<?= ($_GET['table'] ?? '') === 'admit_cards' ? 'active' : '' ?>"><?= ic('award') ?> অ্যাডমিট কার্ড</a>
    <a href="crud.php?table=certificates" class="<?= ($_GET['table'] ?? '') === 'certificates' ? 'active' : '' ?>"><?= ic('check') ?> সনদপত্র</a>
    <a href="crud.php?table=fee_records" class="<?= ($_GET['table'] ?? '') === 'fee_records' ? 'active' : '' ?>"><?= ic('money') ?> ফি রেকর্ড</a>
    <a href="crud.php?table=routines" class="<?= ($_GET['table'] ?? '') === 'routines' ? 'active' : '' ?>"><?= ic('calendar') ?> ক্লাস রুটিন</a>
    <a href="crud.php?table=syllabus" class="<?= ($_GET['table'] ?? '') === 'syllabus' ? 'active' : '' ?>"><?= ic('book') ?> পাঠ্যসূচি</a>
    <a href="crud.php?table=boards" class="<?= ($_GET['table'] ?? '') === 'boards' ? 'active' : '' ?>"><?= ic('grid') ?> শিক্ষা বোর্ড</a>
    <a href="crud.php?table=hotlines" class="<?= ($_GET['table'] ?? '') === 'hotlines' ? 'active' : '' ?>"><?= ic('phone') ?> জরুরি হটলাইন</a>
    <a href="media.php" class="<?= $current_page === 'media.php' ? 'active' : '' ?>"><?= ic('image') ?> মিডিয়া লাইব্রেরি</a>
    <a href="imgbb-migrate.php" class="<?= $current_page === 'imgbb-migrate.php' ? 'active' : '' ?>"><?= ic('upload') ?> ImgBB মাইগ্রেশন</a>
    <a href="users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>"><?= ic('lock') ?> ব্যবহারকারী</a>
    <a href="settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>"><?= ic('edit') ?> সেটিংস</a>
    <a href="seating.php" class="<?= $current_page === 'seating.php' ? 'active' : '' ?>"><?= ic('grid') ?> আসন বিন্যাস</a>
    <a href="corrections.php" class="<?= $current_page === 'corrections.php' ? 'active' : '' ?>"><?= ic('edit') ?> সংশোধন আবেদন</a>
    <a href="ptm.php" class="<?= $current_page === 'ptm.php' ? 'active' : '' ?>"><?= ic('calendar') ?> অভিভাবক সভা</a>
    <a href="dispatch.php" class="<?= $current_page === 'dispatch.php' ? 'active' : '' ?>"><?= ic('file') ?> ডিসপ্যাচ রেজিস্টার</a>
    <a href="annual-report.php" class="<?= $current_page === 'annual-report.php' ? 'active' : '' ?>"><?= ic('trophy') ?> বার্ষিক প্রতিবেদন</a>
    <a href="crud.php?table=inventory" class="<?= ($_GET['table'] ?? '') === 'inventory' ? 'active' : '' ?>"><?= ic('grid') ?> ইনভেন্টরি</a>
    <a href="crud.php?table=tour_stops" class="<?= ($_GET['table'] ?? '') === 'tour_stops' ? 'active' : '' ?>"><?= ic('image') ?> ক্যাম্পাস ভ্রমণ</a>
    <a href="crud.php?table=diary_entries" class="<?= ($_GET['table'] ?? '') === 'diary_entries' ? 'active' : '' ?>"><?= ic('book') ?> স্কুল ডায়েরি</a>
    <a href="../index.php" target="_blank"><?= ic('home') ?> সাইট দেখুন</a>
    <a href="../logout.php"><?= ic('logout') ?> লগআউট</a>
  </nav>
</aside>
<main class="main">
  <div class="topbar">
    <h1><?= esc($admin_title ?? 'ড্যাশবোর্ড') ?></h1>
    <span><?= esc($u['name']) ?> (অ্যাডমিন) &nbsp;|&nbsp; <a href="../logout.php">লগআউট</a></span>
  </div>
