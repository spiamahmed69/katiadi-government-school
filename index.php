<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$page_title = t('name');
$page_desc = t('tagline');
$page_canonical_path = '/';
require_once __DIR__ . '/includes/header.php';

// notices: 6 per page, server-side pagination
$npage = max(1, (int)($_GET['npage'] ?? 1));
list($notices, $ntotal) = get_notices(6, ($npage - 1) * 6);
$npages = max(1, (int)ceil($ntotal / 6));
$teachers = get_teachers('teacher');
$events = get_events(6);
$videos = get_videos(4);
$albums = get_albums();
$ach = get_achievements();
$boards = get_boards();
$hotlines = get_hotlines();
$messages = get_messages();
$president = get_message('president');
$principal = get_message('principal');
$ev_map = [];
foreach (crud_list('events') as $e) $ev_map[$e['event_date']] = $e['title'];
$month_events = array_slice($events, 0, 6);
?>
<section class="hero">
  <img class="hero-bg" src="<?= esc(img_url(t('hero_image', 'hero.jpg'))) ?>" alt="<?= esc(t('name')) ?>">
  <div class="hero-in">
    <div class="hero-icon"><?= ic('cap') ?></div>
    <h1><?= esc(t('hero.headline')) ?></h1>
    <p><?= esc(t('hero.subline')) ?></p>
  </div>
</section>
<div class="ticker">
  <span class="ticker-label"><?= ic('bell', 'ic-xs') ?> নোটিশ</span>
  <div class="ticker-track"><span><?= esc(t('ticker.text')) ?></span></div>
</div>
<section class="stats">
  <div class="container stats-in">
    <div class="stat"><?= ic('users') ?><b><?= esc(t('stats.students')) ?></b><span><?= esc(t('stats.students_label')) ?></span></div>
    <div class="stat"><?= ic('user') ?><b><?= esc(t('stats.teachers')) ?></b><span><?= esc(t('stats.teachers_label')) ?></span></div>
    <div class="stat"><?= ic('book') ?><b><?= esc(t('stats.classes')) ?></b><span><?= esc(t('stats.classes_label')) ?></span></div>
    <div class="stat"><?= ic('list') ?><b><?= esc(t('stats.sections')) ?></b><span><?= esc(t('stats.sections_label')) ?></span></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="quick-grid">
      <a class="qcard" href="exam-results.php"><?= ic('file') ?><h3>পরীক্ষার ফলাফল</h3><p>পরীক্ষার ফলাফল দেখুন</p></a>
      <a class="qcard" href="admit-card.php"><?= ic('award') ?><h3>অ্যাডমিট কার্ড</h3><p>অ্যাডমিট কার্ড ডাউনলোড করুন</p></a>
      <a class="qcard" href="routine.php"><?= ic('calendar') ?><h3>শ্রেণি রুটিন</h3><p>সাপ্তাহিক ক্লাস রুটিন</p></a>
      <a class="qcard" href="syllabus.php"><?= ic('book') ?><h3>পাঠ্যসূচি</h3><p>শ্রেণিভিত্তিক পাঠ্যসূচি</p></a>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container two-col">
    <div class="card">
      <div class="card-head"><h3><?= ic('file') ?> <?= esc(t('sections.notice_title')) ?></h3><a href="notice.php">সব দেখুন &gt;</a></div>
      <ul class="notice-list">
        <?php foreach ($notices as $n): ?>
        <li>
          <span class="notice-date"><?= ic('clock', 'ic-xs') ?> <?= bn_short_date($n['publish_date']) ?> | <?= esc($n['category']) ?></span>
          <h4><a href="notice-detail.php?id=<?= (int)$n['id'] ?>"><?= esc($n['title']) ?></a></h4>
          <a class="pill" href="notice-detail.php?id=<?= (int)$n['id'] ?>">বিস্তারিত &gt;</a>
        </li>
        <?php endforeach; ?>
        <?php if (!$notices): ?><li><p class="empty">এখনো কোনো নোটিশ প্রকাশিত হয়নি।</p></li><?php endif; ?>
      </ul>
      <?php if ($npages > 1): ?>
      <div class="mini-pager">
        <?php if ($npage > 1): ?><a href="?npage=<?= $npage - 1 ?>"><button type="button" aria-label="আগের পাতা">&laquo;</button></a><?php endif; ?>
        <span><?= bn($npage) ?> / <?= bn($npages) ?></span>
        <?php if ($npage < $npages): ?><a href="?npage=<?= $npage + 1 ?>"><button type="button" aria-label="পরের পাতা">&raquo;</button></a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= ic('home') ?> <?= esc(t('sections.about_title')) ?></h3></div>
      <div class="card-pad">
        <p style="color:var(--muted)"><?= esc(t('about.excerpt')) ?></p>
        <div style="margin-top:16px"><a class="btn" href="about.php">বিস্তারিত পড়ুন <?= ic('arrow', 'ic-xs') ?></a></div>
      </div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="sec-head">
      <span class="eyebrow"><?= esc(t('sections.message_eyebrow')) ?></span>
      <h2><?= esc(t('sections.message_title')) ?></h2>
    </div>
    <div class="msg-grid">
      <?php foreach ([$president, $principal] as $m): if (!$m) continue; ?>
      <div class="msg-card">
        <?php if (!empty($m['photo'])): ?><img class="photo-img" src="<?= esc(img_url($m['photo'])) ?>" alt="<?= esc($m['person_name']) ?>"><?php else: ?><span class="mono"><?= esc(initials($m['person_name'])) ?></span><?php endif; ?>
        <div>
          <h3><?= esc($m['person_name']) ?></h3>
          <span class="role"><?= esc($m['role'] === 'president' ? 'সভাপতি' : 'প্রধান শিক্ষক') ?></span>
          <p><?= esc($m['excerpt']) ?></p>
          <a class="btn" href="messages.php?role=<?= esc($m['role']) ?>">বিস্তারিত পড়ুন &gt;</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="sec-head">
      <span class="eyebrow"><?= esc(t('sections.teachers_eyebrow')) ?></span>
      <h2><?= esc(t('sections.teachers_title')) ?></h2>
    </div>
    <div class="teacher-grid">
      <?php foreach (array_slice($teachers, 0, 4) as $tc): ?>
      <div class="tcard">
        <?php if (!empty($tc['photo'])): ?><img class="photo-img" src="<?= esc(img_url($tc['photo'])) ?>" alt="<?= esc($tc['name']) ?>"><?php else: ?><span class="mono"><?= esc(initials($tc['name'])) ?></span><?php endif; ?>
        <h3><?= esc($tc['name']) ?></h3>
        <p><?= esc($tc['designation']) ?></p>
        <p style="font-size:13px"><?= esc($tc['qualification']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="center"><a class="btn" href="teachers.php">সব শিক্ষক দেখুন <?= ic('arrow', 'ic-xs') ?></a></div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="sec-head">
      <span class="eyebrow"><?= esc(t('sections.events_eyebrow')) ?></span>
      <h2><?= esc(t('sections.events_title')) ?></h2>
    </div>
    <div class="event-panel">
      <?php foreach ($events as $e): ?>
      <div class="event-row">
        <div class="event-day"><b><?= bn(date('j', strtotime($e['event_date']))) ?></b><span><?= esc(['','জানু','ফেব','মার্চ','এপ্রি','মে','জুন','জুল','আগ','সেপ্টে','অক্টো','নভে','ডিসে'][(int)date('n', strtotime($e['event_date']))]) ?></span></div>
        <div><h4><a href="events.php?id=<?= (int)$e['id'] ?>"><?= esc($e['title']) ?></a></h4><p><?= ic('pin', 'ic-xs') ?> <?= esc($e['location']) ?> | <?= bn_short_date($e['event_date']) ?></p></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$events): ?><p class="empty">এই মুহূর্তে কোনো আসন্ন অনুষ্ঠান নেই।</p><?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="sec-head">
      <span class="eyebrow"><?= esc(t('sections.video_eyebrow')) ?></span>
      <h2><?= esc(t('sections.video_title')) ?></h2>
    </div>
    <div class="gal-grid">
      <?php foreach ($videos as $v): ?>
      <a class="gal-item" href="#" data-video="<?= esc($v['youtube_id']) ?>" data-title="<?= esc($v['title']) ?>" data-note="এই ভিডিওটি এখনো যুক্ত করা হয়নি — অ্যাডমিন প্যানেলের ভিডিও গ্যালারি থেকে YouTube লিংক যোগ করুন।">
        <img src="<?= esc(img_url($v['thumb'])) ?>" alt="<?= esc($v['title']) ?>" loading="lazy">
        <span class="play"><span><?= ic('play') ?></span></span>
        <span class="gal-cap"><?= esc($v['title']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="center"><a class="btn" href="videos.php">সব ভিডিও দেখুন <?= ic('arrow', 'ic-xs') ?></a></div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="sec-head">
      <span class="eyebrow"><?= esc(t('sections.gallery_eyebrow')) ?></span>
      <h2><?= esc(t('sections.gallery_title')) ?></h2>
    </div>
    <div class="gal-grid">
      <?php foreach (array_slice($albums, 0, 4) as $a): ?>
      <a class="gal-item" href="album.php?id=<?= (int)$a['id'] ?>">
        <img src="<?= esc(img_url($a['cover'])) ?>" alt="<?= esc($a['title']) ?>" loading="lazy">
        <span class="gal-cap"><?= esc($a['title']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="center"><a class="btn" href="gallery.php">সব ছবি দেখুন <?= ic('arrow', 'ic-xs') ?></a></div>
  </div>
</section>

<section class="section">
  <div class="container info-grid">
    <div class="info-card">
      <h3>দ্রুত প্রবেশ</h3>
      <div class="info-body">
        <a class="qa-link" href="login.php?role=student"><?= ic('user') ?> শিক্ষার্থী লগইন</a>
        <a class="qa-link" href="login.php?role=teacher"><?= ic('users') ?> শিক্ষক লগইন</a>
        <a class="qa-link" href="exam-results.php"><?= ic('file') ?> পরীক্ষার ফলাফল</a>
        <a class="qa-link" href="admit-card.php"><?= ic('award') ?> অ্যাডমিট কার্ড</a>
        <a class="qa-link" href="certificates.php"><?= ic('check') ?> সনদপত্র</a>
        <a class="qa-link" href="admission.php"><?= ic('cap') ?> অনলাইন ভর্তি</a>
      </div>
    </div>
    <div class="info-card">
      <h3>যোগাযোগ</h3>
      <div class="info-body">
        <div class="contact-row"><?= ic('pin') ?><div><b><?= esc(t('contact.address_label')) ?></b><?= esc(t('address')) ?></div></div>
        <div class="contact-row"><?= ic('phone') ?><div><b><?= esc(t('contact.phone_label')) ?></b><?= esc(t('phone')) ?></div></div>
        <div class="contact-row"><?= ic('mail') ?><div><b><?= esc(t('contact.email_label')) ?></b><?= esc(t('email')) ?></div></div>
        <div style="margin-top:12px"><a class="btn" href="contact.php">যোগাযোগ করুন <?= ic('arrow', 'ic-xs') ?></a></div>
      </div>
    </div>
    <div class="info-card">
      <h3>ফেসবুক</h3>
      <div class="info-body">
        <div class="fb-card">
          <div class="fb-cover"><span class="logo-tile">ক</span></div>
          <div class="fb-body">
            <b><?= esc(t('name')) ?></b>
            <span>ফেসবুক পেজ — সর্বশেষ খবর ও নোটিশ পেতে ফলো করুন</span>
            <div style="margin-top:10px"><a class="btn" href="<?= esc(t('facebook')) ?>" target="_blank" rel="noopener">ফেসবুকে যান <?= ic('arrow', 'ic-xs') ?></a></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="sec-head">
      <h2><?= ic('trophy') ?> <?= esc(t('sections.ach_title')) ?></h2>
      <p><?= esc(t('sections.ach_subtitle')) ?></p>
    </div>
    <div class="ach-wrap">
      <div style="text-align:center"><span class="ach-year"><?= esc($ach[0]['year'] ?? '২০২৪') ?> সালের অর্জন</span></div>
      <div class="ach-line"></div>
      <div class="ach-track" id="achTrack">
        <?php foreach ($ach as $a): ?>
        <div class="ach-card">
          <div class="ach-ring"><?= ic('award') ?></div>
          <b><?= esc($a['number']) ?><?= esc($a['suffix']) ?></b>
          <h4><?= esc($a['metric']) ?></h4>
          <p><?= esc($a['caption']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="ach-nav">
        <button id="achPrev" type="button" aria-label="আগেরটি">&laquo;</button>
        <span id="achInd">১ / ২</span>
        <button id="achNext" type="button" aria-label="পরেরটি">&raquo;</button>
      </div>
      <p style="text-align:center;color:var(--muted);font-size:13px;margin-top:10px">নমুনা তথ্য — সঠিক ফলাফল অ্যাডমিন প্যানেল থেকে হালনাগাদ করুন।</p>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="integrity">
      <div class="integrity-head"><?= ic('scale') ?> <?= esc(t('sections.integrity_title')) ?></div>
      <div class="integrity-body">
        <p><?= esc(t('sections.integrity_text')) ?></p>
        <div class="integrity-links">
          <a href="https://moedu.gov.bd" target="_blank" rel="noopener">শিক্ষা মন্ত্রণালয় <?= ic('arrow', 'ic-xs') ?></a>
          <a href="https://dshe.gov.bd" target="_blank" rel="noopener">মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর <?= ic('arrow', 'ic-xs') ?></a>
          <a href="https://dhakaeducationboard.gov.bd" target="_blank" rel="noopener">ঢাকা শিক্ষা বোর্ড <?= ic('arrow', 'ic-xs') ?></a>
          <a href="https://www.banbeis.gov.bd" target="_blank" rel="noopener">ব্যানবেইস <?= ic('arrow', 'ic-xs') ?></a>
          <a href="https://www.nctb.gov.bd" target="_blank" rel="noopener">এনসিটিবি <?= ic('arrow', 'ic-xs') ?></a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <div class="sec-head"><h2><?= esc(t('sections.quickinfo_title')) ?></h2></div>
    <div class="qi-grid">
      <div class="info-card">
        <h3>শিক্ষা বোর্ডসমূহ <span class="pill gold" style="float:right"><?= bn(count($boards)) ?>টি</span></h3>
        <div class="info-body">
          <ol class="board-list">
            <?php foreach ($boards as $i => $b): ?><li><i><?= bn($i + 1) ?></i><?= esc($b) ?></li><?php endforeach; ?>
          </ol>
        </div>
      </div>
      <div class="info-card">
        <h3>জরুরি সেবা / হটলাইন</h3>
        <div class="info-body">
          <?php foreach ($hotlines as $h): ?>
          <div class="hot-row"><span><?= esc($h['label']) ?></span><span class="hot-num <?= esc($h['color']) ?>"><?= esc($h['number']) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="info-card">
        <h3>সর্বশেষ হালনাগাদ</h3>
        <div class="info-body" style="text-align:center;padding-top:26px">
          <p><?= ic('clock') ?></p>
          <p style="color:var(--muted)">সাইটটি সর্বশেষ হালনাগাদ হয়েছে</p>
          <p style="font-size:20px;font-weight:700;color:var(--heading)"><?= esc(t('sections.last_updated', '১ ডিসেম্বর ২০২৬')) ?></p>
          <div style="margin-top:14px"><a class="btn" href="contact.php">যোগাযোগ করুন</a></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="sec-head">
      <h2><?= esc(t('sections.calendar_title')) ?></h2>
      <p><?= esc(t('sections.calendar_subtitle')) ?></p>
    </div>
    <div class="cal-wrap">
      <div class="cal-card">
        <div class="cal-head">
          <button id="calPrev" type="button" aria-label="আগের মাস">&laquo;</button>
          <span id="calTitle"></span>
          <button id="calNext" type="button" aria-label="পরের মাস">&raquo;</button>
        </div>
        <div class="cal-grid" id="calGrid" data-events='<?= esc(json_encode($ev_map, JSON_UNESCAPED_UNICODE)) ?>'></div>
      </div>
      <div class="month-events">
        <h3>এই মাসের অনুষ্ঠান</h3>
        <ul>
          <?php foreach ($month_events as $e): ?>
          <li>
            <span class="d"><b><?= bn(date('j', strtotime($e['event_date']))) ?></b><span><?= esc(['','জানু','ফেব','মার্চ','এপ্রি','মে','জুন','জুল','আগ','সেপ্টে','অক্টো','নভে','ডিসে'][(int)date('n', strtotime($e['event_date']))]) ?></span></span>
            <span><b><?= esc($e['title']) ?></b><br><small style="color:var(--muted)"><?= esc($e['location']) ?></small></span>
          </li>
          <?php endforeach; ?>
          <?php if (!$month_events): ?><li>এই মাসে কোনো অনুষ্ঠান নেই।</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="adm-banner">
  <h2><?= esc(t('sections.admission_title')) ?></h2>
  <a class="btn btn-gold" href="admission.php"><?= ic('cap') ?> <?= esc(t('sections.admission_button')) ?></a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
