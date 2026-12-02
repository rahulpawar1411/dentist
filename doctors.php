<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('doctors');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_doctor'])) {
    $doctorData = [
        'name' => $_POST['name'] ?? '',
        'specialty' => $_POST['specialty'] ?? '',
        'status' => $_POST['status'] ?? 'Available',
        'base_salary' => $_POST['base_salary'] ?? 0,
        'consultation_fee' => $_POST['consultation_fee'] ?? 0,
        'commission_percent' => $_POST['commission_percent'] ?? 0,
    ];

    if (!empty($_POST['doctor_id'])) {
        updateDoctor((string) $_POST['doctor_id'], $doctorData);
    } else {
        createDoctor($doctorData);
    }

    header('Location: doctors.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    deleteDoctor((string) $_GET['id']);
    header('Location: doctors.php');
    exit;
}

$doctors = getDoctors();
$editDoctor = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && !empty($_GET['id'])) {
    $editDoctor = findDoctorById((string) $_GET['id']);
}

$summary = getDoctorPayrollSummary();

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1">Doctors and staff</h2>
        <p class="text-muted mb-0">Add doctors, set salaries, consultation fees, and track monthly payouts.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Doctors</span>
            <strong><?= count($doctors) ?></strong>
            <small>Total team</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Monthly salary</span>
            <strong><?= formatINR(array_reduce($doctors, static fn($total, $doctor) => $total + (float) ($doctor['base_salary'] ?? 0), 0.0)) ?></strong>
            <small>Base pay</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Consultation fees</span>
            <strong><?= formatINR(array_reduce($summary, static fn($total, $doctor) => $total + (float) ($doctor['consultation_revenue'] ?? 0), 0.0)) ?></strong>
            <small>Generated</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Net payout</span>
            <strong><?= formatINR(array_reduce($summary, static fn($total, $doctor) => $total + (float) ($doctor['net_payable'] ?? 0), 0.0)) ?></strong>
            <small>Doctors due</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3"><?= $editDoctor ? 'Edit doctor' : 'Add new doctor' ?></h5>
                <form method="post" action="doctors.php">
                    <input type="hidden" name="doctor_id" value="<?= htmlspecialchars((string) ($editDoctor['id'] ?? '')) ?>">
                    <div class="mb-3">
                        <label class="form-label">Doctor name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string) ($editDoctor['name'] ?? '')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specialty</label>
                        <input type="text" name="specialty" class="form-control" value="<?= htmlspecialchars((string) ($editDoctor['specialty'] ?? '')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['Available', 'Busy', 'On leave'] as $status): ?>
                                <option value="<?= $status ?>" <?= (($editDoctor['status'] ?? 'Available') === $status) ? 'selected' : '' ?>><?= $status ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Base salary</label>
                            <input type="number" min="0" step="0.01" name="base_salary" class="form-control" value="<?= htmlspecialchars((string) ($editDoctor['base_salary'] ?? 0)) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Consult fee</label>
                            <input type="number" min="0" step="0.01" name="consultation_fee" class="form-control" value="<?= htmlspecialchars((string) ($editDoctor['consultation_fee'] ?? 0)) ?>" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Commission %</label>
                        <input type="number" min="0" max="100" step="0.01" name="commission_percent" class="form-control" value="<?= htmlspecialchars((string) ($editDoctor['commission_percent'] ?? 0)) ?>">
                    </div>
                    <button type="submit" name="save_doctor" class="btn btn-primary w-100 mt-4"><?= $editDoctor ? 'Update doctor' : 'Save doctor' ?></button>
                    <?php if ($editDoctor): ?>
                        <a href="doctors.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Doctor directory</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Specialty</th>
                                <th>Monthly salary</th>
                                <th>Consult fee</th>
                                <th>Visits</th>
                                <th>Net payable</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summary as $doctor): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars((string) ($doctor['status'] ?? 'Available')) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($doctor['specialty'] ?? '')) ?></td>
                                    <td><?= formatINR((float) ($doctor['base_salary'] ?? 0)) ?></td>
                                    <td><?= formatINR((float) ($doctor['consultation_fee'] ?? 0)) ?></td>
                                    <td><?= (int) ($doctor['appointment_count'] ?? 0) ?></td>
                                    <td><?= formatINR((float) ($doctor['net_payable'] ?? 0)) ?></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="doctors.php?action=edit&id=<?= urlencode((string) ($doctor['id'] ?? '')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <a href="doctors.php?action=delete&id=<?= urlencode((string) ($doctor['id'] ?? '')) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this doctor?');">Delete</a>
                                        </div>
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
