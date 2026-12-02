<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('users');

$message = '';
$allRoles = getRoles();
$allPermissions = ['dashboard','patients','appointments','treatments','doctors','billing','reports','settings','users','portal','family','feedback','payroll','schedule','chart','prescription','documents','loyalty','inventory'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $message = deleteUser((int) ($_POST['id'] ?? 0));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $message = saveUser($_POST);
}

$users = getUsers();
$editUser = null;
if (isset($_GET['edit'])) {
    foreach ($users as $u) {
        if ((int) $u['id'] === (int) $_GET['edit']) {
            $editUser = $u;
        }
    }
}
$editPerms = $editUser ? normalizePermissions($editUser['permissions']) : $allRoles['reception']['permissions'];
$rolePermsJson = json_encode(array_map(static fn ($r) => $r['permissions'], $allRoles));
$messageOk = str_contains($message, 'successfully');
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">User & role management</h2>
        <p class="text-muted mb-0">Manage staff user types, role assignments, and permissions according to access rules.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert <?= $messageOk ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3"><?= $editUser ? 'Edit user' : 'Create user' ?></h5>
                <form method="post" action="users.php"><input type="hidden" name="id" value="<?= (int) ($editUser['id'] ?? 0) ?>">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars((string) ($editUser['name'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars((string) ($editUser['username'] ?? '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="<?= $editUser ? 'Leave empty to keep current password' : 'Min 6 characters' ?>" <?= $editUser ? '' : 'required' ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" onchange="updateRolePermissions(this.value)">
                            <?php foreach ($allRoles as $key => $config): ?>
                                <option value="<?= htmlspecialchars((string) $key) ?>" <?= ($editUser['role'] ?? 'reception') === $key ? 'selected' : '' ?>><?= htmlspecialchars((string) $config['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Permissions</label>
                        <div class="border rounded-3 p-3">
                            <?php foreach ($allPermissions as $permission): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= htmlspecialchars((string) $permission) ?>" <?= in_array($permission, $editPerms, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label"><?= htmlspecialchars((string) $permission) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" name="save_user" value="1" class="btn btn-primary w-100">Save user</button><?php if ($editUser): ?><a href="users.php" class="btn btn-link w-100">Cancel edit</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <h5 class="mb-3">Existing users</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Permissions</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($user['name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($user['username'] ?? '')) ?></td>
                                    <td><span class="badge <?= roleBadgeClass((string) ($user['role'] ?? 'reception')) ?> rounded-pill"><?= ucfirst((string) ($user['role'] ?? 'reception')) ?></span></td>
                                    <td><?= htmlspecialchars((string) implode(', ', normalizePermissions($user['permissions'] ?? []))) ?></td>
                                    <td>
                                        <a href="users.php?edit=<?= (int) $user['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="post" action="users.php" class="d-inline" onsubmit="return confirm('Delete this user?');"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button type="submit" name="delete_user" value="1" class="btn btn-sm btn-outline-danger">Delete</button></form>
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

<script>
function updateRolePermissions(role) {
    const permissions = <?= $rolePermsJson ?>;

    document.querySelectorAll('input[name="permissions[]"]').forEach((box) => {
        const checked = permissions[role]?.includes(box.value) ?? false;
        box.checked = checked;
    });
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
