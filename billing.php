<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('billing');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_invoice'])) {
    $payload = [
        'patient_name' => $_POST['patient_name'] ?? '',
        'date' => $_POST['date'] ?? date('Y-m-d'),
        'total' => $_POST['total'] ?? 0,
        'discount' => $_POST['discount'] ?? 0,
        'status' => $_POST['status'] ?? 'Pending',
        'payment_method' => $_POST['payment_method'] ?? 'Cash',
        'notes' => $_POST['notes'] ?? '',
    ];

    $invoice = createInvoice($payload);
    $message = 'Invoice ' . $invoice['id'] . ' recorded successfully.';
    if ($invoice['status'] === 'Paid' && !empty($_POST['email_invoice'])) {
        $message .= emailInvoiceToPatient($invoice['id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid'])) {
    $invId = trim((string) ($_POST['invoice_id'] ?? ''));
    if (markInvoicePaid($invId, trim((string) ($_POST['payment_method'] ?? '')))) {
        $message = 'Invoice ' . $invId . ' marked as Paid.' . emailInvoiceToPatient($invId);
    } else {
        $message = 'Invoice not found.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_invoice_email'])) {
    $invId = trim((string) ($_POST['invoice_id'] ?? ''));
    $toEmail = trim((string) ($_POST['to_email'] ?? ''));
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Invalid email address.';
    } else {
        $res = sendInvoiceEmail($invId, $toEmail);
        $message = ($res['ok'] ? 'Mail: ' : 'Mail failed: ') . ($res['msg'] ?? '');
    }
}

$invoices = getInvoices();
$patients = getPatients();
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$pagination = paginateItems($invoices, $page, 8);
$invoices = $pagination['items'];

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Billing and payment tracking</h2>
        <p class="text-muted mb-0">Track treatment invoices, balances, and payment status.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert <?= str_contains($message, 'failed') || str_contains($message, 'not found') || str_contains($message, 'Invalid') ? 'alert-warning' : 'alert-success' ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Create invoice</h5>
                <form method="post" action="billing.php">
                    <div class="mb-3">
                        <label class="form-label">Patient</label>
                        <select name="patient_name" class="form-select" required>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= htmlspecialchars((string) ($patient['name'] ?? '')) ?>"><?= htmlspecialchars((string) ($patient['name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total (₹)</label>
                        <input type="number" step="0.01" name="total" class="form-control" value="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Discount (₹)</label>
                        <input type="number" step="0.01" min="0" name="discount" class="form-control" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Pending">Pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Partially Paid">Partially Paid</option>
                            <option value="Refunded">Refunded</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment method</label>
                        <select name="payment_method" class="form-select">
                            <option value="Cash">Cash</option>
                            <option value="Card">Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Insurance">Insurance</option>
                        </select>
                    </div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="email_invoice" value="1" id="email_invoice" checked><label class="form-check-label" for="email_invoice">Email invoice to patient when status is Paid</label></div>
                    <button type="submit" name="save_invoice" class="btn btn-primary w-100">Record invoice</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Invoice ledger</h5>
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <span class="text-muted small">Showing <?= $pagination['from'] ?>-<?= $pagination['to'] ?> of <?= $pagination['total'] ?> invoices</span>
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
                                <th>Print</th>
                                <th>Email / Mail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice):
                                $pEmail = '';
                                foreach ($patients as $pp) { if (($pp['name'] ?? '') === ($invoice['patient_name'] ?? '')) { $pEmail = (string)($pp['email'] ?? ''); break; } }
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($invoice['id'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($invoice['patient_name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($invoice['date'] ?? '')) ?></td>
                                    <td><?= formatINR((float) ($invoice['total'] ?? 0)) ?></td>
                                    <td><span class="badge bg-info-subtle text-info"><?= htmlspecialchars((string) ($invoice['status'] ?? 'Pending')) ?></span><?php if (($invoice['status'] ?? '') !== 'Paid' && ($invoice['status'] ?? '') !== 'Refunded'): ?><form method="post" action="billing.php" class="mt-1" onsubmit="return confirm('Mark as Paid and email invoice to patient?');"><input type="hidden" name="invoice_id" value="<?= htmlspecialchars((string) ($invoice['id'] ?? '')) ?>"><button type="submit" name="mark_paid" value="1" class="btn btn-sm btn-success py-0">Mark Paid</button></form><?php endif; ?></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">Print</button></td>
                                    <td><form method="post" action="billing.php" class="d-flex gap-1"><input type="hidden" name="invoice_id" value="<?= htmlspecialchars((string)($invoice['id']??'')) ?>"><input type="email" name="to_email" class="form-control form-control-sm" placeholder="patient@email.com" value="<?= htmlspecialchars($pEmail) ?>" required style="min-width:140px"><button type="submit" name="send_invoice_email" value="1" class="btn btn-sm btn-primary">Send</button></form></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Billing pagination" class="mt-3">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="billing.php?page=<?= max(1, $pagination['current_page'] - 1) ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="billing.php?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="billing.php?page=<?= min($pagination['total_pages'], $pagination['current_page'] + 1) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
