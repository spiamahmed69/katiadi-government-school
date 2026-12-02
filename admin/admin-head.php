<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
$u = current_user();
if (!$u || $u['role'] !== 'admin') { redirect('../login.php?role=admin'); }
$current_page = basename($_SERVER['PHP_SELF']);
$current_table = $_GET['table'] ?? '';
function admin_nav_link($href, $icon, $label, $active = false, $target = '') {
    $t = $target ? ' target="' . esc($target) . '" rel="noopener"' : '';
    echo '<a href="' . esc($href) . '"' . ($active ? ' class="active"' : '') . $t . '>' . ic($icon) . ' ' . esc($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>অ্যাডমিন — <?= esc($admin_title ?? 'ড্যাশবোর্ড') ?> | <?= esc(t('name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=20261202b">
<link rel="icon" href="../assets/img/favicon.png">
</head>
<body>
<div class="admin-wrap">
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="adminSidebar">
  <div class="sidebar-brand">
    <span class="brand-mark"><?= ic('book') ?></span>
    <h2><?= esc(t('name')) ?><span>অ্যাডমিন প্যানেল</span></h2>
  </div>
  <nav>
    <div class="nav-label">প্রধান</div>
    <?php admin_nav_link('index.php', 'dashboard', 'ড্যাশবোর্ড', $current_page === 'index.php'); ?>
    <?php admin_nav_link('texts.php', 'edit', 'সাইটের লেখা', $current_page === 'texts.php'); ?>
    <?php admin_nav_link('settings.php', 'settings', 'সেটিংস', $current_page === 'settings.php'); ?>
    <?php admin_nav_link('users.php', 'lock', 'ব্যবহারকারী', $current_page === 'users.php'); ?>
    <?php admin_nav_link('media.php', 'image', 'মিডিয়া লাইব্রেরি', $current_page === 'media.php'); ?>
    <?php admin_nav_link('imgbb-migrate.php', 'upload', 'ImgBB মাইগ্রেশন', $current_page === 'imgbb-migrate.php'); ?>
    <div class="nav-label">কনটেন্ট</div>
    <?php admin_nav_link('crud.php?table=notices', 'bell', 'নোটিশ', $current_table === 'notices'); ?>
    <?php admin_nav_link('crud.php?table=teachers', 'users', 'শিক্ষক ও কর্মচারী', $current_table === 'teachers'); ?>
    <?php admin_nav_link('crud.php?table=events', 'calendar', 'অনুষ্ঠান', $current_table === 'events'); ?>
    <?php admin_nav_link('crud.php?table=photo_albums', 'image', 'ফটো অ্যালবাম', $current_table === 'photo_albums'); ?>
    <?php admin_nav_link('crud.php?table=photos', 'image', 'ফটো', $current_table === 'photos'); ?>
    <?php admin_nav_link('crud.php?table=videos', 'video', 'ভিডিও', $current_table === 'videos'); ?>
    <?php admin_nav_link('crud.php?table=achievements', 'award', 'অর্জনসমূহ', $current_table === 'achievements'); ?>
    <?php admin_nav_link('crud.php?table=messages', 'quote', 'বাণী', $current_table === 'messages'); ?>
    <div class="nav-label">শিক্ষার্থী ও পরীক্ষা</div>
    <?php admin_nav_link('admissions.php', 'file', 'ভর্তির আবেদন', $current_page === 'admissions.php'); ?>
    <?php admin_nav_link('crud.php?table=students', 'users', 'শিক্ষার্থী', $current_table === 'students'); ?>
    <?php admin_nav_link('crud.php?table=exam_results', 'check', 'পরীক্ষার ফলাফল', $current_table === 'exam_results'); ?>
    <?php admin_nav_link('crud.php?table=admit_cards', 'award', 'অ্যাডমিট কার্ড', $current_table === 'admit_cards'); ?>
    <?php admin_nav_link('crud.php?table=certificates', 'check', 'সনদপত্র', $current_table === 'certificates'); ?>
    <?php admin_nav_link('crud.php?table=fee_records', 'money', 'ফি রেকর্ড', $current_table === 'fee_records'); ?>
    <?php admin_nav_link('crud.php?table=routines', 'calendar', 'ক্লাস রুটিন', $current_table === 'routines'); ?>
    <?php admin_nav_link('crud.php?table=syllabus', 'book', 'পাঠ্যসূচি', $current_table === 'syllabus'); ?>
    <?php admin_nav_link('seating.php', 'grid', 'আসন বিন্যাস', $current_page === 'seating.php'); ?>
    <?php admin_nav_link('corrections.php', 'edit', 'সংশোধন আবেদন', $current_page === 'corrections.php'); ?>
    <?php admin_nav_link('ptm.php', 'calendar', 'অভিভাবক সভা', $current_page === 'ptm.php'); ?>
    <?php admin_nav_link('crud.php?table=diary_entries', 'book', 'স্কুল ডায়েরি', $current_table === 'diary_entries'); ?>
    <div class="nav-label">অন্যান্য</div>
    <?php admin_nav_link('contacts.php', 'mail', 'যোগাযোগ বার্তা', $current_page === 'contacts.php'); ?>
    <?php admin_nav_link('crud.php?table=boards', 'grid', 'শিক্ষা বোর্ড', $current_table === 'boards'); ?>
    <?php admin_nav_link('crud.php?table=hotlines', 'phone', 'জরুরি হটলাইন', $current_table === 'hotlines'); ?>
    <?php admin_nav_link('dispatch.php', 'file', 'ডিসপ্যাচ রেজিস্টার', $current_page === 'dispatch.php'); ?>
    <?php admin_nav_link('annual-report.php', 'trophy', 'বার্ষিক প্রতিবেদন', $current_page === 'annual-report.php'); ?>
    <?php admin_nav_link('crud.php?table=inventory', 'grid', 'ইনভেন্টরি', $current_table === 'inventory'); ?>
    <?php admin_nav_link('crud.php?table=tour_stops', 'image', 'ক্যাম্পাস ভ্রমণ', $current_table === 'tour_stops'); ?>
    <?php admin_nav_link('../index.php', 'home', 'সাইট দেখুন', false, '_blank'); ?>
    <?php admin_nav_link('../logout.php', 'logout', 'লগআউট', false); ?>
  </nav>
  <div class="sidebar-foot">কটিয়াদি সরকারি স্কুল<br>অ্যাডমিন প্যানেল</div>
</aside>
<main class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="icon-btn hamburger" id="sidebarToggle" type="button" aria-label="মেনু খুলুন"><?= ic('menu') ?></button>
      <div>
        <h1><?= esc($admin_title ?? 'ড্যাশবোর্ড') ?></h1>
        <div class="topbar-date"><?= bn_date(date('Y-m-d')) ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <a class="btn ghost small" href="../index.php" target="_blank" rel="noopener"><?= ic('eye') ?> সাইট দেখুন</a>
      <span class="user-chip"><span class="avatar"><?= esc(initials($u['name'])) ?></span><span class="who"><b><?= esc($u['name']) ?></b><span>প্রশাসক</span></span></span>
      <a class="icon-btn" href="../logout.php" title="লগআউট" aria-label="লগআউট"><?= ic('logout') ?></a>
    </div>
  </div>
