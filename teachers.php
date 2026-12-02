<?php
$page_title = 'শিক্ষকবৃন্দ';
$page_desc = 'কটিয়াদি সরকারি স্কুলের শিক্ষক ও কর্মচারীবৃন্দ।';
$page_canonical_path = '/teachers.php';
require_once __DIR__ . '/includes/header.php';
$type = $_GET['type'] ?? 'all';
$all = get_teachers();
$teachers = get_teachers('teacher');
$staff = get_teachers('staff');
$list = $type === 'staff' ? $staff : ($type === 'teacher' ? $teachers : $all);
page_head('শিক্ষকবৃন্দ', 'আমাদের অভিজ্ঞ ও নিবেদিতপ্রাণ শিক্ষকমণ্ডলী');
?>
<section class="section"><div class="container">
  <div class="filter-pills">
    <a href="teachers.php" class="<?= $type === 'all' ? 'active' : '' ?>">সবাই (<?= bn(count($all)) ?>)</a>
    <a href="teachers.php?type=teacher" class="<?= $type === 'teacher' ? 'active' : '' ?>">শিক্ষক (<?= bn(count($teachers)) ?>)</a>
    <a href="teachers.php?type=staff" class="<?= $type === 'staff' ? 'active' : '' ?>">কর্মচারী (<?= bn(count($staff)) ?>)</a>
  </div>
  <p class="note" style="text-align:center">নমুনা তথ্য — শিক্ষকদের সঠিক নাম ও তথ্য অ্যাডমিন প্যানেল থেকে হালনাগাদ করুন।</p>
  <div class="teacher-full">
    <?php foreach ($list as $tc): ?>
    <div class="tf-card">
      <div class="tf-band"></div>
      <?php if (!empty($tc['photo'])): ?><img class="photo-img" src="<?= esc(img_url($tc['photo'])) ?>" alt="<?= esc($tc['name']) ?>"><?php else: ?><span class="mono"><?= esc(initials($tc['name'])) ?></span><?php endif; ?>
      <h3><?= esc($tc['name']) ?></h3>
      <span class="desig"><?= esc($tc['designation']) ?></span>
      <div class="rows">
        <p><?= ic('cap', 'ic-xs') ?> <?= esc($tc['qualification']) ?></p>
        <p><?= ic('mail', 'ic-xs') ?> <?= esc($tc['email']) ?></p>
        <p><?= ic('phone', 'ic-xs') ?> <?= esc($tc['phone']) ?></p>
      </div>
      <div style="padding:0 18px 18px"><a class="btn btn-outline" href="mailto:<?= esc($tc['email']) ?>">ইমেইল করুন</a></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (!$list): ?><p class="empty">এই বিভাগে এখনো কাউকে যুক্ত করা হয়নি।</p><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
