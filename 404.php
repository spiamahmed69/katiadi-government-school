<?php
http_response_code(404);
$page_title = 'পাতাটি পাওয়া যায়নি';
require_once __DIR__ . '/includes/header.php';
page_head('৪০৪ — পাতাটি পাওয়া যায়নি', 'দুঃখিত, আপনি যে পাতাটি খুঁজছেন তা নেই বা সরিয়ে নেওয়া হয়েছে।');
?>
<section class="section"><div class="container" style="text-align:center">
  <p style="font-size:72px;font-weight:700;color:var(--heading)">৪০৪</p>
  <a class="btn" href="index.php">হোমে ফিরুন</a>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
