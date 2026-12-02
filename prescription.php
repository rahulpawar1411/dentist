<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('prescription');
$message='';
$patients=getPatients();
$selected=$_GET['patient_code'] ?? ($patients[0]['id'] ?? '');
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_rx'])){
 dbExec('INSERT INTO prescriptions (patient_code,medicine,dosage,frequency,duration,instructions,doctor_name,status) VALUES (?,?,?,?,?,?,?,?)',[$_POST['patient_code'],$_POST['medicine'],$_POST['dosage']??'',$_POST['frequency']??'',$_POST['duration']??'',$_POST['instructions']??'',$_POST['doctor_name']??'',$_POST['status']??'Approved']);
 auditLog('create','prescriptions',$_POST['patient_code'],$_POST['medicine']);
 $message='Prescription saved.';
 $selected=$_POST['patient_code'];
}
if(isset($_GET['del'])){ dbExec('DELETE FROM prescriptions WHERE id=?',[(int)$_GET['del']]); header('Location: prescription.php?patient_code='.urlencode($selected)); exit; }
$list=dbRows('SELECT * FROM prescriptions WHERE patient_code=? ORDER BY created_at DESC',[$selected]);
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4"><h2 class="mb-1">Prescriptions</h2><p class="text-muted mb-0">Word §3.6 — create, save and print digital prescriptions. Only Approved shows in patient portal.</p></div>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>New prescription</h5>
<form method="post"><label class="form-label">Patient</label><select name="patient_code" class="form-select mb-3"><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>" <?=($p['id']==$selected?'selected':'')?>><?=htmlspecialchars($p['name'])?></option><?php endforeach; ?></select>
<label class="form-label">Medicine</label><input name="medicine" class="form-control mb-3" required placeholder="e.g. Amoxicillin 500mg">
<div class="row g-2 mb-3"><div class="col-6"><input name="dosage" class="form-control" placeholder="Dosage e.g. 1 tablet"></div><div class="col-6"><input name="frequency" class="form-control" placeholder="Frequency e.g. Twice daily"></div></div>
<input name="duration" class="form-control mb-3" placeholder="Duration e.g. 5 days">
<textarea name="instructions" class="form-control mb-3" rows="2" placeholder="Instructions"></textarea>
<input name="doctor_name" class="form-control mb-3" value="<?=htmlspecialchars((string)(currentUser()['name']??''))?>" placeholder="Doctor">
<select name="status" class="form-select mb-3"><option>Approved</option><option>Draft</option></select>
<button name="save_rx" class="btn btn-primary w-100">Save prescription</button></form></div></div></div>
<div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><div class="d-flex justify-content-between"><h5>For <?=htmlspecialchars($selected)?></h5><button class="btn btn-outline-secondary btn-sm" onclick="window.print()">Print</button></div>
<form method="get" class="mb-3"><select name="patient_code" class="form-select" onchange="this.form.submit()"><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>" <?=($p['id']==$selected?'selected':'')?>><?=htmlspecialchars($p['name'])?></option><?php endforeach; ?></select></form>
<?php foreach($list as $r): ?><div class="border rounded p-3 mb-3"><div class="d-flex justify-content-between"><strong><?=htmlspecialchars($r['medicine'])?></strong><span class="badge bg-success-subtle text-success"><?=htmlspecialchars($r['status'])?></span></div><div class="small text-muted"><?=htmlspecialchars($r['dosage']??'')?> • <?=htmlspecialchars($r['frequency']??'')?> • <?=htmlspecialchars($r['duration']??'')?> • <?=htmlspecialchars($r['doctor_name']??'')?> • <?=htmlspecialchars($r['created_at'])?></div><div><?=htmlspecialchars($r['instructions']??'')?></div><a href="prescription.php?del=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-danger mt-2" onclick="return confirm('Delete?')">Delete</a></div><?php endforeach; ?>
<?php if(empty($list)): ?><p class="text-muted">No prescriptions for this patient yet.</p><?php endif; ?>
</div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
