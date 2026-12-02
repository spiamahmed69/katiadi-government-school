<?php
$page_title = 'খুঁজুন';
$page_desc = 'ওয়েবসাইটের সবকিছু খুঁজুন।';
$page_canonical_path = '/search.php';
require_once __DIR__ . '/includes/header.php';
$q = trim($_GET['q'] ?? '');
$results = $q !== '' ? site_search($q) : [];
$grouped = [];
foreach ($results as $r) $grouped[$r['type']][] = $r;
page_head('খুঁজুন', $q !== '' ? '"' . $q . '" — ' . count($results) . 'টি ফলাফল' : 'নোটিশ, শিক্ষক, পেজ, অনুষ্ঠান — সবকিছু খুঁজুন');
?>
<section class="section"><div class="container">
  <form class="form-card" method="get" style="max-width:640px">
    <div class="form-grid">
      <div class="field full"><label>কী খুঁজছেন?</label>
        <input type="text" name="q" placeholder="যেমন: নোটিশ, রুটিন, ভর্তি, ফলাফল" value="<?= esc($q) ?>" autofocus>
      </div>
    </div>
    <div style="margin-top:16px"><button class="btn btn-block" type="submit"><?= ic('search') ?> খুঁজুন</button></div>
  </form>
  <?php if ($q !== ''): ?>
  <div class="lookup-result">
    <?php if ($results): ?>
      <?php foreach ($grouped as $type => $items): ?>
      <div class="card dash-sec"><div class="card-head"><h3><?= esc($type) ?> (<?= bn(count($items)) ?>)</h3></div><div class="card-pad">
        <?php foreach ($items as $it): ?>
        <p class="search-item"><a href="<?= esc($it['url']) ?>"><b><?= esc($it['title']) ?></b></a><br><span class="note"><?= esc(mb_substr($it['desc'] ?? '', 0, 120)) ?></span></p>
        <?php endforeach; ?>
      </div></div>
      <?php endforeach; ?>
    <?php else: ?>
    <div class="result-card" style="text-align:center">
      <p class="empty">"<?= esc($q) ?>" — কিছু পাওয়া যায়নি।</p>
      <p>চেষ্টা করুন: <a href="search.php?q=নোটিশ">নোটিশ</a> &nbsp;|&nbsp; <a href="search.php?q=রুটিন">রুটিন</a> &nbsp;|&nbsp; <a href="search.php?q=ভর্তি">ভর্তি</a> &nbsp;|&nbsp; <a href="search.php?q=ফলাফল">ফলাফল</a> &nbsp;|&nbsp; <a href="notice.php">নোটিশ বোর্ড</a></p>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
