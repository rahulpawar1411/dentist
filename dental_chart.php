<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('chart');
$message='';
$patients=getPatients();
$selected=$_GET['patient_code'] ?? ($patients[0]['id'] ?? '');
$selectedTooth=$_GET['tooth'] ?? '11';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_chart'])){
 dbExec('INSERT INTO dental_chart (patient_code,tooth_no,`condition`,notes,doctor_name,chart_date) VALUES (?,?,?,?,?,?)',[$_POST['patient_code'],$_POST['tooth_no'],$_POST['condition'],$_POST['notes'] ?? '',$_POST['doctor_name'] ?? '',$_POST['chart_date'] ?? date('Y-m-d')]);
 auditLog('create','dental_chart',$_POST['patient_code'],$_POST['tooth_no']);
 $message='Chart saved for tooth '.$_POST['tooth_no'];
 $selected=$_POST['patient_code']; $selectedTooth=$_POST['tooth_no'];
}
$entries=dbRows('SELECT * FROM dental_chart WHERE patient_code=? ORDER BY chart_date DESC',[$selected]);
$entryMap=[]; foreach($entries as $e){ $entryMap[(string)$e['tooth_no']]=$e; }
$teeth=[18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28,38,37,36,35,34,33,32,31,41,42,43,44,45,46,47,48];
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4"><h2 class="mb-1">Dental charting</h2><p class="text-muted mb-0">Word §3.4 — tooth-wise chart (FDI 11-48). Click a tooth, save condition.</p></div>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body"><form method="get" class="row g-3 align-items-end"><div class="col-md-8"><label class="form-label">Patient</label><select name="patient_code" class="form-select" onchange="this.form.submit()"><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>" <?=($p['id']==$selected?'selected':'')?>><?=htmlspecialchars($p['name'])?> (<?=htmlspecialchars($p['id'])?>)</option><?php endforeach; ?></select></div><div class="col-md-4"><span class="badge bg-success-subtle text-success px-3 py-2">Chart for <?=htmlspecialchars($selected)?></span></div></form></div></div>
<div class="row g-4">
<div class="col-lg-7"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Upper jaw</h5><div class="d-flex flex-wrap gap-2 mb-4"><?php foreach(array_slice($teeth,0,16) as $t): $c=$entryMap[(string)$t]['condition'] ?? 'Healthy'; ?><a href="dental_chart.php?patient_code=<?=urlencode($selected)?>&tooth=<?= $t ?>" class="btn <?=($t==(int)$selectedTooth?'btn-primary':'btn-outline-primary')?>"><?= $t ?><small class="d-block" style="font-size:9px"><?=htmlspecialchars($c)?></small></a><?php endforeach; ?></div><h5>Lower jaw</h5><div class="d-flex flex-wrap gap-2"><?php foreach(array_slice($teeth,16) as $t): $c=$entryMap[(string)$t]['condition'] ?? 'Healthy'; ?><a href="dental_chart.php?patient_code=<?=urlencode($selected)?>&tooth=<?= $t ?>" class="btn <?=($t==(int)$selectedTooth?'btn-primary':'btn-outline-primary')?>"><?= $t ?><small class="d-block" style="font-size:9px"><?=htmlspecialchars($c)?></small></a><?php endforeach; ?></div>
<h5 class="mt-4">History</h5><?php foreach($entries as $e): ?><div class="border rounded p-2 mb-2"><strong>Tooth <?=htmlspecialchars($e['tooth_no'])?></strong> — <?=htmlspecialchars($e['condition'])?> <small class="text-muted"><?=htmlspecialchars($e['chart_date'])?> by <?=htmlspecialchars($e['doctor_name']??'')?></small><div class="small"><?=htmlspecialchars($e['notes']??'')?></div></div><?php endforeach; ?><?php if(empty($entries)): ?><p class="text-muted">No chart entries yet.</p><?php endif; ?>
</div></div></div>
<div class="col-lg-5"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Tooth <?=htmlspecialchars($selectedTooth)?> — <?=htmlspecialchars($entryMap[(string)$selectedTooth]['condition'] ?? 'Healthy')?></h5>
<form method="post"><input type="hidden" name="patient_code" value="<?=htmlspecialchars($selected)?>"><input type="hidden" name="tooth_no" value="<?=htmlspecialchars($selectedTooth)?>">
<label class="form-label">Condition</label><select name="condition" class="form-select mb-3"><option>Healthy</option><option>Caries</option><option>Crown</option><option>Implant</option><option>Filling</option><option>Root Canal</option><option>Extraction Needed</option><option>Missing</option></select>
<label class="form-label">Doctor</label><input type="text" name="doctor_name" class="form-control mb-3" value="<?=htmlspecialchars((string)(currentUser()['name']??''))?>">
<label class="form-label">Date</label><input type="date" name="chart_date" class="form-control mb-3" value="<?=date('Y-m-d')?>">
<label class="form-label">Notes</label><textarea name="notes" class="form-control mb-3" rows="3"><?=htmlspecialchars((string)($entryMap[(string)$selectedTooth]['notes']??''))?></textarea>
<button name="save_chart" class="btn btn-primary w-100">Save chart entry</button></form></div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
