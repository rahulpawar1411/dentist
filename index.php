<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$savedUser = (string) ($_COOKIE['dental_username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!empty($_POST['remember'])) {
        setcookie('dental_username', $username, time() + 86400 * 30, '/');
    } else {
        setcookie('dental_username', '', time() - 3600, '/');
    }
    $savedUser = $username;

    $user = loginUser($username, $password);

    if ($user) {
        $_SESSION['user'] = $user;
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid username or password.';
}

$clinicSettings = getClinicSettings();

include __DIR__ . '/includes/header.php';
?>
<div class="login-shell">
    <aside class="login-brand">
        <div class="login-brand-inner">
            <div class="brand-mark login-logo"><img src="<?= app_asset('img/logo.png') ?>" alt="The Golden Tooth"></div>
            <h1><?= htmlspecialchars((string) ($clinicSettings['clinic_name'] ?? APP_NAME)) ?></h1>
            <p class="login-clinic-name"><?= APP_NAME ?></p>
            <ul class="login-feats">
                <li><i class="bi bi-people"></i> Patient records &amp; visits</li>
                <li><i class="bi bi-calendar-check"></i> Appointments &amp; schedules</li>
                <li><i class="bi bi-receipt"></i> Billing, invoices &amp; emails</li>
                <li><i class="bi bi-bar-chart"></i> Reports &amp; revenue</li>
            </ul>
        </div>
    </aside>

    <section class="login-form-wrap">
        <div class="login-card">
            <h2>Welcome back</h2>
            <p class="text-muted">Sign in to continue to the clinic dashboard.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2"><i class="bi bi-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="field-icon">
                        <i class="bi bi-person"></i>
                        <input id="username" name="username" type="text" class="form-control" placeholder="e.g. admin" value="<?= htmlspecialchars($savedUser) ?>" autocomplete="username" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="field-icon">
                        <i class="bi bi-lock"></i>
                        <input id="password" name="password" type="password" class="form-control pe-5" placeholder="Your password" autocomplete="current-password" required>
                        <button type="button" class="pass-toggle" id="togglePass" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" <?= $savedUser !== '' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="remember">Remember my username</label>
                </div>
                <button type="submit" class="btn btn-teal w-100 py-2"><i class="bi bi-box-arrow-in-right"></i> Login</button>
            </form>

            <div class="demo-box mt-4">
                <small class="text-muted d-block mb-1">Starter logins (change these passwords after first login):</small>
                <small><strong>Admin:</strong> admin / admin123</small>
                <small><strong>Reception:</strong> reception / reception123</small>
                <small><strong>Doctor:</strong> doctor / doctor123</small>
            </div>
        </div>
    </section>
</div>

<script>
document.getElementById('togglePass')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>';
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
