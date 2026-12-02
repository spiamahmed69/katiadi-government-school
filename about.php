<?php
$page_title = 'প্রতিষ্ঠানের ইতিহাস';
$page_desc = 'কটিয়াদি সরকারি স্কুলের ইতিহাস ও ঐতিহ্য।';
$page_canonical_path = '/about.php';
require_once __DIR__ . '/includes/header.php';
page_head('প্রতিষ্ঠানের ইতিহাস', 'আমাদের যাত্রা ও অর্জনের গল্প');
?>
<section class="section"><div class="container">
  <div class="prose">
    <p><?= nl2br(esc(t('about.full'))) ?></p>
    <p style="color:var(--muted);font-size:13.5px">এই পাতার সব লেখা অ্যাডমিন প্যানেলের "সাইট কনটেন্ট" থেকে পরিবর্তন করা যায়।</p>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
