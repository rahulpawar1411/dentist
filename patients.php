<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('patients');

$message = '';
$editPatient = null;
$viewPatient = null;
$patientHistory = [];

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    deletePatient((string) $_GET['id']);
    header('Location: patients.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editPatient = findItemById(getPatients(), (string) $_GET['id']);
}

if (isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['id'])) {
    $viewPatient = findItemById(getPatients(), (string) $_GET['id']);
    if ($viewPatient) {
        $patientHistory = getPatientHistory((string) ($viewPatient['id'] ?? ''), (string) ($viewPatient['name'] ?? ''));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_patient'])) {
    $payload = [
        'name' => $_POST['name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'email' => $_POST['email'] ?? '',
        'dob' => $_POST['dob'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'emergency_contact' => $_POST['emergency_contact'] ?? '',
        'allergies' => $_POST['allergies'] ?? '',
        'medical_history' => $_POST['medical_history'] ?? '',
        'notes' => $_POST['notes'] ?? '',
        'status' => $_POST['status'] ?? 'Active',
    ];
    $excludeId = !empty($_POST['id']) ? (string) $_POST['id'] : null;
    $duplicate = findDuplicatePatient(trim((string) $payload['phone']), trim((string) $payload['email']), $excludeId);
    if ($duplicate) {
        $message = 'Duplicate patient: ' . $duplicate['name'] . ' (' . $duplicate['id'] . ') already exists with same phone/email.';
    } elseif (!empty($_POST['id'])) {
        updatePatient((string) $_POST['id'], $payload);
        $message = 'Patient updated successfully.';
    } else {
        createPatient($payload);
        $message = 'Patient added successfully.';
    }
    if (!$duplicate) {
        $editPatient = null;
    }
}

$searchQuery = trim((string) ($_GET['search'] ?? ''));
$patients = searchPatients($searchQuery);
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$pagination = paginateItems($patients, $page, 8);
$patients = $pagination['items'];

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Patient management</h2>
        <p class="text-muted mb-0">Register and track patient history with dental care notes.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($viewPatient): ?>
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-3">
                        <div>
                            <h4 class="mb-1"><?= htmlspecialchars((string) ($viewPatient['name'] ?? '')) ?></h4>
                            <p class="text-muted mb-0">Patient history and previous treatments</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="patients.php" class="btn btn-outline-secondary">Back</a>
                            <a href="patients.php?action=edit&id=<?= urlencode((string) ($viewPatient['id'] ?? '')) ?>" class="btn btn-primary">Edit patient</a>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="p-3 rounded-4 bg-light">
                                <small class="text-muted d-block">Patient ID</small>
                                <strong><?= htmlspecialchars((string) ($viewPatient['id'] ?? '')) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 rounded-4 bg-light">
                                <small class="text-muted d-block">Visits</small>
                                <strong><?= count($patientHistory) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 rounded-4 bg-light">
                                <small class="text-muted d-block">Last visit</small>
                                <strong><?= !empty($patientHistory) ? htmlspecialchars((string) ($patientHistory[0]['date'] ?? '')) : 'No visits yet' ?></strong>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 rounded-4 bg-light">
                                <small class="text-muted d-block">Status</small>
                                <strong><?= htmlspecialchars((string) ($viewPatient['status'] ?? 'Active')) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h5 class="mb-3">Visit history</h5>
                    <?php if (empty($patientHistory)): ?>
                        <div class="alert alert-light border mb-0">No visits recorded for this patient yet.</div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($patientHistory as $entry): ?>
                                <div class="border rounded-4 p-3 mb-3 bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <div>
                                            <strong><?= htmlspecialchars((string) ($entry['date'] ?? '')) ?> at <?= htmlspecialchars((string) ($entry['time'] ?? '')) ?></strong>
                                            <span class="badge bg-primary-subtle text-primary ms-2"><?= htmlspecialchars((string) ($entry['type'] ?? 'Consultation')) ?></span>
                                        </div>
                                        <span class="badge bg-success-subtle text-success"><?= htmlspecialchars((string) ($entry['status'] ?? 'Pending')) ?></span>
                                    </div>
                                    <p class="mb-2"><strong>Doctor:</strong> <?= htmlspecialchars((string) ($entry['doctor'] ?? '')) ?></p>
                                    <p class="mb-2"><strong>Treatment:</strong> <?= htmlspecialchars((string) ($entry['treatment_name'] ?? 'Not specified')) ?></p>
                                    <p class="mb-2"><strong>Medicines prescribed:</strong> <?= htmlspecialchars((string) ($entry['medications'] ?? 'Not specified')) ?></p>
                                    <p class="mb-0"><strong>Clinical notes:</strong> <?= htmlspecialchars((string) ($entry['notes'] ?? 'No notes added')) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3"><?= $editPatient ? 'Update patient' : 'Add new patient' ?></h5>
                <form method="post" action="patients.php">
                    <?php if ($editPatient): ?>
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($editPatient['id'] ?? '')) ?>">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Full name</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string) ($editPatient['name'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars((string) ($editPatient['phone'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars((string) ($editPatient['email'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of birth</label>
                            <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars((string) ($editPatient['dob'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <?php foreach (['Male', 'Female', 'Other'] as $gender): ?>
                                    <option value="<?= $gender ?>" <?= (($editPatient['gender'] ?? 'Male') === $gender) ? 'selected' : '' ?>><?= $gender ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Active', 'Follow-up', 'Inactive'] as $status): ?>
                                    <option value="<?= $status ?>" <?= (($editPatient['status'] ?? 'Active') === $status) ? 'selected' : '' ?>><?= $status ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Emergency contact</label>
                            <input type="text" name="emergency_contact" class="form-control" value="<?= htmlspecialchars((string) ($editPatient['emergency_contact'] ?? '')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Allergies / Medical history</label>
                            <textarea name="allergies" class="form-control" rows="2" placeholder="e.g. Penicillin allergy"><?= htmlspecialchars((string) ($editPatient['allergies'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars((string) ($editPatient['notes'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-12 d-grid gap-2">
                            <button type="submit" name="save_patient" class="btn btn-primary w-100"><?= $editPatient ? 'Update patient' : 'Save patient' ?></button>
                            <?php if ($editPatient): ?>
                                <a class="btn btn-outline-secondary w-100" href="patients.php">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Patient directory</h5>
                <form method="get" action="patients.php" class="d-flex gap-2 mb-3">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, phone, ID or email..." value="<?= htmlspecialchars($searchQuery) ?>">
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                    <?php if ($searchQuery !== ''): ?><a href="patients.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
                </form>
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <span class="text-muted small">Showing <?= $pagination['from'] ?>-<?= $pagination['to'] ?> of <?= $pagination['total'] ?> patients</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($patient['id'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($patient['phone'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($patient['email'] ?? '')) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-dark"><?= htmlspecialchars((string) ($patient['status'] ?? 'Active')) ?></span>
                                            <a href="patients.php?action=view&id=<?= urlencode((string) ($patient['id'] ?? '')) ?>" class="btn btn-sm btn-outline-info">History</a>
                                            <a href="patients.php?action=edit&id=<?= urlencode((string) ($patient['id'] ?? '')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <a href="patients.php?action=delete&id=<?= urlencode((string) ($patient['id'] ?? '')) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this patient?');">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Patient pagination" class="mt-3">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="patients.php?page=<?= max(1, $pagination['current_page'] - 1) ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="patients.php?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="patients.php?page=<?= min($pagination['total_pages'], $pagination['current_page'] + 1) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
