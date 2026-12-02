<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
requireLogin();
requirePermission('users');

$message = '';
$allRoles = getRoles();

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
$permissionLabels = ['dashboard' => 'Dashboard','patients' => 'Patients','appointments' => 'Appointments','treatments' => 'Treatments','doctors' => 'Doctors','billing' => 'Billing','reports' => 'Reports','settings' => 'Settings','users' => 'Users','portal' => 'Portal','family' => 'Family','feedback' => 'Feedback','payroll' => 'Payroll','schedule' => 'Doctor Schedule','chart' => 'Dental Chart','prescription' => 'Prescription','documents' => 'Documents','loyalty' => 'Loyalty','inventory' => 'Inventory','roles' => 'Roles & Menu Access'];
$allPermissions = allPermissionKeys();
$customPerms = $editUser ? (array) ($editUser['custom_permissions'] ?? []) : [];
$customOn = $customPerms !== [];
$shownPerms = $customOn ? $customPerms : (getRoles()[$editUser['role'] ?? 'reception']['permissions'] ?? []);
$rolePermsJson = json_encode(array_map(static fn ($r) => $r['permissions'], $allRoles));
$messageOk = str_contains($message, 'successfully');
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1">Users <span class="badge bg-light text-dark ms-1">Master</span></h2>
        <p class="text-muted mb-0">Create staff logins and assign a role. Menu access comes from the role.</p>
    </div>
    <a href="roles.php" class="btn btn-outline-teal"><i class="bi bi-shield-check"></i> Roles & Menu Access</a>
</div>

<?php if ($message): ?>
    <div class="alert <?= $messageOk ? 'alert-success' : 'alert-danger' ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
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
                        <select name="role" class="form-select">
                            <?php foreach ($allRoles as $key => $config): ?>
                                <option value="<?= htmlspecialchars((string) $key) ?>" <?= ($editUser['role'] ?? 'reception') === $key ? 'selected' : '' ?>><?= htmlspecialchars((string) $config['label']) ?> (<?= count($config['permissions']) ?> menus)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">To change which menus a role can open, use <a href="roles.php">Roles &amp; Menu Access</a>.</div>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="override_role_access" value="1" id="override_role_access" <?= $customOn ? 'checked' : '' ?> onchange="document.getElementById('customAccess').style.display = this.checked ? 'block' : 'none';">
                        <label class="form-check-label" for="override_role_access">Give this user custom menu access (different from his role)</label>
                    </div>
                    <div id="customAccess" style="display:<?= $customOn ? 'block' : 'none' ?>">
                        <div class="border rounded-3 p-3">
                            <?php foreach ($allPermissions as $permission): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= htmlspecialchars((string) $permission) ?>" <?= in_array($permission, $shownPerms, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label"><?= htmlspecialchars((string) ($permissionLabels[$permission] ?? ucfirst((string) $permission))) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text">His designation (role) stays the same — only this user's menus change.</div>
                    </div>
                    <button type="submit" name="save_user" value="1" class="btn btn-primary w-100">Save user</button><?php if ($editUser): ?><a href="users.php" class="btn btn-link w-100">Cancel edit</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">Existing users</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Menu access</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($user['name'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string) ($user['username'] ?? '')) ?></td>
                                    <td><span class="badge <?= roleBadgeClass((string) ($user['role'] ?? 'reception')) ?> rounded-pill"><?= htmlspecialchars((string) ($allRoles[$user['role']]['label'] ?? ucfirst((string) $user['role']))) ?></span></td>
                                    <td><?= !empty($user['custom_permissions']) ? '<span class="badge bg-warning text-dark">Custom</span> ' : '' ?><?= count($user['permissions'] ?? []) ?> menus</td>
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
const rolePerms = <?= $rolePermsJson ?>;
document.querySelector('[name=role]')?.addEventListener('change', function () {
    if (!document.getElementById('override_role_access')?.checked) return;
    document.querySelectorAll('#customAccess input[name="permissions[]"]').forEach((box) => {
        box.checked = (rolePerms[this.value] || []).includes(box.value);
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
