<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('users');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_role'])) {
    $message = deleteRole((string) ($_POST['role_key'] ?? ''));
}

$selectedKey = (string) ($_GET['role'] ?? $_POST['role_key'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_role'])) {
    $message = saveRole((string) ($_POST['role_key'] ?? ''), (string) ($_POST['label'] ?? ''), (array) ($_POST['permissions'] ?? []));
    if (($_POST['role_key'] ?? '') === '' && str_contains($message, 'successfully')) {
        $selectedKey = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '_', (string) $_POST['label']), '_'));
    }
}

$roles = getRoles();
$userCounts = countUsersByRole();
$editRole = ($selectedKey !== '' && isset($roles[$selectedKey])) ? $roles[$selectedKey] : null;
$isAdminRole = $selectedKey === 'admin';
$checked = $editRole ? $editRole['permissions'] : ['dashboard'];
$messageOk = str_contains($message, 'successfully');
$tree = getMenuTree();

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1">Roles & Menu Access <span class="badge bg-light text-dark ms-1">Master</span></h2>
        <p class="text-muted mb-0">Create a role, then tick which menus / sub menus that role can see and open.</p>
    </div>
    <a href="roles.php" class="btn btn-teal"><i class="bi bi-plus-lg"></i> New role</a>
</div>

<?php if ($message): ?>
    <div class="alert <?= $messageOk ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">Roles</h5>
                <div class="list-group list-group-flush">
                    <?php foreach ($roles as $key => $role): ?>
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2 <?= $key === $selectedKey ? 'bg-light' : '' ?>">
                            <a class="text-decoration-none flex-grow-1" href="roles.php?role=<?= urlencode((string) $key) ?>">
                                <strong><?= htmlspecialchars((string) $role['label']) ?></strong>
                                <div class="small text-muted"><?= count($role['permissions']) ?> menus · <?= (int) ($userCounts[$key] ?? 0) ?> users<?= !empty($role['system']) ? ' · built-in' : '' ?></div>
                            </a>
                            <?php if (empty($role['system'])): ?>
                                <form method="post" action="roles.php" onsubmit="return confirm('Delete this role?');">
                                    <input type="hidden" name="role_key" value="<?= htmlspecialchars((string) $key) ?>">
                                    <button type="submit" name="delete_role" value="1" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="mb-3"><?= $editRole ? 'Edit role: ' . htmlspecialchars((string) $editRole['label']) : 'Create new role' ?></h5>
                <?php if ($isAdminRole): ?>
                    <div class="alert alert-info">Admin always has access to every menu, so it is locked.</div>
                <?php endif; ?>
                <form method="post" action="roles.php">
                    <input type="hidden" name="role_key" value="<?= htmlspecialchars($editRole ? $selectedKey : '') ?>">
                    <div class="mb-3">
                        <label class="form-label">Role name</label>
                        <input type="text" name="label" class="form-control" required value="<?= htmlspecialchars((string) ($editRole['label'] ?? '')) ?>" placeholder="e.g. Senior Receptionist" <?= $isAdminRole ? 'readonly' : '' ?>>
                    </div>

                    <label class="form-label">Menu access</label>
                    <?php foreach ($tree as $group):
                        $primary = array_values(array_filter($group['items'], static fn ($i) => !empty($i['primary'])));
                        if (empty($primary)) { continue; }
                        $gid = 'perm_' . $group['key'];
                    ?>
                        <div class="perm-group">
                            <div class="perm-group-title">
                                <span><i class="bi <?= htmlspecialchars((string) ($group['icon'] ?? 'bi-folder')) ?>"></i> <?= htmlspecialchars($group['title'] !== '' ? (string) $group['title'] : 'General') ?></span>
                                <?php if (!$isAdminRole): ?>
                                    <a href="#" class="small" onclick="toggleGroup('<?= $gid ?>'); return false;">Select / clear all</a>
                                <?php endif; ?>
                            </div>
                            <div class="perm-grid" id="<?= $gid ?>">
                                <?php foreach ($primary as $item): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" id="p_<?= htmlspecialchars((string) $item['permission']) ?>" value="<?= htmlspecialchars((string) $item['permission']) ?>" <?= in_array($item['permission'], $checked, true) || $isAdminRole ? 'checked' : '' ?> <?= $isAdminRole ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="p_<?= htmlspecialchars((string) $item['permission']) ?>"><?= htmlspecialchars((string) ($item['perm_label'] ?? $item['label'])) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$isAdminRole): ?>
                        <button type="submit" name="save_role" value="1" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $editRole ? 'Save role' : 'Create role' ?></button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleGroup(id) {
    const boxes = document.querySelectorAll('#' + id + ' input[type=checkbox]');
    const allOn = Array.from(boxes).every((b) => b.checked);
    boxes.forEach((b) => { b.checked = !allOn; });
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
