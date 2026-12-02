<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$n = get_notice($id);
if (!$n) { http_response_code(404); $page_title = 'নোটিশ পাওয়া যায়নি'; require_once __DIR__ . '/includes/header.php'; page_head('নোটিশ পাওয়া যায়নি', 'দুঃখিত, এই নোটিশটি খুঁজে পাওয়া যায়নি।'); echo '<section class="section"><div class="container" style="text-align:center"><a class="btn" href="notice.php">নোটিশ বোর্ডে ফিরুন</a></div></section>'; require_once __DIR__ . '/includes/footer.php'; exit; }
$page_title = $n['title'];
$page_desc = $n['excerpt'];
$page_canonical_path = '/notice-detail.php?id=' . $id;
require_once __DIR__ . '/includes/header.php';
page_head($n['title'], bn_date($n['publish_date']) . ' | ' . $n['category'], ['<a href="notice.php">নোটিশ বোর্ড</a>']);
?>
<section class="section"><div class="container">
  <div class="prose"><p><?= nl2br(esc($n['body'])) ?></p></div>
  <div class="center"><a class="btn" href="notice.php">সব নোটিশ দেখুন</a></div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
