<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('inventory');
$message='';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_item'])){
 dbExec('INSERT INTO inventory (item_name,stock,supplier,expiry_date) VALUES (?,?,?,?)',[$_POST['item_name'],(int)$_POST['stock'],$_POST['supplier']??'',$_POST['expiry_date']?:null]);
 auditLog('create','inventory',null,$_POST['item_name']);
 $message='Item added.';
}
if(isset($_GET['del'])){ dbExec('DELETE FROM inventory WHERE id=?',[(int)$_GET['del']]); header('Location: inventory.php'); exit; }
if(isset($_GET['add'])){ $id=(int)$_GET['add']; dbExec('UPDATE inventory SET stock=stock+1 WHERE id=?',[$id]); header('Location: inventory.php'); exit; }
$list=dbRows('SELECT * FROM inventory ORDER BY item_name');
$low=array_filter($list, fn($i)=>(int)($i['stock']??0)<10);
include __DIR__ . '/includes/header.php';
?>
<div class="mb-4"><h2 class="mb-1">Inventory & supplier management</h2><p class="text-muted mb-0">Word §3.9 — medicines, dental materials, stock, supplier, expiry alerts.</p></div>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<?php if(!empty($low)): ?><div class="alert alert-warning">Low stock (below 10): <?= count($low) ?> item(s)</div><?php endif; ?>
<div class="row g-4"><div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Add item</h5>
<form method="post"><label class="form-label">Item name</label><input name="item_name" class="form-control mb-3" required placeholder="e.g. Composite resin">
<label class="form-label">Stock</label><input type="number" name="stock" class="form-control mb-3" value="0">
<label class="form-label">Supplier</label><input name="supplier" class="form-control mb-3">
<label class="form-label">Expiry date</label><input type="date" name="expiry_date" class="form-control mb-3">
<button name="save_item" class="btn btn-primary w-100">Add item</button></form></div></div></div>
<div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5>Stock list</h5>
<table class="table"><thead><tr><th>Item</th><th>Stock</th><th>Supplier</th><th>Expiry</th><th>Action</th></tr></thead><tbody>
<?php foreach($list as $i): ?><tr class="<?= (int)$i['stock']<10?'table-warning':'' ?>"><td><?=htmlspecialchars($i['item_name'])?></td><td><?= (int)$i['stock']?></td><td><?=htmlspecialchars($i['supplier']??'')?></td><td><?=htmlspecialchars($i['expiry_date']??'')?></td><td><a href="inventory.php?add=<?= (int)$i['id']?>" class="btn btn-sm btn-outline-success">+1</a> <a href="inventory.php?del=<?= (int)$i['id']?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')">Delete</a></td></tr><?php endforeach; ?>
<?php if(empty($list)): ?><tr><td colspan="5" class="text-muted">No inventory yet. Add medicines/materials.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
