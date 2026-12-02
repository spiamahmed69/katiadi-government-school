<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$events = get_events(20);
if ($id) {
    $e = get_event($id);
    if (!$e) { http_response_code(404); $page_title = 'অনুষ্ঠান পাওয়া যায়নি'; require_once __DIR__ . '/includes/header.php'; page_head('অনুষ্ঠান পাওয়া যায়নি', 'দুঃখিত, এই অনুষ্ঠানটি খুঁজে পাওয়া যায়নি।'); echo '<section class="section"><div class="container" style="text-align:center"><a class="btn" href="index.php">হোমে ফিরুন</a></div></section>'; require_once __DIR__ . '/includes/footer.php'; exit; }
    $page_title = $e['title'];
    $page_desc = $e['description'];
    $page_canonical_path = '/events.php?id=' . $id;
    require_once __DIR__ . '/includes/header.php';
    page_head($e['title'], bn_date($e['event_date']) . ' | ' . $e['location']);
    echo '<section class="section"><div class="container"><div class="prose"><p>' . nl2br(esc($e['description'])) . '</p><p style="color:var(--muted)">স্থান: ' . esc($e['location']) . ' | তারিখ: ' . bn_date($e['event_date']) . '</p></div><div class="center"><a class="btn" href="index.php">হোমে ফিরুন</a></div></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
$page_title = 'আসন্ন অনুষ্ঠান';
$page_desc = 'কটিয়াদি সরকারি স্কুলের আসন্ন অনুষ্ঠানসমূহ।';
$page_canonical_path = '/events.php';
require_once __DIR__ . '/includes/header.php';
page_head('আসন্ন অনুষ্ঠান', 'বিদ্যালয়ের আসন্ন অনুষ্ঠানসমূহ');
?>
<section class="section"><div class="container">
  <div class="event-panel">
    <?php foreach ($events as $e): ?>
    <div class="event-row">
      <div class="event-day"><b><?= bn(date('j', strtotime($e['event_date']))) ?></b><span><?= esc(['','জানু','ফেব','মার্চ','এপ্রি','মে','জুন','জুল','আগ','সেপ্টে','অক্টো','নভে','ডিসে'][(int)date('n', strtotime($e['event_date']))]) ?></span></div>
      <div><h4><a href="events.php?id=<?= (int)$e['id'] ?>"><?= esc($e['title']) ?></a></h4><p><?= ic('pin', 'ic-xs') ?> <?= esc($e['location']) ?> | <?= bn_short_date($e['event_date']) ?></p><p style="color:var(--muted);font-size:14px"><?= esc($e['description']) ?></p></div>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
