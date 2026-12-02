<?php
$admin_title = 'পরীক্ষার আসন বিন্যাস';
require_once __DIR__ . '/admin-head.php';
$msg = ''; $msg_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['form'] ?? '') === 'room') {
        $ok = seating_save_room($_POST);
        $msg = $ok ? 'কক্ষ যোগ করা হয়েছে।' : 'কক্ষ যোগ করা যায়নি — সব তথ্য ঠিকভাবে দিন।';
        if (!$ok) $msg_type = 'error';
    } elseif (($_POST['form'] ?? '') === 'generate') {
        $room_ids = array_map('intval', $_POST['rooms'] ?? []);
        $res = seating_generate($_POST['exam'] ?? '', $_POST['class'] ?? '', $_POST['section'] ?? '', $room_ids);
        $n = is_array($res) ? (int)($res['assigned'] ?? 0) : (int)$res;
        $un = is_array($res) ? (int)($res['unassigned'] ?? 0) : 0;
        $msg = $n > 0 ? 'আসন বিন্যাস তৈরি হয়েছে — ' . bn($n) . ' জন শিক্ষার্থীর আসন নির্ধারণ করা হয়েছে।' . ($un > 0 ? ' কক্ষের ধারণক্ষমতা কম থাকায় ' . bn($un) . ' জনের আসন হয়নি।' : '') : 'আসন তৈরি করা যায়নি — শ্রেণিতে শিক্ষার্থী আছে কি না এবং কক্ষের ধারণক্ষমতা দেখুন।';
        if ($n <= 0) $msg_type = 'error';
    }
}
if (($_GET['del_room'] ?? '') !== '') { seating_delete_room((int)$_GET['del_room']); flash('success', 'কক্ষ মুছে ফেলা হয়েছে।'); redirect('seating.php'); }
$exams = array_values(array_unique(array_map(fn($r) => $r['exam'], seating_rooms())));
$exam = $_GET['exam'] ?? ($exams[0] ?? 'বার্ষিক পরীক্ষা');
$class = $_GET['class'] ?? '6';
$rooms = seating_rooms($exam);
$assign = seating_assignments($exam, $class);
?>
<?php if ($msg): ?><div class="imgbb-note" style="color:<?= $msg_type === 'error' ? '#991B1B' : '#065F46' ?>"><?= esc($msg) ?></div><?php endif; ?>
<div class="panel">
  <h3>কক্ষ যোগ করুন</h3>
  <form method="post">
    <input type="hidden" name="form" value="room">
    <div class="form-grid">
      <div class="field"><label>পরীক্ষা</label><input type="text" name="exam" value="<?= esc($exam) ?>" required></div>
      <div class="field"><label>কক্ষের নাম</label><input type="text" name="room_name" placeholder="যেমন: কক্ষ ১০১" required></div>
      <div class="field"><label>শ্রেণি</label><select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>">শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>শাখা</label><select name="section"><option>ক</option><option>খ</option></select></div>
      <div class="field"><label>ধারণক্ষমতা (জন)</label><input type="number" name="capacity" min="1" value="30" required></div>
      <div class="field"><label>সারি</label><input type="number" name="rows" min="1" value="6"></div>
      <div class="field"><label>কলাম</label><input type="number" name="cols" min="1" value="5"></div>
    </div>
    <button class="btn gold" type="submit">কক্ষ যোগ করুন</button>
  </form>
</div>
<div class="panel">
  <h3>আসন বিন্যাস তৈরি করুন</h3>
  <form method="get" style="margin-bottom:12px">
    <div class="form-grid">
      <div class="field"><label>পরীক্ষা</label><input type="text" name="exam" value="<?= esc($exam) ?>"></div>
      <div class="field"><label>শ্রেণি</label><select name="class"><?php foreach (['6','7','8','9','10'] as $c): ?><option value="<?= $c ?>" <?= $class === $c ? 'selected' : '' ?>>শ্রেণি <?= bn($c) ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="btn" type="submit">দেখুন</button>
  </form>
  <?php if ($rooms): ?>
  <form method="post">
    <input type="hidden" name="form" value="generate">
    <input type="hidden" name="exam" value="<?= esc($exam) ?>">
    <input type="hidden" name="class" value="<?= esc($class) ?>">
    <input type="hidden" name="section" value="ক">
    <p class="imgbb-note">কক্ষ বাছাই করুন — রোল নম্বর অনুযায়ী স্বয়ংক্রিয়ভাবে আসন বসবে।</p>
    <table>
      <tr><th></th><th>কক্ষ</th><th>শ্রেণি</th><th>ধারণক্ষমতা</th><th></th></tr>
      <?php foreach ($rooms as $rm): if ((string)$rm['class'] !== (string)$class) continue; ?>
      <tr>
        <td><input type="checkbox" name="rooms[]" value="<?= (int)$rm['id'] ?>" checked style="width:auto"></td>
        <td><?= esc($rm['room_name']) ?></td><td><?= bn($rm['class']) ?></td><td><?= bn($rm['capacity']) ?> জন</td>
        <td><a class="btn small" href="seating.php?exam=<?= urlencode($exam) ?>&class=<?= esc($class) ?>&del_room=<?= (int)$rm['id'] ?>" onclick="return confirm('কক্ষটি মুছবেন?')">মুছুন</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <button class="btn gold" type="submit">আসন বিন্যাস তৈরি করুন</button>
  </form>
  <?php else: ?><p class="empty">এই পরীক্ষার জন্য এখনো কোনো কক্ষ যোগ করা হয়নি।</p><?php endif; ?>
</div>
<div class="panel">
  <h3><?= esc($exam) ?> — শ্রেণি <?= bn($class) ?> — বিন্যস্ত আসন (<?= bn(count($assign)) ?> জন)</h3>
  <?php if ($assign): ?>
  <table>
    <tr><th>রোল</th><th>শিক্ষার্থী</th><th>কক্ষ</th><th>আসন</th></tr>
    <?php foreach ($assign as $a): ?>
    <tr><td><?= bn($a['roll']) ?></td><td><?= esc($a['student_name'] ?? '') ?></td><td><?= esc($a['room']['room_name'] ?? '—') ?></td><td><?= bn($a['seat_no']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="empty">এখনো কোনো আসন বিন্যাস তৈরি হয়নি।</p><?php endif; ?>
</div>
<?php require_once __DIR__ . '/admin-foot.php'; ?>
