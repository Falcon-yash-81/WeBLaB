<?php
/**
 * Role-Aware Top Header & HTML Document Head
 * Supports Public, Student, and Administrator portals via $portalContext and $basePath.
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? PORTAL_TITLE;
$activePage = $activePage ?? 'home';
$portalContext = $portalContext ?? 'public'; // 'public' | 'student' | 'admin'
$basePath = $basePath ?? '';
$activeStudent = $activeStudent ?? null;
$activeAdmin = $activeAdmin ?? null;
$flash = getFlash();
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="app-base" content="<?= e($basePath) ?>">
    <title><?= e($pageTitle) ?> | <?= e(INSTITUTION_SHORT) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($basePath) ?>assets/css/style.css" rel="stylesheet">
</head>
<body data-active-page="<?= e($activePage) ?>" data-portal-context="<?= e($portalContext) ?>">

<div class="portal-shell">
    <!-- Top Header -->
    <header class="portal-header no-print <?= $portalContext === 'admin' ? 'portal-header-admin' : '' ?>">
        <div class="header-left">
            <button type="button" class="btn-sidebar-toggle d-lg-none" id="sidebarToggleBtn" aria-label="Toggle navigation">
                <i class="bi bi-list"></i>
            </button>
            <a href="<?= e($portalContext === 'admin' ? $basePath . 'admin/dashboard.php' : ($portalContext === 'student' ? $basePath . 'student/dashboard.php' : $basePath . 'index.php')) ?>" class="brand-link">
                <img src="<?= e($basePath) ?>assets/images/jit-logo.svg" alt="JIT Bengaluru Crest" class="brand-logo">
                <div class="brand-text">
                    <span class="brand-title"><?= e(INSTITUTION_NAME) ?></span>
                    <span class="brand-subtitle">
                        <?php if ($portalContext === 'admin'): ?>
                            Administrator ERP Control Center
                        <?php elseif ($portalContext === 'student'): ?>
                            Student Academic &amp; Services Portal
                        <?php else: ?>
                            Integrated College Management &amp; Public Admissions
                        <?php endif; ?>
                    </span>
                </div>
            </a>
        </div>

        <div class="header-right">
            <span class="ay-pill d-none d-md-inline-flex">
                <i class="bi bi-calendar3 me-1"></i> AY <?= e(ACADEMIC_YEAR) ?>
            </span>

            <?php if ($portalContext === 'admin' && $activeAdmin): ?>
                <div class="dropdown">
                    <button class="student-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="student-avatar bg-danger"><i class="bi bi-shield-check"></i></span>
                        <span class="student-pill-info d-none d-sm-flex flex-column text-start">
                            <span class="student-pill-name"><?= e($activeAdmin['full_name']) ?></span>
                            <span class="student-pill-reg"><?= e($activeAdmin['role_title']) ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 erp-dropdown">
                        <li class="dropdown-header">
                            <div class="fw-semibold text-dark"><?= e($activeAdmin['full_name']) ?></div>
                            <small class="text-muted"><?= e($activeAdmin['email']) ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e($basePath) ?>admin/dashboard.php"><i class="bi bi-speedometer2 me-2 text-primary"></i> Admin Dashboard</a></li>
                        <li><a class="dropdown-item" href="<?= e($basePath) ?>admin/reports.php"><i class="bi bi-bar-chart-line me-2 text-primary"></i> Reports &amp; Analytics</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger js-confirm-logout" href="<?= e($basePath) ?>logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            <?php elseif ($portalContext === 'student' && $activeStudent): ?>
                <?php
                $nameParts = explode(' ', trim((string) $activeStudent['student_name']));
                $initials = strtoupper(substr($nameParts[0] ?? 'S', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                ?>
                <div class="dropdown">
                    <button class="student-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="student-avatar"><?= e($initials) ?></span>
                        <span class="student-pill-info d-none d-sm-flex flex-column text-start">
                            <span class="student-pill-name"><?= e($activeStudent['student_name']) ?></span>
                            <span class="student-pill-reg"><?= e($activeStudent['register_number']) ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 erp-dropdown">
                        <li class="dropdown-header">
                            <div class="fw-semibold text-dark"><?= e($activeStudent['student_name']) ?></div>
                            <small class="text-muted"><?= e($activeStudent['email']) ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e($basePath) ?>student/profile.php"><i class="bi bi-person-badge me-2 text-primary"></i> My Profile</a></li>
                        <li><a class="dropdown-item" href="<?= e($basePath) ?>student/examinations.php"><i class="bi bi-award me-2 text-primary"></i> Exam Results</a></li>
                        <li><a class="dropdown-item" href="<?= e($basePath) ?>student/status.php"><i class="bi bi-clipboard-check me-2 text-primary"></i> Status &amp; History</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger js-confirm-logout" href="<?= e($basePath) ?>logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= e($basePath) ?>admission.php" class="btn btn-sm btn-outline-light fw-semibold">
                        <i class="bi bi-mortarboard me-1"></i> Apply Admission
                    </a>
                    <a href="<?= e($basePath) ?>login.php" class="btn btn-sm btn-warning fw-semibold text-dark">
                        <i class="bi bi-person-lock me-1"></i> Student Login
                    </a>
                    <a href="<?= e($basePath) ?>admin-login.php" class="btn btn-sm btn-light fw-semibold text-dark d-none d-sm-inline-flex align-items-center">
                        <i class="bi bi-shield-lock me-1"></i> Admin
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <div class="portal-body">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>

        <main class="portal-main">
            <div class="container-fluid px-3 px-md-4 py-4">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show erp-alert no-print" role="alert">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?> me-2"></i>
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
