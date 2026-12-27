<?php
/**
 * Admin Dashboard View (SDD 3.5.2) — Minimalist Professional Dashboard
 */
$pageTitle = 'Admin Dashboard';
require __DIR__ . '/layouts/header.php';

$attTotal   = (int) ($attendanceOverview['total'] ?? 0);
$attPresent = (int) ($attendanceOverview['present'] ?? 0);
$attAbsent  = (int) ($attendanceOverview['absent'] ?? 0);
$attRate    = (float) ($attendanceOverview['rate'] ?? 0.0);

$circumference = 2 * M_PI * 52;
$presentArc    = $attTotal > 0 ? ($attRate / 100) * $circumference : 0;

$gradeTotal = (int) ($gradeOverview['total'] ?? 0);
$gradeAvg   = (float) ($gradeOverview['average'] ?? 0.0);
$gradeHigh  = (int) ($gradeOverview['highest'] ?? 0);

$gradeBrackets = [
    ['label' => 'Excellent (85–100)',  'count' => (int) ($gradeOverview['excellent'] ?? 0),     'bar' => 'bar-fill-green'],
    ['label' => 'Good (70–84)',        'count' => (int) ($gradeOverview['good'] ?? 0),          'bar' => 'bar-fill-blue'],
    ['label' => 'Satisfactory (50–69)','count' => (int) ($gradeOverview['satisfactory'] ?? 0),  'bar' => 'bar-fill-amber'],
    ['label' => 'Needs Support (< 50)','count' => (int) ($gradeOverview['needs_support'] ?? 0), 'bar' => 'bar-fill-red'],
];
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="page-subtitle">System overview, academic structure metrics, and recent records.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=register_user" class="btn-primary btn-sm">+ Register User</a>
        <a href="index.php?page=academic_management" class="btn-secondary btn-sm">Academic Setup</a>
    </div>
</div>

<!-- KPI Summary Cards (Live MySQL Totals) -->
<section class="dashboard-section" aria-label="System key metrics">
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Total Students</div>
                <div class="kpi-value"><?php echo escape($totalStudents); ?></div>
                <div class="kpi-meta"><?php echo escape($recentCount); ?> new users in 30 days</div>
            </div>
            <span class="kpi-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Total Teachers</div>
                <div class="kpi-value"><?php echo escape($totalTeachers); ?></div>
                <div class="kpi-meta">Active faculty accounts</div>
            </div>
            <span class="kpi-icon icon-sky" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Academic Programs</div>
                <div class="kpi-value"><?php echo escape($totalPrograms); ?></div>
                <div class="kpi-meta">8 semesters per program</div>
            </div>
            <span class="kpi-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Total Subjects</div>
                <div class="kpi-value"><?php echo escape($totalSubjects); ?></div>
                <div class="kpi-meta"><?php echo escape($gradeTotal); ?> grade records logged</div>
            </div>
            <span class="kpi-icon icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </span>
        </div>
    </div>
</section>

<!-- Visual Analytics: Attendance Overview & Academic Performance -->
<section class="dashboard-grid-2" aria-label="Attendance and academic charts">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Attendance Overview</h2>
                <p class="panel-subtitle">Overall attendance distribution across all records</p>
            </div>
            <span class="badge badge-blue"><?php echo escape($attTotal); ?> Records</span>
        </div>
        <div class="panel-body">
            <?php if ($attTotal === 0): ?>
                <p class="empty-note">No attendance records have been logged yet.</p>
            <?php else: ?>
                <div class="donut-chart-wrap">
                    <div class="donut-svg-box">
                        <svg class="donut-svg" viewBox="0 0 136 136" aria-label="Attendance rate <?php echo escape($attRate); ?> percent">
                            <circle cx="68" cy="68" r="52" fill="none" stroke="#fee2e2" stroke-width="14"/>
                            <circle
                                cx="68" cy="68" r="52"
                                fill="none"
                                stroke="#10b981"
                                stroke-width="14"
                                stroke-linecap="round"
                                stroke-dasharray="<?php echo number_format($presentArc, 2, '.', '') . ' ' . number_format($circumference, 2, '.', ''); ?>"
                            />
                        </svg>
                        <div class="donut-center-text">
                            <span class="donut-percent"><?php echo escape($attRate); ?>%</span>
                            <span class="donut-caption">Present</span>
                        </div>
                    </div>
                    <div class="donut-legend">
                        <div class="legend-item">
                            <span class="legend-label"><span class="legend-dot dot-green"></span>Present</span>
                            <span class="legend-value"><?php echo escape($attPresent); ?></span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-label"><span class="legend-dot dot-red"></span>Absent</span>
                            <span class="legend-value"><?php echo escape($attAbsent); ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Academic Performance Overview</h2>
                <p class="panel-subtitle">Marks distribution across recorded assessments</p>
            </div>
            <span class="badge badge-blue"><?php echo escape($gradeTotal); ?> Graded</span>
        </div>
        <div class="panel-body">
            <?php if ($gradeTotal === 0): ?>
                <p class="empty-note">No grade records have been entered yet.</p>
            <?php else: ?>
                <div class="metric-inline-summary">
                    <div class="metric-mini">
                        <div class="metric-mini-label">Average Marks</div>
                        <div class="metric-mini-val"><?php echo escape($gradeAvg); ?>%</div>
                    </div>
                    <div class="metric-mini">
                        <div class="metric-mini-label">Highest Score</div>
                        <div class="metric-mini-val"><?php echo escape($gradeHigh); ?>/100</div>
                    </div>
                    <div class="metric-mini">
                        <div class="metric-mini-label">Assessments</div>
                        <div class="metric-mini-val"><?php echo escape($gradeTotal); ?></div>
                    </div>
                </div>
                <div class="bar-chart-list">
                    <?php foreach ($gradeBrackets as $bracket): ?>
                        <?php $pct = $gradeTotal > 0 ? round(($bracket['count'] / $gradeTotal) * 100, 1) : 0; ?>
                        <div>
                            <div class="bar-row-meta">
                                <span class="bar-row-label"><?php echo escape($bracket['label']); ?></span>
                                <span class="bar-row-count"><?php echo escape($bracket['count']); ?> (<?php echo escape($pct); ?>%)</span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill <?php echo $bracket['bar']; ?>" style="width: <?php echo escape($pct); ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Quick Actions -->
<section class="dashboard-section" aria-label="Quick actions">
    <h2 class="section-heading">Quick Actions</h2>
    <div class="quick-actions-grid">
        <a href="index.php?page=register_user" class="quick-action-tile">
            <span class="action-icon action-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
            </span>
            <div>
                <h3>Register User</h3>
                <p>Add students or teachers</p>
            </div>
        </a>

        <a href="index.php?page=academic_management" class="quick-action-tile">
            <span class="action-icon action-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </span>
            <div>
                <h3>Academic Setup</h3>
                <p>Programs, sections &amp; subjects</p>
            </div>
        </a>

        <a href="index.php?page=teacher_assignments" class="quick-action-tile">
            <span class="action-icon action-icon-sky" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </span>
            <div>
                <h3>Teacher Assignments</h3>
                <p>Assign classes &amp; subjects</p>
            </div>
        </a>

        <a href="index.php?page=student_list" class="quick-action-tile">
            <span class="action-icon action-icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <div>
                <h3>Student Directory</h3>
                <p>Filter, edit, or manage students</p>
            </div>
        </a>
    </div>
</section>

<!-- Recent Registrations & Recent Academic Activity -->
<section class="dashboard-grid-2" aria-label="Recent activities">
    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Recent Registrations</h2>
            <a href="index.php?page=student_list" class="btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-card" style="border: none; border-radius: 0; box-shadow: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentRegistrations)): ?>
                        <tr>
                            <td colspan="3" class="empty-cell">No recent registrations found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentRegistrations as $user): ?>
                            <?php $badgeClass = ($user['role'] === 'Teacher') ? 'badge-green' : 'badge-blue'; ?>
                            <tr>
                                <td><strong><?php echo escape($user['full_name']); ?></strong></td>
                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo escape($user['role']); ?></span></td>
                                <td><?php echo escape(date('d M Y', strtotime($user['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Recent Academic Activities</h2>
            <span class="panel-subtitle">Latest grades &amp; attendance</span>
        </div>
        <div class="panel-body">
            <?php if (empty($recentGrades) && empty($recentAttendance)): ?>
                <p class="empty-note">No recent grade or attendance activity recorded yet.</p>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach (array_slice($recentGrades, 0, 3) as $g): ?>
                        <div class="activity-item">
                            <div class="activity-main">
                                <div class="activity-title"><?php echo escape($g['student_name']); ?> &mdash; <?php echo escape($g['subject']); ?></div>
                                <div class="activity-sub">Grade logged by <?php echo escape($g['teacher_name']); ?></div>
                            </div>
                            <span class="badge badge-blue"><?php echo escape($g['marks']); ?>/100</span>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach (array_slice($recentAttendance, 0, 3) as $a): ?>
                        <?php $attBadge = ($a['status'] === 'Present') ? 'badge-green' : 'badge-red'; ?>
                        <div class="activity-item">
                            <div class="activity-main">
                                <div class="activity-title"><?php echo escape($a['student_name']); ?> &mdash; Attendance</div>
                                <div class="activity-sub">
                                    <?php echo escape(date('d M Y', strtotime($a['date']))); ?>
                                    <?php echo !empty($a['subject_name']) ? ' &middot; ' . escape($a['subject_name']) : ''; ?>
                                </div>
                            </div>
                            <span class="badge <?php echo $attBadge; ?>"><?php echo escape($a['status']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
