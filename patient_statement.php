<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('patients');

$patients = getPatients();
$selectedPatientId = (string) ($_GET['patient_id'] ?? ($patients[0]['id'] ?? ''));
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_statement_email'])) {
    $selectedPatientId = (string) ($_POST['patient_id'] ?? $selectedPatientId);
    $res = sendStatementEmail($selectedPatientId);
    $message = ($res['ok'] ? 'Statement email: ' : 'Statement email failed: ') . ($res['msg'] ?? '');
}

$portal = getPatientPortalData($selectedPatientId);
$patient = $portal['patient'] ?? null;
$history = $portal['history'] ?? [];
$invoices = $portal['invoices'] ?? [];

$chargeOf = static fn (array $invoice): float => (float) ($invoice['total'] ?? 0) + (float) ($invoice['discount'] ?? 0);
$paidOf = static fn (array $invoice): float => strtolower((string) ($invoice['status'] ?? '')) === 'paid' ? (float) ($invoice['total'] ?? 0) : 0.0;
$totalCharges = array_sum(array_map($chargeOf, $invoices));
$totalPaid = array_sum(array_map($paidOf, $invoices));
$outstanding = max(0.0, $totalCharges - $totalPaid);
$completion = $totalCharges > 0 ? (int) round(($totalPaid / $totalCharges) * 100) : 0;
$paymentStatus = $outstanding <= 0 ? 'Fully Paid' : 'Has Outstanding Balance';

$invoiceDates = array_values(array_filter(array_map(static fn ($invoice) => (string) ($invoice['date'] ?? ''), $invoices)));
sort($invoiceDates);
$reportDate = date('F j, Y');
$treatmentPeriod = 'No transactions yet';
if ($invoiceDates !== []) {
    $treatmentPeriod = date('F Y', (int) strtotime($invoiceDates[0])) . ' - ' . date('F Y', (int) strtotime($invoiceDates[count($invoiceDates) - 1]));
}

$lastPaymentDate = 'No payments yet';
$paidDates = array_values(array_filter(array_map(static function ($invoice) {
    return strtolower((string) ($invoice['status'] ?? '')) === 'paid' ? (string) ($invoice['date'] ?? '') : '';
}, $invoices)));
if ($paidDates !== []) {
    sort($paidDates);
    $lastPaymentDate = date('F j, Y', (int) strtotime($paidDates[count($paidDates) - 1]));
}

if (($_GET['export'] ?? '') === 'csv' && $patient) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="patient_statement_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $patient['id']) . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Patient ID', 'Patient Name', 'Date', 'Invoice', 'Description', 'Charge', 'Payment', 'Balance', 'Method', 'Status']);
    foreach ($invoices as $invoice) {
        $charge = $chargeOf($invoice);
        $paid = $paidOf($invoice);
        fputcsv($out, [$patient['id'], $patient['name'], $invoice['date'] ?? '', $invoice['id'] ?? '', $invoice['notes'] ?? 'Treatment payment', $charge, $paid, max(0.0, $charge - $paid), $invoice['payment_method'] ?? '', $invoice['status'] ?? '']);
    }
    fclose($out);
    exit;
}

$months = [];
$baseMonth = new DateTimeImmutable('first day of this month');
for ($i = 7; $i >= 0; $i--) {
    $month = $baseMonth->modify("-{$i} months");
    $key = $month->format('Y-m');
    $charges = 0.0;
    $payments = 0.0;
    foreach ($invoices as $invoice) {
        if (substr((string) ($invoice['date'] ?? ''), 0, 7) === $key) {
            $charges += $chargeOf($invoice);
            $payments += $paidOf($invoice);
        }
    }
    $months[] = ['label' => $month->format('M'), 'charges' => $charges, 'payments' => $payments];
}
$maxChartValue = max(1.0, max(array_merge(array_column($months, 'charges'), array_column($months, 'payments'))));

$statusClass = static fn (string $status): string => match (strtolower(trim($status))) {
    'paid' => 'paid-pill',
    'partially paid' => 'partial-pill',
    'refunded' => 'bg-secondary-subtle text-secondary',
    default => 'unpaid-pill',
};
$statusLabel = static fn (string $status): string => strtolower(trim($status)) === 'pending' ? 'Unpaid' : $status;

include __DIR__ . '/includes/header.php';
?>
<div class="statement-head">
    <div>
        <h2 class="mb-1">Patient Statement</h2>
        <p class="text-muted mb-0">Billing summary, doctor notes and transaction history for one patient.</p>
    </div>
    <div class="statement-actions no-print">
        <form method="post" action="patient_statement.php?patient_id=<?= urlencode($selectedPatientId) ?>" class="d-inline">
            <input type="hidden" name="patient_id" value="<?= htmlspecialchars($selectedPatientId) ?>">
            <button type="submit" name="send_statement_email" value="1" class="btn btn-outline-teal"><i class="bi bi-envelope"></i> Email</button>
        </form>
        <button type="button" class="btn btn-outline-teal" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        <a class="btn btn-outline-teal" href="patient_statement.php?patient_id=<?= urlencode($selectedPatientId) ?>&export=csv"><i class="bi bi-download"></i> Download</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert <?= str_contains($message, 'failed') || str_contains($message, 'no valid') || str_contains($message, 'not found') ? 'alert-warning' : 'alert-success' ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (!$patient): ?>
    <div class="card"><div class="card-body">No patients found. Add a patient first.</div></div>
<?php else: ?>
    <div class="card patient-picker no-print">
        <label for="patientSelect"><i class="bi bi-search"></i> Patient</label>
        <form method="get" action="patient_statement.php" class="d-flex gap-2 flex-wrap">
            <select id="patientSelect" name="patient_id" class="form-select" onchange="this.form.submit()">
                <?php foreach ($patients as $item): ?>
                    <option value="<?= htmlspecialchars((string) ($item['id'] ?? '')) ?>" <?= ((string) ($item['id'] ?? '') === $selectedPatientId) ? 'selected' : '' ?>><?= htmlspecialchars((string) ($item['name'] ?? '')) ?> · <?= htmlspecialchars((string) ($item['id'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card info-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
                        <h5 class="mb-0">Patient Information</h5>
                        <div class="d-flex gap-2 no-print">
                            <a class="btn btn-sm btn-outline-teal" href="patients.php?action=view&id=<?= urlencode((string) $patient['id']) ?>"><i class="bi bi-file-earmark-medical"></i> Medical History</a>
                            <a class="btn btn-sm btn-teal" href="billing.php"><i class="bi bi-plus-circle"></i> New Payment</a>
                        </div>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="field-label">Patient Name</div>
                            <div class="field-value"><?= htmlspecialchars((string) $patient['name']) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Payment Status</div>
                            <div class="field-value"><?= htmlspecialchars($paymentStatus) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Report Date</div>
                            <div class="field-value"><?= htmlspecialchars($reportDate) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Treatment Period</div>
                            <div class="field-value"><?= htmlspecialchars($treatmentPeriod) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Contact</div>
                            <div class="field-value"><?= htmlspecialchars((string) ($patient['phone'] ?? '')) ?><br><span class="text-muted"><?= htmlspecialchars((string) ($patient['email'] ?? '')) ?></span></div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-label">Patient ID</div>
                            <div class="field-value"><?= htmlspecialchars((string) $patient['id']) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card summary-card"><div class="card-body">
                        <div class="summary-top"><span class="summary-icon"><i class="bi bi-receipt"></i></span>Total Charges</div>
                        <div class="summary-value"><?= formatINR($totalCharges) ?></div>
                    </div></div>
                </div>
                <div class="col-md-6">
                    <div class="card summary-card"><div class="card-body">
                        <div class="summary-top"><span class="summary-icon"><i class="bi bi-cash-coin"></i></span>Total Paid</div>
                        <div class="summary-value"><?= formatINR($totalPaid) ?></div>
                    </div></div>
                </div>
                <div class="col-md-6">
                    <div class="card summary-card"><div class="card-body">
                        <div class="summary-top"><span class="summary-icon"><i class="bi bi-wallet2"></i></span>Outstanding Balance</div>
                        <div class="summary-value"><?= formatINR($outstanding) ?></div>
                    </div></div>
                </div>
                <div class="col-md-6">
                    <div class="card summary-card"><div class="card-body">
                        <div class="summary-top"><span class="summary-icon"><i class="bi bi-calendar-check"></i></span>Last Payment</div>
                        <div class="summary-value"><?= htmlspecialchars($lastPaymentDate) ?></div>
                    </div></div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                        <div>
                            <h5 class="mb-1">Charges & Payments</h5>
                            <p class="text-muted mb-0 small">Monthly breakdowns of charges and payments</p>
                        </div>
                        <div class="chart-legend"><span><span class="legend-dot" style="background:#a7f3d0"></span>Charges</span><span><span class="legend-dot" style="background:#0f766e"></span>Payments</span></div>
                    </div>
                    <div class="payment-bars">
                        <?php foreach ($months as $month): ?>
                            <div class="bar-month">
                                <div class="bar-pair">
                                    <div class="bar" style="height:<?= max(4, (int) round(($month['charges'] / $maxChartValue) * 150)) ?>px" title="Charges <?= formatINR($month['charges']) ?>"></div>
                                    <div class="bar pay" style="height:<?= max(4, (int) round(($month['payments'] / $maxChartValue) * 150)) ?>px" title="Payments <?= formatINR($month['payments']) ?>"></div>
                                </div>
                                <span><?= htmlspecialchars($month['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>Payment Completion</strong>
                            <strong><?= $completion ?>%</strong>
                        </div>
                        <div class="progress mt-2" style="height:10px;background:#e2e8f0">
                            <div class="progress-bar" role="progressbar" style="width:<?= $completion ?>%;background:#0f766e" aria-valuenow="<?= $completion ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="progress-note"><span><?= formatINR($totalPaid) ?> Paid</span><span><?= formatINR($outstanding) ?> Remaining</span></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Transaction History</h5>
                        <span class="text-muted small"><?= count($invoices) ?> total transactions</span>
                    </div>
                    <?php if (empty($invoices)): ?>
                        <div class="alert alert-light border mb-0">No billing transactions for this patient yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                <tr><th>Date</th><th>Treatment / Description</th><th>Charge</th><th>Payment</th><th>Balance</th><th>Method</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($invoices as $invoice):
                                    $charge = $chargeOf($invoice);
                                    $paid = $paidOf($invoice);
                                    $balance = max(0.0, $charge - $paid);
                                    $status = (string) ($invoice['status'] ?? 'Pending');
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) ($invoice['date'] ?? '')) ?></td>
                                        <td><?= htmlspecialchars((string) ($invoice['notes'] ?: 'Treatment payment')) ?><div class="small text-muted"><?= htmlspecialchars((string) ($invoice['id'] ?? '')) ?></div></td>
                                        <td><?= formatINR($charge) ?></td>
                                        <td><?= $paid > 0 ? formatINR($paid) : '-' ?></td>
                                        <td><?= $balance > 0 ? formatINR($balance) : '$0' ?></td>
                                        <td><?= htmlspecialchars((string) ($invoice['payment_method'] ?? 'Cash')) ?></td>
                                        <td><span class="badge rounded-pill <?= $statusClass($status) ?>"><?= htmlspecialchars($statusLabel($status)) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card doctor-note">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0">Doctor's Note</h5>
                        <a class="btn btn-sm btn-outline-teal no-print" href="patients.php?action=view&id=<?= urlencode((string) $patient['id']) ?>"><i class="bi bi-plus"></i></a>
                    </div>
                    <?php if (empty($history)): ?>
                        <p class="text-muted mb-0 small">No doctor notes recorded yet.</p>
                    <?php else: ?>
                        <?php foreach (array_slice($history, 0, 4) as $entry):
                            $doctor = (string) ($entry['doctor'] ?? 'Doctor');
                            $parts = preg_split('/\s+/', trim($doctor));
                            $noteInitials = strtoupper(($parts[0][0] ?? 'D') . (isset($parts[1]) ? $parts[1][0] : ''));
                            $note = trim((string) ($entry['notes'] ?? '')) ?: ('Treatment: ' . (string) ($entry['treatment_name'] ?? 'Consultation'));
                            if (trim((string) ($entry['medications'] ?? '')) !== '') {
                                $note .= ' Medicines: ' . (string) $entry['medications'];
                            }
                        ?>
                            <div class="note-item">
                                <div class="note-avatar"><?= htmlspecialchars($noteInitials) ?></div>
                                <div>
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong><?= htmlspecialchars($doctor) ?></strong>
                                        <small class="text-muted"><?= htmlspecialchars((string) ($entry['date'] ?? '')) ?></small>
                                    </div>
                                    <p class="text-muted small mb-0 mt-1"><?= htmlspecialchars($note) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
