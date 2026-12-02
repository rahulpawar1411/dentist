<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('reports');

function escapePdfText(string $value): string
{
    $value = str_replace('₹', 'INR ', $value);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

function generatePdfReport(array $rows, array $totals): string
{
    $content = "q\n0.96 0.97 0.99 rg\n0 0 595 842 re\nf\nQ\n";
    $content .= "BT\n/F2 20 Tf\n1 0 0 1 150 770 Tm\n(" . escapePdfText('Clinic Financial Report') . ") Tj\nET\n";

    $summary = [
        'Generated: ' . date('Y-m-d H:i:s'),
        'Total invoices: ' . count($rows),
        'Total amount: ' . formatINR((float) ($totals['total_amount'] ?? 0)),
        'Paid amount: ' . formatINR((float) ($totals['paid_amount'] ?? 0)),
        'Pending amount: ' . formatINR((float) ($totals['pending_amount'] ?? 0)),
        'Partially paid amount: ' . formatINR((float) ($totals['partial_amount'] ?? 0)),
    ];

    $y = 700;
    foreach ($summary as $line) {
        $content .= "BT\n/F1 12 Tf\n1 0 0 1 80 {$y} Tm\n(" . escapePdfText($line) . ") Tj\nET\n";
        $y -= 24;
    }

    $tableX = 45;
    $tableY = 170;
    $tableWidth = 500;
    $tableHeight = 110;
    $content .= "q\n0.8 0.8 0.8 RG\n" . $tableX . " " . $tableY . " " . $tableWidth . " " . $tableHeight . " re\nS\nQ\n";

    $columns = [
        ['x' => 60, 'label' => 'Invoice No.'],
        ['x' => 165, 'label' => 'Patient Name'],
        ['x' => 290, 'label' => 'Date'],
        ['x' => 375, 'label' => 'Amount'],
        ['x' => 455, 'label' => 'Status'],
    ];

    foreach ($columns as $column) {
        $content .= "BT\n/F2 9.5 Tf\n1 0 0 1 " . $column['x'] . " 235 Tm\n(" . escapePdfText((string) $column['label']) . ") Tj\nET\n";
    }

    $rowY = 215;
    foreach ($rows as $row) {
        $content .= "BT\n/F1 9 Tf\n1 0 0 1 60 {$rowY} Tm\n(" . escapePdfText((string) ($row['id'] ?? '')) . ") Tj\nET\n";
        $content .= "BT\n/F1 9 Tf\n1 0 0 1 165 {$rowY} Tm\n(" . escapePdfText((string) ($row['patient_name'] ?? '')) . ") Tj\nET\n";
        $content .= "BT\n/F1 9 Tf\n1 0 0 1 290 {$rowY} Tm\n(" . escapePdfText((string) ($row['date'] ?? '')) . ") Tj\nET\n";
        $content .= "BT\n/F1 9 Tf\n1 0 0 1 375 {$rowY} Tm\n(" . escapePdfText((string) formatINR((float) ($row['total'] ?? 0))) . ") Tj\nET\n";
        $content .= "BT\n/F1 9 Tf\n1 0 0 1 455 {$rowY} Tm\n(" . escapePdfText((string) ($row['status'] ?? 'Pending')) . ") Tj\nET\n";
        $rowY -= 18;
    }

    $contentLength = strlen($content);
    $contentStream = "<< /Length " . $contentLength . " >>\nstream\n" . $content . "\nendstream";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        $contentStream,
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $objectIndex => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($objectIndex + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . count($offsets) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < count($offsets); $i++) {
        $pdf .= sprintf('%010d 00000 n' . "\n", $offsets[$i]);
    }
    $pdf .= "trailer\n";
    $pdf .= "<< /Size " . count($offsets) . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n";
    $pdf .= $xrefOffset . "\n";
    $pdf .= "%%EOF";

    return $pdf;
}

$filters = [
    'start_date' => (string) ($_GET['start_date'] ?? ''),
    'end_date' => (string) ($_GET['end_date'] ?? ''),
    'status' => (string) ($_GET['status'] ?? ''),
    'payment_method' => (string) ($_GET['payment_method'] ?? ''),
    'search' => (string) ($_GET['search'] ?? ''),
    'doctor' => (string) ($_GET['doctor'] ?? ''),
];

$exportType = strtolower((string) ($_GET['export'] ?? ''));
$allInvoices = getFilteredInvoices($filters);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$pagination = paginateItems($allInvoices, $page, $perPage);
$invoices = $pagination['items'];

if ($exportType === 'csv' || $exportType === 'pdf') {
    $filename = $exportType === 'csv' ? 'clinic-report.csv' : 'clinic-report.pdf';

    if ($exportType === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "Invoice No.,Patient Name,Date,Amount,Status,Payment Method\n";
        foreach ($allInvoices as $invoice) {
            echo '"' . str_replace('"', '""', (string) ($invoice['id'] ?? '')) . '",';
            echo '"' . str_replace('"', '""', (string) ($invoice['patient_name'] ?? '')) . '",';
            echo '"' . str_replace('"', '""', (string) ($invoice['date'] ?? '')) . '",';
            echo '"' . str_replace('"', '""', (string) number_format((float) ($invoice['total'] ?? 0), 2, '.', '')) . '",';
            echo '"' . str_replace('"', '""', (string) ($invoice['status'] ?? 'Pending')) . '",';
            echo '"' . str_replace('"', '""', (string) ($invoice['payment_method'] ?? 'Cash')) . "\n";
        }
        exit;
    }

    $totals = [
        'total_amount' => array_reduce($allInvoices, static fn ($sum, $invoice) => $sum + (float) ($invoice['total'] ?? 0), 0.0),
        'paid_amount' => array_reduce($allInvoices, static fn ($sum, $invoice) => strtolower((string) ($invoice['status'] ?? '')) === 'paid' ? $sum + (float) ($invoice['total'] ?? 0) : $sum, 0.0),
        'pending_amount' => array_reduce($allInvoices, static fn ($sum, $invoice) => strtolower((string) ($invoice['status'] ?? '')) === 'pending' ? $sum + (float) ($invoice['total'] ?? 0) : $sum, 0.0),
        'partial_amount' => array_reduce($allInvoices, static fn ($sum, $invoice) => strtolower((string) ($invoice['status'] ?? '')) === 'partially paid' ? $sum + (float) ($invoice['total'] ?? 0) : $sum, 0.0),
    ];

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo generatePdfReport($allInvoices, $totals);
    exit;
}

$stats = getDashboardStats();
$filteredRevenue = 0.0;
foreach ($allInvoices as $invoice) {
    $filteredRevenue += (float) ($invoice['total'] ?? 0);
}

$paidAmount = 0.0;
$pendingAmount = 0.0;
$partialAmount = 0.0;
foreach ($allInvoices as $invoice) {
    $status = strtolower((string) ($invoice['status'] ?? ''));
    if ($status === 'paid') {
        $paidAmount += (float) ($invoice['total'] ?? 0);
    } elseif ($status === 'pending') {
        $pendingAmount += (float) ($invoice['total'] ?? 0);
    } elseif ($status === 'partially paid') {
        $partialAmount += (float) ($invoice['total'] ?? 0);
    }
}

$doctors = getDoctors();
$queryString = http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
$exportCsvLink = 'reports.php?export=csv' . ($queryString !== '' ? '&' . $queryString : '');
$exportPdfLink = 'reports.php?export=pdf' . ($queryString !== '' ? '&' . $queryString : '');

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Reports and insights</h2>
        <p class="text-muted mb-0">Track clinic activity, revenue trends, doctor performance, and patient payment status.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Total invoices</span>
            <strong><?= count($allInvoices) ?></strong>
            <small>Visible entries</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Total revenue</span>
            <strong><?= formatINR($filteredRevenue) ?></strong>
            <small>Current view</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Paid</span>
            <strong><?= formatINR($paidAmount) ?></strong>
            <small>Collected</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box">
            <span class="label">Pending + due</span>
            <strong><?= formatINR($pendingAmount + $partialAmount) ?></strong>
            <small>Outstanding</small>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Filter report data</h5>
            <div class="d-flex gap-2">
                <a href="<?= htmlspecialchars($exportCsvLink, ENT_QUOTES) ?>" class="btn btn-success btn-sm">Export Excel</a>
                <a href="<?= htmlspecialchars($exportPdfLink, ENT_QUOTES) ?>" class="btn btn-danger btn-sm">Export PDF</a>
            </div>
        </div>

        <form method="get" action="reports.php" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Start date</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars((string) $filters['start_date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">End date</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars((string) $filters['end_date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Doctor</label>
                <select name="doctor" class="form-select">
                    <option value="">All doctors</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?>" <?= (($filters['doctor'] ?? '') === ((string) ($doctor['name'] ?? ''))) ? 'selected' : '' ?>><?= htmlspecialchars((string) ($doctor['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All status</option>
                    <option value="paid" <?= ($filters['status'] === 'paid') ? 'selected' : '' ?>>Paid</option>
                    <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="partially paid" <?= ($filters['status'] === 'partially paid') ? 'selected' : '' ?>>Partially Paid</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Payment</label>
                <select name="payment_method" class="form-select">
                    <option value="">All methods</option>
                    <option value="cash" <?= ($filters['payment_method'] === 'cash') ? 'selected' : '' ?>>Cash</option>
                    <option value="card" <?= ($filters['payment_method'] === 'card') ? 'selected' : '' ?>>Card</option>
                    <option value="bank transfer" <?= ($filters['payment_method'] === 'bank transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Patient</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name" value="<?= htmlspecialchars((string) $filters['search']) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Apply</button>
                <a href="reports.php" class="btn btn-outline-secondary w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Financial summary</h5>
            <span class="text-muted small">Showing <?= $pagination['from'] ?>-<?= $pagination['to'] ?> of <?= $pagination['total'] ?> entries</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Invoice No.</th>
                        <th>Patient Name</th>
                        <th>Doctor</th>
                        <th>Invoice Date</th>
                        <th>Amount (INR)</th>
                        <th>Status</th>
                        <th>Payment Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $invoice): ?>
                        <?php
                            $doctorName = '';
                            foreach (getAppointments() as $appointment) {
                                if ((string) (($appointment['patient_name'] ?? '')) === (string) ($invoice['patient_name'] ?? '')) {
                                    $doctorName = (string) ($appointment['doctor'] ?? '');
                                    break;
                                }
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($invoice['id'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string) ($invoice['patient_name'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($doctorName) ?></td>
                            <td><?= htmlspecialchars((string) ($invoice['date'] ?? '')) ?></td>
                            <td><?= formatINR((float) ($invoice['total'] ?? 0)) ?></td>
                            <td>
                                <span class="badge <?= strtolower((string) ($invoice['status'] ?? 'Pending')) === 'paid' ? 'bg-success' : (strtolower((string) ($invoice['status'] ?? 'Pending')) === 'pending' ? 'bg-warning text-dark' : 'bg-info text-dark') ?>">
                                    <?= htmlspecialchars((string) ($invoice['status'] ?? 'Pending')) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars((string) ($invoice['payment_method'] ?? 'Cash')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No records match this filter.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination['total_pages'] > 1): ?>
            <nav aria-label="Reports pagination" class="mt-3">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="reports.php?<?= htmlspecialchars(http_build_query(array_merge($filters, ['page' => max(1, $pagination['current_page'] - 1)]), '', '&', PHP_QUERY_RFC3986), ENT_QUOTES) ?>">Previous</a>
                    </li>
                    <?php for ($pageNo = 1; $pageNo <= $pagination['total_pages']; $pageNo++): ?>
                        <li class="page-item <?= $pageNo === $pagination['current_page'] ? 'active' : '' ?>">
                            <a class="page-link" href="reports.php?<?= htmlspecialchars(http_build_query(array_merge($filters, ['page' => $pageNo]), '', '&', PHP_QUERY_RFC3986), ENT_QUOTES) ?>"><?= $pageNo ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="reports.php?<?= htmlspecialchars(http_build_query(array_merge($filters, ['page' => min($pagination['total_pages'], $pagination['current_page'] + 1)]), '', '&', PHP_QUERY_RFC3986), ENT_QUOTES) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
