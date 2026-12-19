<?php
/**
 * Role-Based Sidebar Navigation (SDD 3.5.2 - 3.5.4)
 */
$role       = $_SESSION['role'] ?? '';
$activePage = $activePage ?? '';

$navItems = [];

if ($role === 'Admin') {
    $navItems = [
        ['page' => 'admin_dashboard',     'label' => 'Dashboard',           'icon' => 'grid'],
        ['page' => 'academic_management', 'label' => 'Academic Setup',      'icon' => 'layers'],
        ['page' => 'teacher_assignments', 'label' => 'Teacher Assignments', 'icon' => 'briefcase'],
        ['page' => 'register_user',       'label' => 'Register User',       'icon' => 'user-plus'],
        ['page' => 'student_list',        'label' => 'Student List',        'icon' => 'users'],
        ['page' => 'teacher_list',        'label' => 'Teacher List',        'icon' => 'monitor'],
    ];
} elseif ($role === 'Teacher') {
    $navItems = [
        ['page' => 'teacher_dashboard', 'label' => 'Dashboard',       'icon' => 'grid'],
        ['page' => 'mark_attendance',   'label' => 'Mark Attendance', 'icon' => 'calendar-check'],
        ['page' => 'add_grades',        'label' => 'Add Grades',      'icon' => 'edit'],
        ['page' => 'student_info',      'label' => 'Student Info',    'icon' => 'user-search'],
    ];
} elseif ($role === 'Student') {
    $navItems = [
        ['page' => 'student_dashboard', 'label' => 'Dashboard',     'icon' => 'grid'],
        ['page' => 'my_attendance',     'label' => 'My Attendance', 'icon' => 'calendar'],
        ['page' => 'my_grades',         'label' => 'My Grades',     'icon' => 'clipboard'],
        ['page' => 'my_profile',        'label' => 'My Profile',    'icon' => 'user'],
    ];
}

function renderSidebarIcon($iconName)
{
    switch ($iconName) {
        case 'grid':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>';
        case 'user-plus':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>';
        case 'users':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        case 'monitor':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>';
        case 'layers':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>';
        case 'briefcase':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>';
        case 'calendar-check':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>';
        case 'edit':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>';
        case 'user-search':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="7" r="4"/><path d="M10.3 15H7a4 4 0 0 0-4 4v2"/><circle cx="17" cy="17" r="3"/><path d="m21 21-1.9-1.9"/></svg>';
        case 'calendar':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
        case 'clipboard':
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>';
        default:
            return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
    }
}
$portalLabels = [
    'Admin'   => 'Administration',
    'Teacher' => 'Faculty Portal',
    'Student' => 'Student Portal',
];
$portalHeading = $portalLabels[$role] ?? 'Access Portal';
?>
<aside id="appSidebar" class="sidebar" aria-label="Main navigation">
    <div class="sidebar-section-label"><?php echo escape($portalHeading); ?></div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php $isActive = ($activePage === $item['page']) ? 'active' : ''; ?>
            <a href="index.php?page=<?php echo escape($item['page']); ?>" class="sidebar-link <?php echo $isActive; ?>">
                <span class="sidebar-icon" aria-hidden="true"><?php echo renderSidebarIcon($item['icon']); ?></span>
                <span class="sidebar-text"><?php echo escape($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <?php if ($role !== ''): ?>
        <a href="index.php?page=logout" class="sidebar-logout-link">
            <span class="sidebar-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            <span class="sidebar-text">Sign Out</span>
        </a>
        <?php endif; ?>
    </div>
</aside>
