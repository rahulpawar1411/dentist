<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('loyalty');
$message='';
$patients=getPatients();
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_loyalty'])){
 $patient=findItemById($patients,(string)($_POST['patient_code']??''));
 if(!$patient){ $message='Please select a patient.'; }
 else {
  $code=nextCode('loyalty_accounts','loyalty_code','LOY');
  $ok=dbInsert('INSERT INTO loyalty_accounts (loyalty_code,patient_code,patient_name,referral_source,points,status,reward_earned,reward_redeemed) VALUES (?,?,?,?,?,?,?,?)',[$code,$patient['id'],$patient['name'],trim((string)($_POST['referral_source']??'')),(int)($_POST['points']??0),(string)($_POST['status']??'Active'),(float)($_POST['reward_earned']??0),(float)($_POST['reward_redeemed']??0)]);
  $message=$ok ? 'Loyalty account saved.' : 'Could not save loyalty account.';
  auditLog('create','loyalty_accounts',$code,$patient['name']);
 }
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_loyalty'])){ dbExec('DELETE FROM loyalty_accounts WHERE id=?',[(int)($_POST['id']??0)]); $message='Loyalty account removed.'; }
$list=getLoyaltyAccounts();
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4"><h2 class="mb-1">Loyalty & referral program</h2><p class="text-muted mb-0">Word §4.2 — track points, rewards earned/redeemed, referral source.</p></div>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Add loyalty account</h5>
<form method="post"><label class="form-label">Patient</label><select name="patient_code" class="form-select mb-3" required><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>"><?=htmlspecialchars($p['name'])?></option><?php endforeach; ?></select>
<input type="hidden" name="patient_code" value="">
<label class="form-label">Referral source</label><input name="referral_source" class="form-control mb-3" placeholder="Friend referral / Instagram">
<label class="form-label">Points</label><input type="number" name="points" class="form-control mb-3" value="100">
<label class="form-label">Reward earned ₹</label><input type="number" step="0.01" name="reward_earned" class="form-control mb-3" value="0">
<label class="form-label">Reward redeemed ₹</label><input type="number" step="0.01" name="reward_redeemed" class="form-control mb-3" value="0">
<select name="status" class="form-select mb-3"><option>Active</option><option>Pending Approval</option><option>Expired</option></select>
<button name="save_loyalty" class="btn btn-primary w-100">Save loyalty</button></form></div></div></div>
<div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Loyalty accounts</h5>
<table class="table"><thead><tr><th>ID</th><th>Patient</th><th>Source</th><th>Points</th><th>Earned</th><th>Redeemed</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($list as $l): ?><tr><td><?=htmlspecialchars((string)($l['loyalty_code'] ?? $l['id'] ?? ''))?></td><td><?=htmlspecialchars((string)($l['patient_name']??''))?></td><td><?=htmlspecialchars((string)($l['referral_source']??''))?></td><td><?= (int)($l['points']??0)?></td><td><?=formatINR((float)($l['reward_earned']??0))?></td><td><?=formatINR((float)($l['reward_redeemed']??0))?></td><td><span class="badge bg-light text-dark"><?=htmlspecialchars((string)($l['status']??'Active'))?></span></td><td><form method="post" class="d-inline" onsubmit="return confirm('Delete?');"><input type="hidden" name="id" value="<?= (int)($l['id']??0)?>"><button name="delete_loyalty" value="1" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table><?php if(empty($list)): ?><p class="text-muted">No loyalty accounts yet.</p><?php endif; ?>
</div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
