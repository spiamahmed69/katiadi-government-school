</main>
<footer class="site-footer">
  <div class="container foot-grid">
    <div class="foot-col">
      <div class="foot-brand"><span class="logo-tile">ক</span><b><?= esc(t('name')) ?></b></div>
      <p><?= esc(t('footer.about_text')) ?></p>
      <div class="socials">
        <a href="<?= esc(t('facebook')) ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= ic('facebook') ?></a>
        <a href="#" aria-label="YouTube"><?= ic('youtube') ?></a>
        <a href="#" aria-label="X"><?= ic('x') ?></a>
        <a href="#" aria-label="LinkedIn"><?= ic('linkedin') ?></a>
        <a href="#" aria-label="WhatsApp"><?= ic('whatsapp') ?></a>
      </div>
    </div>
    <div class="foot-col">
      <h4><?= esc(t('footer_quick_title')) ?></h4>
      <a href="about.php"><?= ic('chev-right', 'ic-xs') ?> প্রতিষ্ঠানের ইতিহাস</a>
      <a href="messages.php?role=president"><?= ic('chev-right', 'ic-xs') ?> সভাপতির বাণী</a>
      <a href="messages.php?role=principal"><?= ic('chev-right', 'ic-xs') ?> প্রধান শিক্ষকের বাণী</a>
      <a href="contact.php"><?= ic('chev-right', 'ic-xs') ?> যোগাযোগ</a>
      <a href="verify-id.php"><?= ic('chev-right', 'ic-xs') ?> পরিচয়পত্র যাচাই</a>
      <a href="result-correction.php"><?= ic('chev-right', 'ic-xs') ?> ফলাফল সংশোধন</a>
      <a href="ptm-booking.php"><?= ic('chev-right', 'ic-xs') ?> অভিভাবক সভা</a>
    </div>
    <div class="foot-col">
      <h4><?= esc(t('footer.important_title')) ?></h4>
      <a href="exam-results.php"><?= ic('chev-right', 'ic-xs') ?> পরীক্ষার ফলাফল</a>
      <a href="notice.php"><?= ic('chev-right', 'ic-xs') ?> নোটিশ বোর্ড</a>
      <a href="gallery.php"><?= ic('chev-right', 'ic-xs') ?> ফটো গ্যালারি</a>
      <a href="videos.php"><?= ic('chev-right', 'ic-xs') ?> ভিডিও গ্যালারি</a>
      <a href="teachers.php"><?= ic('chev-right', 'ic-xs') ?> শিক্ষকবৃন্দ</a>
      <a href="campus-tour.php"><?= ic('chev-right', 'ic-xs') ?> ক্যাম্পাস ভ্রমণ</a>
      <a href="diary.php"><?= ic('chev-right', 'ic-xs') ?> স্কুল ডায়েরি</a>
      <a href="seating-plan.php"><?= ic('chev-right', 'ic-xs') ?> আসন বিন্যাস</a>
    </div>
    <div class="foot-col">
      <h4><?= esc(t('footer.contact_title')) ?></h4>
      <p><?= ic('pin', 'ic-xs') ?> <?= esc(t('address')) ?></p>
      <p><?= ic('phone', 'ic-xs') ?> <?= esc(t('phone')) ?></p>
      <p><?= ic('mail', 'ic-xs') ?> <?= esc(t('email')) ?></p>
      <p><?= ic('zap', 'ic-xs') ?> EIIN: <?= esc(t('eiin')) ?></p>
    </div>
  </div>
  <div class="foot-strip">
    <div class="container">
      <p><?= esc(t('footer.copyright')) ?></p>
      <?php $vs = visitor_stats(); ?>
      <p class="visitors">আজ: <?= bn($vs['today']) ?> | গতকাল: <?= bn($vs['yesterday']) ?> | এই মাসে: <?= bn($vs['month']) ?> | এই বছর: <?= bn($vs['year']) ?> | মোট: <?= bn($vs['total']) ?></p>
      <p class="credit">Project by <a href="developer.php">Nlith Agency</a> — Developed by <a href="developer.php">SP Siam Ahmed</a></p>
    </div>
  </div>
</footer>
<button class="a11y-btn" id="a11yBtn" aria-label="সহজ পাঠ সেটিংস" aria-expanded="false"><?= ic('settings') ?></button>
<div class="a11y-panel" id="a11yPanel" hidden>
  <h4>সহজ পাঠ সেটিংস</h4>
  <div class="a11y-row"><span>অক্ষরের আকার</span><span class="a11y-fonts"><button type="button" data-font="small">অ-</button><button type="button" data-font="normal">অ</button><button type="button" data-font="large">অ+</button></span></div>
  <label class="a11y-toggle"><input type="checkbox" id="a11yContrast"> উচ্চ কনট্রাস্ট</label>
  <label class="a11y-toggle"><input type="checkbox" id="a11yMotion"> অ্যানিমেশন কমান</label>
  <label class="a11y-toggle"><input type="checkbox" id="a11ySpacing"> অক্ষরের ফাঁক বাড়ান</label>
</div>
<button class="pwa-install" id="pwaInstall" hidden><?= ic('download', 'ic-xs') ?> অ্যাপ হিসেবে ইনস্টল করুন</button>
<script>
if ('serviceWorker' in navigator) { window.addEventListener('load', function () { navigator.serviceWorker.register('sw.js').catch(function () {}); }); }
</script>
<button class="to-top" id="toTop" aria-label="উপরে যান"><?= ic('top') ?></button>
<div class="video-modal" id="videoModal" hidden>
  <div class="video-box">
    <button class="video-close" id="videoClose" aria-label="বন্ধ করুন"><?= ic('close') ?></button>
    <div id="videoFrame"></div>
    <p class="video-note" id="videoNote"></p>
  </div>
</div>
<script src="assets/js/main.js?v=4"></script>
</body>
</html>
