<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('treatments');

$message = '';
$editTreatment = null;

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    deleteTreatment((string) $_GET['id']);
    header('Location: treatments.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editTreatment = findItemById(getTreatments(), (string) $_GET['id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_treatment'])) {
    $payload = [
        'name' => $_POST['name'] ?? '',
        'category' => $_POST['category'] ?? 'General',
        'duration' => $_POST['duration'] ?? '30 mins',
        'price' => $_POST['price'] ?? 0,
        'status' => $_POST['status'] ?? 'Available',
    ];

    if (!empty($_POST['id'])) {
        updateTreatment((string) $_POST['id'], $payload);
        $message = 'Treatment updated successfully.';
    } else {
        createTreatment($payload);
        $message = 'Treatment added successfully.';
    }

    $editTreatment = null;
}

$treatments = getTreatments();
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$pagination = paginateItems($treatments, $page, 7);
$treatments = $pagination['items'];

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Treatment catalog</h2>
        <p class="text-muted mb-0">Catalog of services, pricing, and durations for dental procedures.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3"><?= $editTreatment ? 'Update treatment' : 'Add treatment' ?></h5>
                <form method="post" action="treatments.php">
                    <?php if ($editTreatment): ?>
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($editTreatment['id'] ?? '')) ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Treatment name</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars((string) ($editTreatment['name'] ?? '')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <?php foreach (['Cosmetic', 'Restorative', 'Preventive', 'Endodontic'] as $category): ?>
                                <option value="<?= $category ?>" <?= (($editTreatment['category'] ?? 'Cosmetic') === $category) ? 'selected' : '' ?>><?= $category ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration</label>
                        <input type="text" name="duration" class="form-control" value="<?= htmlspecialchars((string) ($editTreatment['duration'] ?? '30 mins')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars((string) ($editTreatment['price'] ?? '0')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['Available', 'Popular', 'Seasonal'] as $status): ?>
                                <option value="<?= $status ?>" <?= (($editTreatment['status'] ?? 'Available') === $status) ? 'selected' : '' ?>><?= $status ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" name="save_treatment" class="btn btn-primary w-100"><?= $editTreatment ? 'Update treatment' : 'Add treatment' ?></button>
                        <?php if ($editTreatment): ?>
                            <a class="btn btn-outline-secondary w-100" href="treatments.php">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Procedure pricing</h5>
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <span class="text-muted small">Showing <?= $pagination['from'] ?>-<?= $pagination['to'] ?> of <?= $pagination['total'] ?> treatments</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Treatment</th>
                                <th>Category</th>
                                <th>Duration</th>
                                <th>Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($treatments as $treatment): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($treatment['id'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($treatment['name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($treatment['category'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($treatment['duration'] ?? '')) ?></td>
                                    <td><?= formatINR((float) ($treatment['price'] ?? 0)) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars((string) ($treatment['status'] ?? 'Available')) ?></span>
                                            <a href="treatments.php?action=edit&id=<?= urlencode((string) ($treatment['id'] ?? '')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <a href="treatments.php?action=delete&id=<?= urlencode((string) ($treatment['id'] ?? '')) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this treatment?');">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Treatment pagination" class="mt-3">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="treatments.php?page=<?= max(1, $pagination['current_page'] - 1) ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="treatments.php?page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="treatments.php?page=<?= min($pagination['total_pages'], $pagination['current_page'] + 1) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
