<?php
/**
 * Role-Aware Sidebar Navigation
 */

declare(strict_types=1);

$navGroups = [];

if ($portalContext === 'admin' && $activeAdmin) {
    $navGroups[] = [
        'label' => 'Administration',
        'items' => [
            ['key' => 'admin-dashboard',  'label' => 'Admin Dashboard',       'href' => $basePath . 'admin/dashboard.php',    'icon' => 'bi-speedometer2'],
            ['key' => 'admin-admissions', 'label' => 'Admission Management',  'href' => $basePath . 'admin/admissions.php',   'icon' => 'bi-file-earmark-check-fill'],
            ['key' => 'admin-students',   'label' => 'Student Management',    'href' => $basePath . 'admin/students.php',     'icon' => 'bi-people-fill'],
            ['key' => 'admin-fees',       'label' => 'Fee & Payment Verify',  'href' => $basePath . 'admin/fees.php',         'icon' => 'bi-cash-coin'],
            ['key' => 'admin-exams',      'label' => 'Examinations & Results','href' => $basePath . 'admin/examinations.php', 'icon' => 'bi-journal-bookmark-fill'],
            ['key' => 'admin-leaves',     'label' => 'Leave Management',      'href' => $basePath . 'admin/leaves.php',       'icon' => 'bi-calendar2-check-fill'],
            ['key' => 'admin-reports',    'label' => 'Reports & Analytics',   'href' => $basePath . 'admin/reports.php',      'icon' => 'bi-bar-chart-line-fill'],
        ],
    ];
} elseif ($portalContext === 'student' && $activeStudent) {
    $navGroups[] = [
        'label' => 'Student Services',
        'items' => [
            ['key' => 'student-dashboard', 'label' => 'Dashboard',          'href' => $basePath . 'student/dashboard.php',    'icon' => 'bi-grid-1x2-fill'],
            ['key' => 'student-profile',   'label' => 'Student Profile',    'href' => $basePath . 'student/profile.php',      'icon' => 'bi-person-vcard-fill'],
            ['key' => 'student-fees',      'label' => 'Fee Payment',        'href' => $basePath . 'student/fees.php',         'icon' => 'bi-credit-card-2-front-fill'],
            ['key' => 'student-exams',     'label' => 'Exams & Results',    'href' => $basePath . 'student/examinations.php', 'icon' => 'bi-award-fill'],
            ['key' => 'student-leave',     'label' => 'Leave Application',  'href' => $basePath . 'student/leave.php',        'icon' => 'bi-calendar2-week-fill'],
            ['key' => 'student-status',    'label' => 'Status & History',   'href' => $basePath . 'student/status.php',       'icon' => 'bi-clipboard2-pulse-fill'],
        ],
    ];
} else {
    $navGroups[] = [
        'label' => 'Public Admission Portal',
        'items' => [
            ['key' => 'public-home',   'label' => 'Portal Overview',     'href' => $basePath . 'index.php',        'icon' => 'bi-building'],
            ['key' => 'admission',     'label' => 'Apply for Admission', 'href' => $basePath . 'admission.php',    'icon' => 'bi-file-earmark-plus-fill'],
            ['key' => 'check-status',  'label' => 'Check App Status',    'href' => $basePath . 'check-status.php', 'icon' => 'bi-search'],
        ],
    ];
}
?>
<aside class="portal-sidebar no-print" id="portalSidebar" aria-label="Primary Navigation">
    <?php if ($portalContext === 'admin' && $activeAdmin): ?>
        <div class="sidebar-student-card border-danger-subtle bg-danger-subtle">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge bg-danger text-white rounded-pill px-2 py-1 small">ADMIN</span>
                <span class="status-badge badge-success">Authenticated</span>
            </div>
            <div class="sidebar-student-name text-dark"><?= e($activeAdmin['full_name']) ?></div>
            <div class="sidebar-student-meta mono text-danger">@<?= e($activeAdmin['username']) ?></div>
            <div class="sidebar-student-course"><?= e($activeAdmin['role_title']) ?></div>
        </div>
    <?php elseif ($portalContext === 'student' && $activeStudent): ?>
        <div class="sidebar-student-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill px-2 py-1 small">
                    <?= e($activeStudent['course_code'] ?? 'STUDENT') ?> &bull; Sem <?= (int) $activeStudent['semester'] ?>
                </span>
                <span class="status-badge <?= statusBadgeClass((string) ($activeStudent['admission_status'] ?? 'Approved')) ?>">
                    <?= e($activeStudent['admission_status'] ?? 'Approved') ?>
                </span>
            </div>
            <div class="sidebar-student-name"><?= e($activeStudent['student_name']) ?></div>
            <div class="sidebar-student-meta mono"><?= e($activeStudent['register_number']) ?></div>
            <div class="sidebar-student-course text-truncate" title="<?= e($activeStudent['course'] ?? '') ?>">
                <?= e($activeStudent['course'] ?? 'Program Assigned') ?>
            </div>
        </div>
    <?php else: ?>
        <div class="sidebar-student-card">
            <div class="sidebar-student-name">Prospective Applicant</div>
            <div class="sidebar-student-course">Explore courses, submit an admission application, or sign in to your role portal.</div>
        </div>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <?php foreach ($navGroups as $group): ?>
            <div class="sidebar-section-label"><?= e($group['label']) ?></div>
            <ul class="nav flex-column gap-1">
                <?php foreach ($group['items'] as $item): ?>
                    <li class="nav-item">
                        <a href="<?= e($item['href']) ?>"
                           class="sidebar-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
                            <i class="bi <?= e($item['icon']) ?>"></i>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>

        <div class="sidebar-section-label mt-4">Account &amp; Access</div>
        <ul class="nav flex-column gap-1">
            <?php if ($portalContext === 'admin' || $portalContext === 'student'): ?>
                <li class="nav-item">
                    <a href="<?= e($basePath) ?>logout.php" class="sidebar-link text-danger-link js-confirm-logout">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </a>
                </li>
            <?php else: ?>
                <?php $currentRole = getAuthRole(); ?>
                <?php if ($currentRole === 'admin'): ?>
                    <li class="nav-item">
                        <a href="<?= e($basePath) ?>admin/dashboard.php" class="sidebar-link">
                            <i class="bi bi-speedometer2"></i>
                            <span>Go to Admin Dashboard</span>
                        </a>
                    </li>
                <?php elseif ($currentRole === 'student'): ?>
                    <li class="nav-item">
                        <a href="<?= e($basePath) ?>student/dashboard.php" class="sidebar-link">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Go to Student Dashboard</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?= e($basePath) ?>login.php" class="sidebar-link <?= $activePage === 'student-login' ? 'active' : '' ?>">
                            <i class="bi bi-person-badge"></i>
                            <span>Student Login</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= e($basePath) ?>admin-login.php" class="sidebar-link <?= $activePage === 'admin-login' ? 'active' : '' ?>">
                            <i class="bi bi-shield-lock"></i>
                            <span>Administrator Login</span>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-footer-note">
        <div class="small fw-semibold text-dark">Admissions &amp; Helpdesk</div>
        <div class="small text-muted"><?= e(INSTITUTION_PHONE) ?></div>
        <div class="small text-muted text-truncate"><?= e(INSTITUTION_EMAIL) ?></div>
    </div>
</aside>
