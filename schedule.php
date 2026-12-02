<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('schedule');
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_schedule'])) {
    dbExec('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, lunch_start, lunch_end) VALUES (?,?,?,?,?,?)', [(int)$_POST['doctor_id'], $_POST['day_of_week'], $_POST['start_time'], $_POST['end_time'], $_POST['lunch_start'] ?: null, $_POST['lunch_end'] ?: null]);
    auditLog('create','doctor_schedules', null, $_POST['day_of_week']);
    $message = 'Schedule added.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_leave'])) {
    dbExec('INSERT INTO doctor_leaves (doctor_id, leave_date, reason) VALUES (?,?,?)', [(int)$_POST['doctor_id'], $_POST['leave_date'], $_POST['reason'] ?? '']);
    $message = 'Leave added. This date will be blocked in appointments.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_holiday'])) {
    dbExec('INSERT INTO clinic_holidays (holiday_date, title) VALUES (?,?) ON DUPLICATE KEY UPDATE title=VALUES(title)', [$_POST['holiday_date'], $_POST['title'] ?? '']);
    $message = 'Holiday added.';
}
if (isset($_GET['del_schedule'])) { dbExec('DELETE FROM doctor_schedules WHERE id=?', [(int)$_GET['del_schedule']]); header('Location: schedule.php'); exit; }
if (isset($_GET['del_leave'])) { dbExec('DELETE FROM doctor_leaves WHERE id=?', [(int)$_GET['del_leave']]); header('Location: schedule.php'); exit; }
if (isset($_GET['del_holiday'])) { dbExec('DELETE FROM clinic_holidays WHERE id=?', [(int)$_GET['del_holiday']]); header('Location: schedule.php'); exit; }
$doctors = getDoctors();
$schedules = dbRows('SELECT s.*, d.name AS doctor_name FROM doctor_schedules s LEFT JOIN doctors d ON d.id=s.doctor_id ORDER BY d.name, s.day_of_week');
$leaves = dbRows('SELECT l.*, d.name AS doctor_name FROM doctor_leaves l LEFT JOIN doctors d ON d.id=l.doctor_id ORDER BY l.leave_date DESC');
$holidays = dbRows('SELECT * FROM clinic_holidays ORDER BY holiday_date');
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="mb-1">Doctor schedule & availability</h2><p class="text-muted mb-0">Word §13 — working hours, leave and holidays block appointment slots automatically.</p></div></div>
<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-4">
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body"><h5>Add schedule</h5>
<form method="post"><select name="doctor_id" class="form-select mb-2" required><?php foreach($doctors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select>
<select name="day_of_week" class="form-select mb-2"><option>Monday</option><option>Tuesday</option><option>Wednesday</option><option>Thursday</option><option>Friday</option><option>Saturday</option><option>Sunday</option></select>
<div class="row g-2 mb-2"><div class="col-6"><input type="time" name="start_time" class="form-control" value="10:00" required></div><div class="col-6"><input type="time" name="end_time" class="form-control" value="18:00" required></div></div>
<div class="row g-2 mb-3"><div class="col-6"><input type="time" name="lunch_start" class="form-control" value="13:00"></div><div class="col-6"><input type="time" name="lunch_end" class="form-control" value="14:00"></div></div>
<button name="add_schedule" class="btn btn-primary w-100">Save schedule</button></form></div></div>
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body"><h5>Add leave</h5>
<form method="post"><select name="doctor_id" class="form-select mb-2" required><?php foreach($doctors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?></select>
<input type="date" name="leave_date" class="form-control mb-2" required><input type="text" name="reason" class="form-control mb-3" placeholder="Reason">
<button name="add_leave" class="btn btn-warning w-100">Add leave</button></form></div></div>
<div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Add holiday</h5>
<form method="post"><input type="date" name="holiday_date" class="form-control mb-2" required><input type="text" name="title" class="form-control mb-3" placeholder="e.g. Diwali">
<button name="add_holiday" class="btn btn-secondary w-100">Add holiday</button></form></div></div>
</div>
<div class="col-lg-8">
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body"><h5>Weekly schedules</h5>
<table class="table"><thead><tr><th>Doctor</th><th>Day</th><th>Time</th><th>Lunch</th><th></th></tr></thead><tbody>
<?php foreach($schedules as $s): ?><tr><td><?= htmlspecialchars($s['doctor_name'] ?? $s['doctor_id']) ?></td><td><?= htmlspecialchars($s['day_of_week']) ?></td><td><?= htmlspecialchars($s['start_time']) ?> - <?= htmlspecialchars($s['end_time']) ?></td><td><?= htmlspecialchars($s['lunch_start'] ?? '') ?> - <?= htmlspecialchars($s['lunch_end'] ?? '') ?></td><td><a href="schedule.php?del_schedule=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')">Delete</a></td></tr><?php endforeach; ?>
<?php if(empty($schedules)): ?><tr><td colspan="5" class="text-muted">No schedules yet. Add one — appointments will check leave/holiday automatically.</td></tr><?php endif; ?>
</tbody></table></div></div>
<div class="row g-4"><div class="col-md-6"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Leaves</h5>
<?php foreach($leaves as $l): ?><div class="d-flex justify-content-between border rounded p-2 mb-2"><span><?= htmlspecialchars($l['doctor_name'] ?? '') ?> — <?= htmlspecialchars($l['leave_date']) ?> <small class="text-muted"><?= htmlspecialchars($l['reason'] ?? '') ?></small></span><a href="schedule.php?del_leave=<?= (int)$l['id'] ?>" class="btn btn-sm btn-outline-danger">X</a></div><?php endforeach; ?>
<?php if(empty($leaves)): ?><p class="text-muted">No leaves.</p><?php endif; ?></div></div></div>
<div class="col-md-6"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Holidays</h5>
<?php foreach($holidays as $h): ?><div class="d-flex justify-content-between border rounded p-2 mb-2"><span><?= htmlspecialchars($h['holiday_date']) ?> — <?= htmlspecialchars($h['title'] ?? '') ?></span><a href="schedule.php?del_holiday=<?= (int)$h['id'] ?>" class="btn btn-sm btn-outline-danger">X</a></div><?php endforeach; ?>
<?php if(empty($holidays)): ?><p class="text-muted">No holidays.</p><?php endif; ?></div></div></div></div>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
