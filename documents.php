<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('documents');
$message='';
$patients=getPatients();
$selected=$_GET['patient_code'] ?? ($patients[0]['id'] ?? '');
$uploadDir=__DIR__.'/uploads';
if(!is_dir($uploadDir)) mkdir($uploadDir,0777,true);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['doc']) && $_FILES['doc']['error']===UPLOAD_ERR_OK){
 $code=preg_replace('/[^A-Za-z0-9_-]/','_', (string)$_POST['patient_code']);
 $dir=$uploadDir.'/'.$code;
 if(!is_dir($dir)) mkdir($dir,0777,true);
 $name=basename($_FILES['doc']['name']);
 $safe=preg_replace('/[^A-Za-z0-9._-]/','_', $name);
 $path=$dir.'/'.$safe;
 if(move_uploaded_file($_FILES['doc']['tmp_name'],$path)){
  dbExec('INSERT INTO documents (patient_code,file_name,file_type) VALUES (?,?,?)',[$_POST['patient_code'],$safe,$_FILES['doc']['type'] ?? '']);
  auditLog('upload','documents',$_POST['patient_code'],$safe);
  $message='Uploaded: '.$safe;
 } else { $message='Upload failed.'; }
 $selected=$_POST['patient_code'];
}
if(isset($_GET['del'])){ $r=dbRows('SELECT * FROM documents WHERE id=?',[(int)$_GET['del']]); if(!empty($r)){ $f=$uploadDir.'/'.preg_replace('/[^A-Za-z0-9_-]/','_', (string)$r[0]['patient_code']).'/'.basename($r[0]['file_name']); if(file_exists($f)) unlink($f); dbExec('DELETE FROM documents WHERE id=?',[(int)$_GET['del']]); } header('Location: documents.php?patient_code='.urlencode($selected)); exit; }
$list=dbRows('SELECT * FROM documents WHERE patient_code=? ORDER BY created_at DESC',[$selected]);
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4"><h2 class="mb-1">Patient documents & imaging</h2><p class="text-muted mb-0">Word §3.7 — upload X-rays, reports, consent forms per patient.</p></div>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Upload document</h5>
<form method="post" enctype="multipart/form-data"><label class="form-label">Patient</label><select name="patient_code" class="form-select mb-3"><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>" <?=($p['id']==$selected?'selected':'')?>><?=htmlspecialchars($p['name'])?></option><?php endforeach; ?></select>
<input type="file" name="doc" class="form-control mb-3" required><button class="btn btn-primary w-100">Upload</button></form></div></div></div>
<div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Files for <?=htmlspecialchars($selected)?></h5>
<form method="get" class="mb-3"><select name="patient_code" class="form-select" onchange="this.form.submit()"><?php foreach($patients as $p): ?><option value="<?=htmlspecialchars($p['id'])?>" <?=($p['id']==$selected?'selected':'')?>><?=htmlspecialchars($p['name'])?></option><?php endforeach; ?></select></form>
<?php foreach($list as $d): ?><div class="d-flex justify-content-between border rounded p-2 mb-2"><span><?=htmlspecialchars($d['file_name'])?> <small class="text-muted"><?=htmlspecialchars($d['created_at'])?></small></span><span><a href="uploads/<?=urlencode($selected)?>/<?=urlencode((string)$d['file_name'])?>" target="_blank" class="btn btn-sm btn-outline-primary">View</a> <a href="documents.php?del=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete file?')">Delete</a></span></div><?php endforeach; ?>
<?php if(empty($list)): ?><p class="text-muted">No documents uploaded yet.</p><?php endif; ?>
</div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
