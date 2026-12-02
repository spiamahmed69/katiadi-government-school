<?php
$admin_title = 'পরিচালনা';
require_once __DIR__ . '/admin-head.php';
require_once __DIR__ . '/../includes/imgbb.php';
$entities = crud_entities();
$table = $_GET['table'] ?? '';
$cfg = $entities[$table] ?? null;
if (!$cfg) { echo '<div class="panel"><p>টেবিল নির্বাচন করুন।</p></div>'; require_once __DIR__ . '/admin-foot.php'; exit; }
$admin_title = $cfg['label'];
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $data = [];
    $old = $action === 'edit' ? (crud_get($table, $id) ?: []) : [];
    foreach ($cfg['fields'] as $fname => $ftype) {
        if ($ftype === 'checkbox') $data[$fname] = isset($_POST[$fname]) ? 1 : 0;
        elseif ($ftype === 'image') $data[$fname] = handle_image_upload($fname . '_file', $fname, $old[$fname] ?? '');
        else $data[$fname] = trim($_POST[$fname] ?? '');
    }
    $saved = crud_save($table, $data, $action === 'edit' ? $id : null);
    if (!$saved) flash('error', 'সংরক্ষণ করা যায়নি — লাইভ ডাটাবেজে migration 002 চালানো হয়েছে কি না দেখুন (database/migrations/002_admin_images_and_read.sql)।');
    elseif (!empty($GLOBALS['IMGBB_LAST_ERROR'])) flash('error', 'ছবি ImgBB-তে যায়নি (' . $GLOBALS['IMGBB_LAST_ERROR'] . ') — সার্ভারে সংরক্ষিত হয়েছে।');
    else flash('success', 'সংরক্ষণ করা হয়েছে।');
    redirect('crud.php?table=' . $table);
}
if ($action === 'delete' && $id) {
    crud_delete($table, $id);
    flash('success', 'মুছে ফেলা হয়েছে।');
    redirect('crud.php?table=' . $table);
}
?>
<?php show_flash(); ?>
<?php if ($action === 'add' || $action === 'edit'):
  $row = $action === 'edit' ? crud_get($table, $id) : [];
  if ($action === 'edit' && !$row) { echo '<div class="panel"><p>রেকর্ড পাওয়া যায়নি।</p></div>'; require_once __DIR__ . '/admin-foot.php'; exit; }
?>
<div class="panel">
  <h3><?= $action === 'edit' ? 'সম্পাদনা' : 'নতুন যোগ করুন' ?> — <?= esc($cfg['label']) ?></h3>
  <p class="imgbb-note"><?= esc(imgbb_status_text()) ?></p>
  <form method="post" enctype="multipart/form-data">
    <div class="form-grid">
    <?php foreach ($cfg['fields'] as $fname => $ftype):
      $val = $row[$fname] ?? '';
      $full = in_array($ftype, ['textarea'], true);
    ?>
    <div class="field <?= $full ? 'full' : '' ?>">
      <label><?= esc($fname) ?></label>
      <?php if ($ftype === 'textarea'): ?>
        <textarea name="<?= esc($fname) ?>"><?= esc($val) ?></textarea>
      <?php elseif (strpos($ftype, 'select:') === 0):
        $opts = explode('|', substr($ftype, 7));
      ?>
        <select name="<?= esc($fname) ?>">
          <?php foreach ($opts as $opt): ?><option value="<?= esc($opt) ?>" <?= (string)$val === (string)$opt ? 'selected' : '' ?>><?= esc($opt) ?></option><?php endforeach; ?>
        </select>
      <?php elseif ($ftype === 'checkbox'): ?>
        <input type="checkbox" name="<?= esc($fname) ?>" value="1" <?= $val ? 'checked' : '' ?> style="width:auto">
      <?php elseif ($ftype === 'date'): ?>
        <input type="date" name="<?= esc($fname) ?>" value="<?= esc($val) ?>">
      <?php elseif ($ftype === 'number'): ?>
        <input type="number" name="<?= esc($fname) ?>" value="<?= esc($val) ?>">
      <?php elseif ($ftype === 'image'): ?>
        <?php if (!empty($val)): ?><p><img src="<?= esc(admin_img_url($val)) ?>" alt="" class="thumb"></p><?php endif; ?>
        <input type="file" name="<?= esc($fname) ?>_file" accept="image/*">
        <input type="text" name="<?= esc($fname) ?>" value="<?= esc($val) ?>" placeholder="অথবা ImgBB ছবির লিংক এখানে বসান (https://i.ibb.co/...)">
        <small style="color:#888">নতুন ছবি বাছাই করলে <?= imgbb_configured() ? 'তা ImgBB-তে আপলোড হবে' : 'তা সার্ভারে সংরক্ষিত হবে (ImgBB চাবি বসানো হয়নি)' ?>।</small>
      <?php else: ?>
        <input type="text" name="<?= esc($fname) ?>" value="<?= esc($val) ?>">
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
    <button class="btn gold" type="submit">সেভ করুন</button>
    <a class="btn" href="crud.php?table=<?= $table ?>">বাতিল</a>
  </form>
</div>
<?php else: ?>
<div class="panel">
  <h3><?= esc($cfg['label']) ?> <a class="btn gold small" style="float:right" href="crud.php?table=<?= $table ?>&action=add">+ নতুন যোগ করুন</a></h3>
  <?php $rows = crud_list($table); ?>
  <?php if ($rows): ?>
  <table>
    <tr><th>ID</th><?php foreach ($cfg['list'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?><th>কার্যক্রম</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <?php foreach ($cfg['list'] as $c): ?><td><?= esc(mb_substr((string)($r[$c] ?? ''), 0, 60)) ?></td><?php endforeach; ?>
      <td>
        <a class="btn small" href="crud.php?table=<?= $table ?>&action=edit&id=<?= (int)$r['id'] ?>">সম্পাদনা</a>
        <a class="btn small danger" href="crud.php?table=<?= $table ?>&action=delete&id=<?= (int)$r['id'] ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">কোনো রেকর্ড নেই।</p><?php endif; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
