<?php
$admin_title = 'ব্যবহারকারী';
require_once __DIR__ . '/admin-head.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'role' => $_POST['role'] ?? 'student',
        'class' => trim($_POST['class'] ?? ''),
        'section' => trim($_POST['section'] ?? ''),
        'roll' => trim($_POST['roll'] ?? ''),
        'student_id' => (int)($_POST['student_id'] ?? 0),
    ];
    $id = (int)($_POST['id'] ?? 0);
    admin_save_user($data, $id ?: null);
    flash('success', 'ব্যবহারকারী সংরক্ষণ করা হয়েছে।');
    redirect('users.php');
}
if (isset($_GET['delete'])) {
    admin_delete_user((int)$_GET['delete']);
    flash('success', 'ব্যবহারকারী মুছে ফেলা হয়েছে।');
    redirect('users.php');
}
$edit = null;
if (isset($_GET['edit'])) {
    foreach (admin_users() as $uu) if ((int)$uu['id'] === (int)$_GET['edit']) $edit = $uu;
}
$rows = admin_users();
$students = crud_list('students');
?>
<?php show_flash(); ?>
<div class="panel">
  <h3><?= $edit ? 'ব্যবহারকারী সম্পাদনা' : 'নতুন ব্যবহারকারী' ?></h3>
  <form method="post">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <div class="form-grid">
      <div class="field"><label>নাম</label><input type="text" name="name" value="<?= esc($edit['name'] ?? '') ?>" required></div>
      <div class="field"><label>ইমেইল</label><input type="email" name="email" value="<?= esc($edit['email'] ?? '') ?>"></div>
      <div class="field"><label>মোবাইল</label><input type="tel" name="phone" value="<?= esc($edit['phone'] ?? '') ?>"></div>
      <div class="field"><label>পাসওয়ার্ড (খালি রাখলে আগেরটি থাকবে)</label><input type="password" name="password"></div>
      <div class="field"><label>ভূমিকা</label>
        <select name="role">
          <?php foreach (['admin','teacher','student'] as $r): ?><option value="<?= $r ?>" <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>শ্রেণি</label><input type="text" name="class" value="<?= esc($edit['class'] ?? '') ?>"></div>
      <div class="field"><label>শাখা</label><input type="text" name="section" value="<?= esc($edit['section'] ?? '') ?>"></div>
      <div class="field"><label>রোল</label><input type="text" name="roll" value="<?= esc($edit['roll'] ?? '') ?>"></div>
      <div class="field full"><label>শিক্ষার্থী (শিক্ষার্থী অ্যাকাউন্টের জন্য)</label>
        <select name="student_id">
          <option value="0">— নেই —</option>
          <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($edit['student_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?> (ID <?= (int)$s['id'] ?>)</option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="btn gold" type="submit">সেভ করুন</button>
    <?php if ($edit): ?><a class="btn" href="users.php">বাতিল</a><?php endif; ?>
  </form>
</div>
<div class="panel">
  <h3>ব্যবহারকারীগণ (<?= bn(count($rows)) ?> জন)</h3>
  <table>
    <tr><th>নাম</th><th>ইমেইল</th><th>ফোন</th><th>ভূমিকা</th><th>শ্রেণি / রোল</th><th>কার্যক্রম</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= esc($r['name']) ?></td><td><?= esc($r['email']) ?></td><td><?= esc($r['phone']) ?></td>
      <td><?= esc($r['role']) ?></td><td><?= esc($r['class'] ? 'শ্রেণি ' . bn($r['class']) . ' / রোল ' . bn($r['roll']) : '—') ?></td>
      <td>
        <a class="btn small" href="users.php?edit=<?= (int)$r['id'] ?>">সম্পাদনা</a>
        <a class="btn small danger" href="users.php?delete=<?= (int)$r['id'] ?>" onclick="return confirm('নিশ্চিতভাবে মুছতে চান?')">মুছুন</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
