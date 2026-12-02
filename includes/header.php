<?php
// Shared header — included by every public page after db.php + functions.php.
// Pages set $page_title / $page_desc / $page_canonical_path / $page_jsonld before including this file.
// All icons are inline SVG — no emoji anywhere.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
track_visit();
$school = t('name');
$title = ($page_title ?? $school) . ' | ' . $school;
$desc = $page_desc ?? t('tagline');
if (!empty($page_canonical_path)) {
    $canon = SITE_URL . $page_canonical_path;
} else {
    $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
    $script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    $rel = $req_path;
    if ($script_dir !== '' && strpos($rel, $script_dir) === 0) $rel = substr($rel, strlen($script_dir));
    if ($rel === '' || $rel === '/index.php') $rel = '/';
    $canon = SITE_URL . $rel;
}
$og_type = $page_og_type ?? 'website';
$hero_img = t('hero_image', 'hero.jpg');
$og_image = (strpos($hero_img, 'http') === 0) ? $hero_img : SITE_URL . '/' . ltrim(public_img_path($hero_img), '/');
$site_jsonld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'EducationalOrganization',
            'name' => $school,
            'alternateName' => t('name_en'),
            'description' => t('tagline'),
            'url' => SITE_URL . '/',
            'logo' => SITE_URL . '/assets/img/favicon.png',
            'telephone' => t('phone'),
            'email' => t('email'),
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'কটিয়াদি, কিশোরগঞ্জ', 'addressCountry' => 'BD'],
        ],
        ['@type' => 'WebSite', 'name' => $school, 'url' => SITE_URL . '/'],
    ],
];
$json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav_active = fn($f) => $cur === $f ? 'active' : '';
$u = current_user();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="google-site-verification" content="rlTg1ajPWlsrGSWtrkSHjOlNdQnqGYuRNqLIZ9ewyKE">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title) ?></title>
<meta name="description" content="<?= esc($desc) ?>">
<link rel="canonical" href="<?= esc($canon) ?>">
<meta property="og:type" content="<?= esc($og_type) ?>">
<meta property="og:site_name" content="<?= esc($school) ?>">
<meta property="og:title" content="<?= esc($title) ?>">
<meta property="og:description" content="<?= esc($desc) ?>">
<meta property="og:url" content="<?= esc($canon) ?>">
<meta property="og:image" content="<?= esc($og_image) ?>">
<meta property="og:locale" content="bn_BD">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= esc($title) ?>">
<meta name="twitter:description" content="<?= esc($desc) ?>">
<meta name="twitter:image" content="<?= esc($og_image) ?>">
<script type="application/ld+json"><?= json_encode($site_jsonld, $json_flags) ?></script>
<?php if (!empty($page_jsonld)): ?><script type="application/ld+json"><?= json_encode($page_jsonld, $json_flags) ?></script><?php endif; ?>
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<link rel="manifest" href="site.webmanifest">
<meta name="theme-color" content="#0B115E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=6">
</head>
<body>
<header class="site-header">
  <div class="topbar">
    <div class="container topbar-in">
      <span class="id-pill"><?= ic('zap', 'ic-xs') ?> EIIN: <?= esc(t('eiin')) ?></span>
      <div class="topbar-right">
        <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', t('phone'))) ?>"><?= ic('phone', 'ic-xs') ?> <?= esc(t('phone')) ?></a>
        <a href="mailto:<?= esc(t('email')) ?>"><?= ic('mail', 'ic-xs') ?> <?= esc(t('email')) ?></a>
        <a href="<?= esc(t('facebook')) ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= ic('facebook', 'ic-xs') ?></a>
        <?php if ($u): ?>
          <a href="<?= $u['role'] === 'admin' ? 'admin/index.php' : ($u['role'] === 'teacher' ? 'teacher-dashboard.php' : 'student-dashboard.php') ?>"><?= ic('user', 'ic-xs') ?> <?= esc($u['name']) ?></a>
          <a href="logout.php">লগআউট</a>
        <?php else: ?>
          <a href="login.php"><?= ic('lock', 'ic-xs') ?> লগইন</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="brandbar">
    <div class="container brand-in">
      <a class="brand" href="index.php">
        <span class="logo-tile">ক</span>
        <span class="brand-text">
          <span class="brand-name"><?= esc($school) ?></span>
          <span class="brand-addr"><?= ic('pin', 'ic-xs') ?> <?= esc(t('address')) ?></span>
        </span>
      </a>
      <button class="hamburger" id="navToggle" aria-label="মেনু" aria-expanded="false"><span class="hamb-ic hamb-menu"><?= ic('menu') ?></span><span class="hamb-ic hamb-close"><?= ic('close') ?></span></button>
    </div>
  </div>
  <nav class="mainnav" id="mainNav">
    <div class="container nav-in">
      <button class="nav-close" id="navClose" type="button" aria-label="মেনু বন্ধ করুন"><?= ic('close', 'ic-sm') ?> মেনু বন্ধ করুন</button>
      <a href="index.php" class="<?= $nav_active('index.php') ?>">হোম</a>
      <a href="about.php" class="<?= $nav_active('about.php') ?>">প্রতিষ্ঠানের ইতিহাস</a>
      <a href="teachers.php" class="<?= $nav_active('teachers.php') ?>">শিক্ষকবৃন্দ</a>
      <a href="admission.php" class="<?= $nav_active('admission.php') ?>">অনলাইন ভর্তি</a>
      <a href="gallery.php" class="<?= $nav_active('gallery.php') ?>">ফটো গ্যালারি</a>
      <a href="videos.php" class="<?= $nav_active('videos.php') ?>">ভিডিও গ্যালারি</a>
      <a href="notice.php" class="<?= $nav_active('notice.php') ?>">নোটিশ</a>
      <div class="nav-drop">
        <button class="nav-drop-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="dropAcademic">একাডেমিক তথ্য <?= ic('chev-down', 'ic-xs') ?></button>
        <div class="nav-drop-menu" id="dropAcademic">
          <a href="admit-card.php">অ্যাডমিট কার্ড</a>
          <a href="exam-results.php">পরীক্ষার ফলাফল</a>
          <a href="certificates.php">সনদপত্র</a>
          <a href="institution-info.php">প্রতিষ্ঠানের তথ্য</a>
          <a href="routine.php">শ্রেণি রুটিন</a>
          <a href="syllabus.php">পাঠ্যসূচি</a>
          <a href="fee-payment.php">ফি প্রদান</a>
          <a href="seating-plan.php">পরীক্ষার আসন বিন্যাস</a>
          <a href="diary.php">স্কুল ডায়েরি</a>
          <a href="campus-tour.php">ক্যাম্পাস ভ্রমণ</a>
          <a href="verify-id.php">পরিচয়পত্র যাচাই</a>
          <a href="result-correction.php">ফলাফল সংশোধন</a>
          <a href="ptm-booking.php">অভিভাবক সভা</a>
        </div>
      </div>
      <a href="contact.php" class="<?= $nav_active('contact.php') ?>">যোগাযোগ</a>
      <div class="nav-search">
        <button class="nav-search-btn" type="button" id="navSearchBtn" aria-label="খুঁজুন" aria-expanded="false"><?= ic('search') ?></button>
        <form class="nav-search-form" id="navSearchForm" action="search.php" method="get" hidden>
          <input type="text" name="q" placeholder="খুঁজুন..." aria-label="খুঁজুন">
          <button type="submit" class="nav-search-go">খুঁজুন</button>
        </form>
      </div>
      <div class="nav-drop">
        <button class="nav-drop-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="dropLogin"><?= $u ? 'আমার অ্যাকাউন্ট' : 'লগইন' ?> <?= ic('chev-down', 'ic-xs') ?></button>
        <div class="nav-drop-menu" id="dropLogin">
          <?php if ($u): ?>
            <a href="<?= $u['role'] === 'admin' ? 'admin/index.php' : ($u['role'] === 'teacher' ? 'teacher-dashboard.php' : 'student-dashboard.php') ?>"><?= ic('dashboard', 'ic-xs') ?> আমার ড্যাশবোর্ড</a>
            <a href="logout.php"><?= ic('logout', 'ic-xs') ?> লগআউট</a>
          <?php endif; ?>
          <a href="login.php?role=admin">অ্যাডমিন লগইন</a>
          <a href="login.php?role=teacher">শিক্ষক লগইন</a>
          <a href="login.php?role=student">শিক্ষার্থী লগইন</a>
        </div>
      </div>
    </div>
  </nav>
</header>
<main>
