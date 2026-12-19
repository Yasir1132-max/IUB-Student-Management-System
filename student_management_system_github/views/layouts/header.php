<?php
/**
 * Shared Dashboard Header Layout (SDD 3.1 - 3.5)
 */
$pageTitle    = $pageTitle ?? 'Student Management System';
$userFullName = $_SESSION['full_name'] ?? 'User';
$userRole     = $_SESSION['role'] ?? '';
$isGuest      = ($userRole === '');
$displayName  = ($userRole === 'Admin') ? 'Admin' : ($isGuest ? 'Guest' : $userFullName);
$displayRole  = $isGuest ? 'Guest' : $userRole;
$initials     = getInitials($displayName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($pageTitle); ?> | Student Management System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo (int) filemtime(__DIR__ . '/../../assets/css/style.css'); ?>">
</head>
<body class="app-body<?php echo $isGuest ? ' login-app-body' : ''; ?>">
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" id="sidebarToggleBtn" class="mobile-menu-btn" aria-label="Toggle navigation menu" aria-expanded="false">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <a href="index.php?page=<?php echo escape($isGuest ? 'login' : strtolower($userRole) . '_dashboard'); ?>" class="topbar-brand">
                <span class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </span>
                <span class="brand-title">Student Management System</span>
            </a>
        </div>

        <div class="topbar-user">
            <div class="user-chip">
                <span class="user-avatar"><?php echo escape($initials); ?></span>
                <div class="user-meta">
                    <span class="user-name"><?php echo escape($displayName); ?></span>
                    <span class="user-role-tag"><?php echo escape($displayRole); ?></span>
                </div>
            </div>
            <?php if (!$isGuest): ?>
            <a href="index.php?page=logout" class="logout-btn" title="Logout" aria-label="Logout">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span class="logout-label">Logout</span>
            </a>
            <?php endif; ?>
        </div>
    </header>

    <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?php echo escape($flash['type']); ?>" role="status">
                    <?php echo escape($flash['message']); ?>
                </div>
            <?php endif; ?>
