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

$navGroups = getMenuTree();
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
    <link rel="icon" href="<?= app_asset('img/logo.png') ?>">
</head>
<body class="app-body">
<?php if ($currentUser): ?>
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar">
        <div class="brand-block">
            <div class="brand-mark"><img src="<?= app_asset('img/logo.png') ?>" alt="The Golden Tooth"></div>
            <div class="brand-copy">
                <strong><?= htmlspecialchars((string) ($clinicSettings['clinic_name'] ?? APP_NAME)) ?></strong>
                <small><?= APP_NAME ?></small>
            </div>
        </div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <?php foreach ($navGroups as $group): ?>
                <?php
                $visibleItems = array_values(array_filter($group['items'], static fn ($item) => userHasPermission((string) $item['permission'])));
                if (empty($visibleItems)) { continue; }
                $title = (string) ($group['title'] ?? '');
                $groupId = 'grp_' . $group['key'];
                ?>
                <div class="nav-group">
                    <?php if ($title !== ''): ?>
                        <a class="nav-group-toggle" data-bs-toggle="collapse" href="#<?= $groupId ?>" role="button" aria-expanded="true" aria-controls="<?= $groupId ?>">
                            <span><i class="bi <?= htmlspecialchars((string) ($group['icon'] ?? 'bi-folder')) ?>"></i> <?= htmlspecialchars($title) ?></span>
                            <i class="bi bi-chevron-down chev"></i>
                        </a>
                    <?php endif; ?>
                    <div class="collapse show <?= $title !== '' ? 'sub-menu' : '' ?>" id="<?= $groupId ?>">
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $isActive = basename((string) strtok((string) $item['url'], '?')) === $currentScript; ?>
                            <a class="side-link <?= $isActive ? 'active' : '' ?>" href="<?= htmlspecialchars((string) $item['url']) ?>"><i class="bi <?= htmlspecialchars((string) $item['icon']) ?>"></i><span><?= htmlspecialchars((string) $item['label']) ?></span></a>
                        <?php endforeach; ?>
                    </div>
                </div>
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
