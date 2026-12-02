<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$page_title = 'ডেভেলপার — SP Siam Ahmed';
$page_desc = 'এই ওয়েবসাইটটি তৈরি করেছেন SP Siam Ahmed — Full Stack Web Developer, CEO Nlith Agency।';
$page_canonical_path = '/developer.php';
$page_jsonld = ['@context' => 'https://schema.org', '@type' => 'Person', 'name' => 'SP Siam Ahmed', 'jobTitle' => 'Full Stack Web Developer', 'url' => SITE_URL . '/developer.php'];
require_once __DIR__ . '/includes/header.php';
page_head('ডেভেলপার', 'এই ওয়েবসাইটটি যিনি তৈরি করেছেন');
?>
<section class="section"><div class="container">
  <div class="dev-card">
    <span class="mono">সি</span>
    <h2>SP Siam Ahmed</h2>
    <p class="role">Full Stack Web Developer</p>
    <p>CEO, Nlith Agency</p>
    <p>এই ওয়েবসাইটটি তৈরি করেছেন SP Siam Ahmed — একজন ফুল স্ট্যাক ওয়েব ডেভেলপার। তিনি আধুনিক, দ্রুতগতির ও ব্যবহারবান্ধব ওয়েবসাইট তৈরি করেন।</p>
    <div class="dev-links">
      <a class="btn" href="index.php">সাইটে ফিরুন</a>
      <a class="btn btn-outline" href="contact.php">যোগাযোগ করুন</a>
    </div>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
