<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('payroll');

$summary = getDoctorPayrollSummary();
$totalSalaryCost = array_reduce($summary, static fn($total, $doctor) => $total + (float) ($doctor['base_salary'] ?? 0), 0.0);
$totalConsultationRevenue = array_reduce($summary, static fn($total, $doctor) => $total + (float) ($doctor['consultation_revenue'] ?? 0), 0.0);
$totalNetPayable = array_reduce($summary, static fn($total, $doctor) => $total + (float) ($doctor['net_payable'] ?? 0), 0.0);

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Doctor payroll</h2>
        <p class="text-muted mb-0">Compare monthly salary, consultation income, and net payout owed to each doctor.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-box">
            <span class="label">Base salaries</span>
            <strong><?= formatINR($totalSalaryCost) ?></strong>
            <small>Monthly fixed cost</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box">
            <span class="label">Consult revenue</span>
            <strong><?= formatINR($totalConsultationRevenue) ?></strong>
            <small>Patient fees</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box">
            <span class="label">Net payable</span>
            <strong><?= formatINR($totalNetPayable) ?></strong>
            <small>Due to doctors</small>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <h5 class="mb-3">Salary reconciliation</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Doctor</th>
                        <th>Specialty</th>
                        <th>Salary</th>
                        <th>Consult fee</th>
                        <th>Appointments</th>
                        <th>Revenue</th>
                        <th>Commission</th>
                        <th>Net pay</th>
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
                            <td><?= formatINR((float) ($doctor['consultation_revenue'] ?? 0)) ?></td>
                            <td><?= formatINR((float) ($doctor['doctor_share'] ?? 0)) ?></td>
                            <td><?= formatINR((float) ($doctor['net_payable'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
