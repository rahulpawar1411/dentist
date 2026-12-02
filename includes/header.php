<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
ob_start('injectCsrfField');

$currentUser = currentUser();
$clinicSettings = getClinicSettings();
$currentScript = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$initials = trim((string) ($currentUser['name'] ?? 'U'));
$initials = $initials !== '' ? strtoupper(substr($initials, 0, 1)) : 'U';

$navGroups = [
    ['title' => '', 'items' => [
        ['label' => 'Dashboard', 'url' => 'dashboard.php', 'permission' => 'dashboard', 'icon' => 'bi-speedometer2'],
        ['label' => 'New Appointment', 'url' => 'appointments.php', 'permission' => 'appointments', 'icon' => 'bi-plus-circle'],
        ['label' => 'Tutorial', 'url' => 'tutorial.php', 'permission' => 'dashboard', 'icon' => 'bi-journal-text'],
    ]],
    ['title' => 'Patients', 'items' => [
        ['label' => 'Patients', 'url' => 'patients.php', 'permission' => 'patients', 'icon' => 'bi-people'],
        ['label' => 'Patient Statement', 'url' => 'patient_statement.php', 'permission' => 'patients', 'icon' => 'bi-file-earmark-text'],
        ['label' => 'Portal', 'url' => 'portal.php', 'permission' => 'portal', 'icon' => 'bi-person-badge'],
        ['label' => 'Billing', 'url' => 'billing.php', 'permission' => 'billing', 'icon' => 'bi-receipt'],
        ['label' => 'Treatments', 'url' => 'treatments.php', 'permission' => 'treatments', 'icon' => 'bi-heart-pulse'],
        ['label' => 'Doctors', 'url' => 'doctors.php', 'permission' => 'doctors', 'icon' => 'bi-person-video3'],
        ['label' => 'Family', 'url' => 'family_accounts.php', 'permission' => 'family', 'icon' => 'bi-people'],
        ['label' => 'Feedback', 'url' => 'feedback.php', 'permission' => 'feedback', 'icon' => 'bi-chat-left-text'],
    ]],
    ['title' => 'Scheduling', 'items' => [
        ['label' => 'Appointment Calendar', 'url' => 'appointments.php?view=calendar', 'permission' => 'appointments', 'icon' => 'bi-calendar3'],
        ['label' => 'Doctor Schedule', 'url' => 'schedule.php', 'permission' => 'schedule', 'icon' => 'bi-calendar-week'],
        ['label' => 'Dental Chart', 'url' => 'dental_chart.php', 'permission' => 'chart', 'icon' => 'bi-grid'],
        ['label' => 'Prescription', 'url' => 'prescription.php', 'permission' => 'prescription', 'icon' => 'bi-file-earmark-medical'],
        ['label' => 'Documents', 'url' => 'documents.php', 'permission' => 'documents', 'icon' => 'bi-folder2-open'],
    ]],
    ['title' => 'Analytic', 'items' => [
        ['label' => 'Reports', 'url' => 'reports.php', 'permission' => 'reports', 'icon' => 'bi-bar-chart'],
        ['label' => 'Payroll', 'url' => 'payroll.php', 'permission' => 'payroll', 'icon' => 'bi-cash-coin'],
        ['label' => 'Loyalty', 'url' => 'loyalty.php', 'permission' => 'loyalty', 'icon' => 'bi-gift'],
        ['label' => 'Inventory', 'url' => 'inventory.php', 'permission' => 'inventory', 'icon' => 'bi-box-seam'],
    ]],
    ['title' => 'Admin', 'items' => [
        ['label' => 'Users', 'url' => 'users.php', 'permission' => 'users', 'icon' => 'bi-person-gear'],
        ['label' => 'Settings', 'url' => 'settings.php', 'permission' => 'settings', 'icon' => 'bi-gear'],
    ]],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= app_asset('css/style.css') ?>">
</head>
<body class="app-body">
<?php if ($currentUser): ?>
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar">
        <div class="brand-block">
            <div class="brand-mark"><i class="bi bi-activity"></i></div>
            <div class="brand-copy">
                <strong>DentaClinic</strong>
                <small><?= htmlspecialchars((string) ($clinicSettings['clinic_name'] ?? APP_NAME)) ?></small>
            </div>
        </div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <?php foreach ($navGroups as $group): ?>
                <?php $visibleItems = array_values(array_filter($group['items'], static fn ($item) => ($item['permission'] ?? '') === '' || userHasPermission((string) $item['permission']))); ?>
                <?php if (!empty($visibleItems)): ?>
                    <div class="nav-group">
                        <?php if (($group['title'] ?? '') !== ''): ?><div class="nav-group-title"><?= htmlspecialchars((string) $group['title']) ?></div><?php endif; ?>
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $itemScript = basename((string) strtok((string) $item['url'], '?')); $isActive = ($itemScript === $currentScript); ?>
                            <a class="side-link <?= $isActive ? 'active' : '' ?>" href="<?= $item['url'] ?>"><i class="bi <?= htmlspecialchars((string) $item['icon']) ?>"></i><span><?= htmlspecialchars((string) $item['label']) ?></span></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <div class="avatar-tile"><?= htmlspecialchars($initials) ?></div>
            <div class="sidebar-user-copy"><strong><?= htmlspecialchars((string) ($currentUser['name'] ?? 'User')) ?></strong><small><?= ucfirst((string) ($currentUser['role'] ?? 'admin')) ?> · Clinic Manager</small></div>
            <a class="logout-link" href="logout.php" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </aside>
    <div class="app-main">
        <header class="app-topbar">
            <button class="sidebar-toggle" type="button" id="sidebarToggle" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
            <form class="top-search" method="get" action="patients.php" role="search"><i class="bi bi-search"></i><input type="search" name="search" placeholder="Search patients, phone, ID"></form>
            <div class="topbar-actions">
                <?php if (userHasPermission('appointments')): ?><a class="btn btn-sm btn-teal" href="appointments.php"><i class="bi bi-plus-lg"></i> New Appointment</a><?php endif; ?>
                <?php if (userHasPermission('patients')): ?><a class="btn btn-sm btn-outline-teal" href="patients.php"><i class="bi bi-person-plus"></i> New Patient</a><?php endif; ?>
                <span class="topbar-date d-none d-xl-inline"><i class="bi bi-calendar3"></i> <?= date('D, M j, Y') ?></span>
            </div>
        </header>
        <main class="app-content">
<?php else: ?>
<main class="auth-wrap">
<?php endif; ?>
