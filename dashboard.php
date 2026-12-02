<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();

$stats = getDashboardStats();
$patients = getPatients();
$appointments = getAppointments();
$recentInvoices = array_slice(getInvoices(), 0, 5);

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Clinic Overview</h2>
        <p class="text-muted mb-0">Daily operational insights for the dental practice.</p>
    </div>
    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Live data</span>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Patients</span>
            <strong><?= (int) $stats['patients'] ?></strong>
            <small>Registered</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Appointments</span>
            <strong><?= (int) $stats['appointments_today'] ?></strong>
            <small>Today</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Revenue</span>
            <strong><?= formatINR((float) $stats['monthly_revenue']) ?></strong>
            <small>This month</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Follow-ups</span>
            <strong><?= (int) $stats['follow_ups'] ?></strong>
            <small>Pending</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Upcoming appointments</h5>
                    <a href="appointments.php" class="btn btn-sm btn-outline-primary">View all</a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($appointments, 0, 5) as $appointment): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($appointment['patient_name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($appointment['doctor'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($appointment['date'] ?? '')) ?> at <?= htmlspecialchars((string) ($appointment['time'] ?? '')) ?></td>
                                    <td><span class="badge bg-success-subtle text-success"><?= htmlspecialchars((string) ($appointment['status'] ?? 'Pending')) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Patient list</h5>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($patients, 0, 5) as $patient): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars((string) ($patient['phone'] ?? '')) ?></div>
                                </div>
                                <span class="badge bg-light text-dark"><?= htmlspecialchars((string) ($patient['status'] ?? 'Active')) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mt-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Recent billing</h5>
            <a href="billing.php" class="btn btn-sm btn-outline-primary">Open billing</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentInvoices as $invoice): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($invoice['id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string) ($invoice['patient_name'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string) ($invoice['date'] ?? '')) ?></td>
                            <td><?= formatINR((float) ($invoice['total'] ?? 0)) ?></td>
                            <td><span class="badge bg-info-subtle text-info"><?= htmlspecialchars((string) ($invoice['status'] ?? 'Pending')) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
