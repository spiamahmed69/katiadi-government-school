<?php
require_once __DIR__ . '/includes/db.php';
header('Content-Type: application/xml; charset=utf-8');
$base = SITE_URL;
$pages = ['', 'about.php', 'teachers.php', 'admission.php', 'gallery.php', 'videos.php', 'notice.php', 'contact.php', 'admit-card.php', 'exam-results.php', 'certificates.php', 'institution-info.php', 'routine.php', 'syllabus.php', 'fee-payment.php', 'messages.php', 'events.php', 'login.php', 'developer.php', 'student-id.php', 'verify-id.php', 'progress.php', 'seating-plan.php', 'result-correction.php', 'ptm-booking.php', 'diary.php', 'search.php', 'campus-tour.php'];
$urls = [];
foreach ($pages as $p) $urls[] = $base . '/' . $p;
foreach (get_notices(100, 0)[0] as $n) $urls[] = $base . '/notice-detail.php?id=' . (int)$n['id'];
foreach (get_events(50) as $e) $urls[] = $base . '/events.php?id=' . (int)$e['id'];
foreach (get_albums() as $a) $urls[] = $base . '/album.php?id=' . (int)$a['id'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url><loc><?= htmlspecialchars($u, ENT_XML1) ?></loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
<?php endforeach; ?>
</urlset>
