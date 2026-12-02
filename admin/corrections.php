<?php
$admin_title = 'ফলাফল সংশোধনের আবেদন';
require_once __DIR__ . '/admin-head.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'status') {
    $st = $_POST['status'] ?? '';
    if (in_array($st, ['approved', 'rejected'], true)) {
        correction_set_status((int)($_POST['id'] ?? 0), $st, trim($_POST['note'] ?? ''));
        $msg = 'আবেদনের অবস্থা আপডেট করা হয়েছে।';
    }
}
$filter = $_GET['status'] ?? 'all';
$all = correction_list();
$rows = array_values(array_filter($all, fn($r) => $filter === 'all' || ($r['status'] ?? '') === $filter));
$pend = corrections_pending_count();
?>
<?php if ($msg): ?><div class="imgbb-note" style="color:#065F46"><?= esc($msg) ?></div><?php endif; ?>
<div class="panel">
  <h3>সংশোধনের আবেদন (অপেক্ষমাণ <?= bn($pend) ?>টি)</h3>
  <p>
    <?php foreach (['all' => 'সব', 'pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'rejected' => 'বাতিল'] as $k => $l): ?>
    <a class="btn small <?= $filter === $k ? 'gold' : '' ?>" href="corrections.php?status=<?= $k ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </p>
  <?php if ($rows): ?>
  <table>
    <tr><th>ট্র্যাকিং কোড</th><th>পরীক্ষা</th><th>শ্রেণি/রোল</th><th>বিষয়</th><th>সমস্যা</th><th>অবস্থা</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= esc($r['tracking_code']) ?></b></td>
      <td><?= esc($r['exam']) ?> <?= bn($r['year']) ?></td>
      <td><?= bn($r['class']) ?> / <?= bn($r['roll']) ?></td>
      <td><?= esc($r['subject']) ?></td>
      <td><?= esc(mb_substr($r['problem'] ?? '', 0, 80)) ?></td>
      <td><?php if (($r['status'] ?? '') === 'approved'): ?><span class="badge read">অনুমোদিত</span><?php elseif (($r['status'] ?? '') === 'rejected'): ?><span class="badge unread">বাতিল</span><?php else: ?><span class="badge pending">অপেক্ষমাণ</span><?php endif; ?></td>
      <td>
        <?php if (($r['status'] ?? '') === 'pending'): ?>
        <form method="post" style="display:inline">
          <input type="hidden" name="form" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="text" name="note" placeholder="মন্তব্য (ঐচ্ছিক)" style="width:130px">
          <button class="btn small gold" type="submit" name="status" value="approved">অনুমোদন</button>
          <button class="btn small" type="submit" name="status" value="rejected">বাতিল</button>
        </form>
        <?php elseif (!empty($r['note'])): ?><?= esc($r['note']) ?><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">কোনো আবেদন পাওয়া যায়নি।</p><?php endif; ?>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
