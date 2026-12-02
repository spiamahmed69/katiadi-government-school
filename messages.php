<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$role = $_GET['role'] ?? 'principal';
$m = get_message($role);
if (!$m) { http_response_code(404); $page_title = 'বাণী পাওয়া যায়নি'; require_once __DIR__ . '/includes/header.php'; page_head('বাণী পাওয়া যায়নি', 'দুঃখিত, এই বাণীটি খুঁজে পাওয়া যায়নি।'); echo '<section class="section"><div class="container" style="text-align:center"><a class="btn" href="index.php">হোমে ফিরুন</a></div></section>'; require_once __DIR__ . '/includes/footer.php'; exit; }
$page_title = ($role === 'president' ? 'সভাপতির বাণী' : 'প্রধান শিক্ষকের বাণী');
$page_desc = $m['excerpt'];
$page_canonical_path = '/messages.php?role=' . $role;
require_once __DIR__ . '/includes/header.php';
page_head($page_title, $m['person_name'] . ' — ' . ($role === 'president' ? 'সভাপতি, ম্যানেজিং কমিটি' : 'প্রধান শিক্ষক'));
?>
<section class="section"><div class="container">
  <div class="prose" style="text-align:center">
    <?php if (!empty($m['photo'])): ?><img class="photo-img" style="margin:0 auto 16px" src="<?= esc(img_url($m['photo'])) ?>" alt="<?= esc($m['person_name']) ?>"><?php else: ?><span class="mono" style="margin:0 auto 16px"><?= esc(initials($m['person_name'])) ?></span><?php endif; ?>
    <h3><?= esc($m['person_name']) ?></h3>
    <p style="color:var(--gold);font-weight:700"><?= esc($role === 'president' ? 'সভাপতি, ম্যানেজিং কমিটি' : 'প্রধান শিক্ষক') ?></p>
  </div>
  <div class="prose" style="margin-top:20px"><p><?= nl2br(esc($m['body'])) ?></p></div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
