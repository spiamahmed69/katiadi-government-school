<?php
$page_title = 'প্রতিষ্ঠানের তথ্য';
$page_desc = 'কটিয়াদি সরকারি স্কুলের প্রতিষ্ঠানিক তথ্য।';
$page_canonical_path = '/institution-info.php';
require_once __DIR__ . '/includes/header.php';
$teachers = get_teachers();
$total = (int)preg_replace('/[^0-9]/', '', en_digits(t('stats.students')));
$boys = (int)round($total * 0.55); $girls = $total - $boys;
page_head('প্রতিষ্ঠানের তথ্য', 'পরিচয়, শ্রেণি ও আসন, শিক্ষার্থী পরিসংখ্যান এবং শিক্ষকমণ্ডলী');
?>
<section class="section"><div class="container">
  <div class="prose" style="max-width:900px">
    <h3 style="margin-bottom:10px">প্রতিষ্ঠানের পরিচয় ও অনুমোদন</h3>
    <table class="tbl" style="margin-bottom:26px">
      <tr><th>প্রতিষ্ঠানের নাম</th><td><?= esc(t('name')) ?></td></tr>
      <tr><th>ইংরেজি নাম</th><td><?= esc(t('name_en')) ?></td></tr>
      <tr><th>ঠিকানা</th><td><?= esc(t('address')) ?></td></tr>
      <tr><th>ফোন</th><td><?= esc(t('phone')) ?></td></tr>
      <tr><th>ইমেইল</th><td><?= esc(t('email')) ?></td></tr>
      <tr><th>EIIN</th><td><?= esc(t('eiin')) ?></td></tr>
      <tr><th>প্রতিষ্ঠাকাল</th><td><?= esc(t('established')) ?></td></tr>
    </table>
    <h3 style="margin-bottom:10px">অনুমোদিত শ্রেণি ও শাখাভিত্তিক আসন <small style="color:var(--muted);font-weight:400">(নমুনা তথ্য)</small></h3>
    <table class="tbl" style="margin-bottom:26px">
      <tr><th>শ্রেণি</th><th>শাখা</th><th>আসন</th></tr>
      <?php $tot_seats = 0; foreach (['6','7','8','9','10'] as $c): $tot_seats += 100; ?>
      <tr><td><?= bn($c) ?></td><td>২টি (ক, খ)</td><td><?= bn(100) ?></td></tr>
      <?php endforeach; ?>
      <tr class="total"><td>মোট</td><td>১০টি</td><td><?= bn($tot_seats) ?></td></tr>
    </table>
    <h3 style="margin-bottom:10px">শিক্ষার্থী পরিসংখ্যান — শ্রেণি ও লিঙ্গভিত্তিক <small style="color:var(--muted);font-weight:400">(নমুনা তথ্য)</small></h3>
    <table class="tbl" style="margin-bottom:26px">
      <tr><th>বিবরণ</th><th>ছেলে</th><th>মেয়ে</th><th>মোট</th></tr>
      <tr><td>মোট শিক্ষার্থী</td><td><?= bn($boys) ?></td><td><?= bn($girls) ?></td><td><?= bn($total) ?></td></tr>
    </table>
    <h3 style="margin-bottom:10px">ম্যানেজিং কমিটি</h3>
    <p class="empty" style="margin-bottom:26px">ম্যানেজিং কমিটির তথ্য হালনাগাদ করা হচ্ছে। সঠিক তথ্য পেতে বিদ্যালয় অফিসে যোগাযোগ করুন।</p>
    <h3 style="margin-bottom:10px">শিক্ষক ও কর্মচারীবৃন্দ</h3>
    <table class="tbl" style="margin-bottom:26px">
      <tr><th>নাম</th><th>পদবি</th><th>যোগ্যতা</th><th>মোবাইল</th></tr>
      <?php foreach ($teachers as $tc): ?>
      <tr><td><?= esc($tc['name']) ?></td><td><?= esc($tc['designation']) ?></td><td><?= esc($tc['qualification']) ?></td><td><?= esc($tc['phone']) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <h3 style="margin-bottom:10px">রুটিন, পাঠ্যসূচি ও নথিপত্র</h3>
    <p><a class="btn" href="routine.php">শ্রেণি রুটিন দেখুন</a> <a class="btn btn-outline" href="syllabus.php">পাঠ্যসূচি দেখুন</a></p>
  </div>
  <div class="center" style="margin-top:24px"><a class="btn" href="contact.php">যোগাযোগ করুন &gt;</a></div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
