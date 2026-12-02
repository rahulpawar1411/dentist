<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('portal');

$patients = getPatients();
$selectedPatientId = $_GET['patient_id'] ?? ($patients[0]['id'] ?? '');
$portal = getPatientPortalData((string) $selectedPatientId);
$patient = $portal['patient'] ?? null;
$appointments = $portal['appointments'] ?? [];
$history = $portal['history'] ?? [];
$invoices = $portal['invoices'] ?? [];
$familyAccounts = $portal['family_accounts'] ?? [];

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h2 class="mb-1">Patient portal</h2>
        <p class="text-muted mb-0">Approved treatment history, invoices, reminder status, and family access visibility.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <label class="form-label">Select patient</label>
                <form method="get" action="portal.php">
                    <select name="patient_id" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($patients as $item): ?>
                            <option value="<?= htmlspecialchars((string) ($item['id'] ?? '')) ?>" <?= ((string) ($item['id'] ?? '') === (string) $selectedPatientId) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) ($item['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="badge bg-success-subtle text-success px-3 py-2">Portal access: Approved</span>
            </div>
        </div>
    </div>
</div>

<?php if ($patient): ?>
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted">Patient</small>
                    <h5 class="mt-2 mb-1"><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></h5>
                    <div class="small text-muted">ID: <?= htmlspecialchars((string) ($patient['id'] ?? '')) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted">Upcoming visits</small>
                    <h4 class="mt-2 mb-0"><?= count($appointments) ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted">Approved prescriptions</small>
                    <h4 class="mt-2 mb-0"><?= count(array_filter($history, static fn ($entry) => trim((string) ($entry['medications'] ?? '')) !== '')) ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted">Outstanding balance</small>
                    <h4 class="mt-2 mb-0"><?= formatINR(array_reduce($invoices, static fn ($total, $invoice) => $total + ((strtolower((string) ($invoice['status'] ?? '')) === 'paid') ? 0 : (float) ($invoice['total'] ?? 0)), 0.0)) ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Appointments & follow-ups</h5>
                    <?php if (empty($appointments)): ?>
                        <div class="alert alert-light border mb-0">No appointments available for this patient.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($appointments as $appointment): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between gap-2 flex-wrap">
                                        <div>
                                            <strong><?= htmlspecialchars((string) ($appointment['date'] ?? '')) ?> | <?= htmlspecialchars((string) ($appointment['time'] ?? '')) ?></strong>
                                            <div class="text-muted small"><?= htmlspecialchars((string) ($appointment['type'] ?? 'Consultation')) ?> with <?= htmlspecialchars((string) ($appointment['doctor'] ?? '')) ?></div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success"><?= htmlspecialchars((string) ($appointment['status'] ?? 'Confirmed')) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Approved prescriptions & treatment history</h5>
                    <?php if (empty($history)): ?>
                        <div class="alert alert-light border mb-0">No approved treatment history is available yet.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($history as $entry): ?>
                                <div class="list-group-item px-0">
                                    <strong><?= htmlspecialchars((string) ($entry['date'] ?? '')) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars((string) ($entry['treatment_name'] ?? 'General treatment')) ?></div>
                                    <div class="small mt-1"><strong>Prescription:</strong> <?= htmlspecialchars((string) ($entry['medications'] ?? 'No medication recorded')) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Invoices & receipts</h5>
                    <?php if (empty($invoices)): ?>
                        <div class="alert alert-light border mb-0">No invoice records are currently shared.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices as $invoice): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($invoice['date'] ?? '')) ?></td>
                                            <td><?= formatINR((float) ($invoice['total'] ?? 0)) ?></td>
                                            <td><?= htmlspecialchars((string) ($invoice['status'] ?? 'Pending')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="mb-3">Family account access</h5>
                    <?php if (empty($familyAccounts)): ?>
                        <div class="alert alert-light border mb-0">No linked family account has been granted access.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($familyAccounts as $account): ?>
                                <div class="list-group-item px-0">
                                    <strong><?= htmlspecialchars((string) ($account['guardian_name'] ?? '')) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars((string) ($account['relationship'] ?? 'Family')) ?></div>
                                    <div class="small mt-1"><?= htmlspecialchars((string) ($account['permissions'] ?? '')) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
