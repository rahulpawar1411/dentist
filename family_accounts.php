<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('family');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_family'])) {
    deleteFamilyAccount((string) ($_POST['id'] ?? ''));
    $message = 'Family access removed.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_family'])) {
    $message = createFamilyAccount($_POST) ? 'Family access saved.' : 'Could not save: choose a patient and enter guardian name.';
}
$familyAccounts = getFamilyAccounts();
$patients = getPatients();
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Family account access</h2>
        <p class="text-muted mb-0">Link authorized family members with specific access permissions while keeping each patient record separate.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Add family access</h5>
                <form method="post" action="family_accounts.php">
                    <div class="mb-3">
                        <label class="form-label">Patient</label>
                        <select name="patient_id" class="form-select" required>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= htmlspecialchars((string) ($patient['id'] ?? '')) ?>"><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Guardian / authorized person</label>
                        <input type="text" name="guardian_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Relationship</label>
                        <input type="text" name="relationship" class="form-control" placeholder="Mother, Father, Spouse" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Permissions</label>
                        <textarea name="permissions" class="form-control" rows="3">View appointments and invoices</textarea>
                    </div>
                    <button type="submit" name="save_family" value="1" class="btn btn-primary w-100">Save access</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Linked family access</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Guardian</th>
                                <th>Relation</th>
                                <th>Permissions</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($familyAccounts as $account): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($account['patient_name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($account['guardian_name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($account['relationship'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($account['permissions'] ?? '')) ?></td>
                                    <td><span class="badge bg-success-subtle text-success"><?= htmlspecialchars((string) ($account['status'] ?? 'Active')) ?></span></td>
                                    <td>
                                        <form method="post" action="family_accounts.php" class="d-inline" onsubmit="return confirm('Remove this family access?');"><input type="hidden" name="id" value="<?= htmlspecialchars((string) ($account['id'] ?? '')) ?>"><button type="submit" name="delete_family" value="1" class="btn btn-sm btn-outline-danger">Delete</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
