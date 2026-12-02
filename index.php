<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = loginUser($username, $password);

    if ($user) {
        $_SESSION['user'] = $user;
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid username or password.';
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-primary text-white py-4 text-center">
                <h3 class="mb-0">Dental Clinic Login</h3>
            </div>
            <div class="card-body p-4 p-lg-5">
                <div class="text-center mb-4">
                    <div class="logo-badge mx-auto">DC</div>
                    <p class="text-muted mt-3">Sign in to manage appointments, patients, and billing.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" action="index.php">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input id="username" name="username" type="text" class="form-control" placeholder="admin" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" name="password" type="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Login</button>
                </form>

                <div class="mt-4 p-3 bg-light rounded-3">
                    <small class="text-muted d-block">Admin login:</small>
                    <small class="fw-semibold">admin / admin123</small>
                    <small class="text-muted d-block mt-2">Reception login:</small>
                    <small class="fw-semibold">reception / reception123</small>
                    <small class="text-muted d-block mt-2">Doctor login:</small>
                    <small class="fw-semibold">doctor / doctor123</small>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
