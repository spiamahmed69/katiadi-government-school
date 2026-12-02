<?php
$admin_title = 'যোগাযোগ বার্তা';
require_once __DIR__ . '/admin-head.php';
if (isset($_GET['delete'])) {
    delete_contact((int)$_GET['delete']);
    flash('success', 'বার্তা মুছে ফেলা হয়েছে।');
    redirect('contacts.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_note'], $_POST['cid']) && csrf_check()) {
    save_contact_reply((int)$_POST['cid'], $_POST['reply_note']);
    flash('success', 'উত্তরের নোট সংরক্ষণ করা হয়েছে।');
    redirect('contacts.php?view=' . (int)$_POST['cid']);
}
$view_id = isset($_GET['view']) ? (int)$_GET['view'] : 0;
if ($view_id) set_contact_read($view_id);
$view = $view_id ? admin_contact($view_id) : null;
$rows = admin_contacts();
?>
<?php show_flash(); ?>
<?php if ($view): ?>
<div class="panel">
  <h3>বার্তার বিস্তারিত — <?= esc($view['name']) ?></h3>
  <table>
    <tr><th style="width:160px">নাম</th><td><?= esc($view['name']) ?></td></tr>
    <tr><th>ইমেইল</th><td><?= esc($view['email']) ?></td></tr>
    <tr><th>ফোন</th><td><?= esc($view['phone']) ?></td></tr>
    <tr><th>বিষয়</th><td><?= esc($view['subject'] ?? '') ?></td></tr>
    <tr><th>বার্তা</th><td><?= nl2br(esc($view['message'])) ?></td></tr>
    <tr><th>পাঠানোর সময়</th><td><?= esc($view['created_at'] ?? '') ?></td></tr>
  </table>
  <form method="post" style="margin-top:16px">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="cid" value="<?= (int)$view['id'] ?>">
    <label>উত্তরের নোট (অভ্যন্তরীণ — প্রেরককে ইমেইল/ফোনে উত্তর দেওয়ার সময় কী বলা হয়েছে লিখে রাখুন)</label>
    <textarea name="reply_note" rows="3"><?= esc($view['reply_note'] ?? '') ?></textarea>
    <button class="btn gold" type="submit">নোট সেভ করুন</button>
    <a class="btn small danger" href="contacts.php?delete=<?= (int)$view['id'] ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
    <a class="btn" href="contacts.php">সব বার্তা</a>
  </form>
</div>
<?php else: ?>
<div class="panel">
  <h3>যোগাযোগ বার্তাসমূহ (<?= bn(count($rows)) ?>টি, অপঠিত <?= bn(unread_contacts_count()) ?>টি)</h3>
  <?php if ($rows): ?>
  <table>
    <tr><th>নাম</th><th>ইমেইল / ফোন</th><th>বিষয়</th><th>বার্তা</th><th>অবস্থা</th><th>কার্যক্রম</th></tr>
    <?php foreach ($rows as $c): ?>
    <tr>
      <td><?= esc($c['name']) ?></td>
      <td><?= esc($c['email']) ?><br><?= esc($c['phone']) ?></td>
      <td><?= esc($c['subject'] ?? '') ?></td>
      <td><?= esc(mb_substr($c['message'], 0, 80)) ?></td>
      <td><span class="badge <?= !empty($c['is_read']) ? 'read' : 'unread' ?>"><?= !empty($c['is_read']) ? 'পঠিত' : 'অপঠিত' ?></span></td>
      <td>
        <a class="btn small" href="contacts.php?view=<?= (int)($c['id'] ?? 0) ?>">পড়ুন</a>
        <a class="btn small danger" href="contacts.php?delete=<?= (int)($c['id'] ?? 0) ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">এখনো কোনো বার্তা আসেনি।</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
