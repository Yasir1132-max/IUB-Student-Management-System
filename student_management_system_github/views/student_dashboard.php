<?php
/**
 * Student Dashboard View (FR006 / SDD 3.5.4) — Minimalist Professional Dashboard
 */
$pageTitle = 'Student Dashboard';
require __DIR__ . '/layouts/header.php';

$presentCount = (int) ($attendanceSummary['present'] ?? 0);
$absentCount  = (int) ($attendanceSummary['absent'] ?? 0);
$totalAtt     = $presentCount + $absentCount;
$attRate      = $totalAtt > 0 ? round(($presentCount / $totalAtt) * 100, 1) : 0.0;

$circumference = 2 * M_PI * 52;
$presentArc    = $totalAtt > 0 ? ($attRate / 100) * $circumference : 0;
$subjectsCount = count($allGrades);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Student Dashboard</h1>
        <p class="page-subtitle">Your attendance summary, subject performance, and academic profile.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=my_attendance" class="btn-secondary btn-sm">Attendance History</a>
        <a href="index.php?page=my_grades" class="btn-primary btn-sm">Subject-wise Grades</a>
    </div>
</div>

<!-- KPI Summary Cards (Strictly Logged-in Student Data) -->
<section class="dashboard-section" aria-label="Student key metrics">
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Attendance Rate</div>
                <div class="kpi-value"><?php echo escape($attRate); ?>%</div>
                <div class="kpi-meta"><?php echo escape($totalAtt); ?> total class sessions</div>
            </div>
            <span class="kpi-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Present Days</div>
                <div class="kpi-value"><?php echo escape($presentCount); ?></div>
                <div class="kpi-meta">Confirmed present sessions</div>
            </div>
            <span class="kpi-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Absent Days</div>
                <div class="kpi-value"><?php echo escape($absentCount); ?></div>
                <div class="kpi-meta">Recorded absences</div>
            </div>
            <span class="kpi-icon icon-red" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Average Marks</div>
                <div class="kpi-value"><?php echo escape($averageMarks); ?>%</div>
                <div class="kpi-meta"><?php echo escape($subjectsCount); ?> graded subject(s)</div>
            </div>
            <span class="kpi-icon icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M18 20V4"/><path d="M6 20v-4"/></svg>
            </span>
        </div>
    </div>
</section>

<!-- Attendance Summary Chart & Personal Academic Info -->
<section class="dashboard-grid-2" aria-label="Attendance and profile overview">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Attendance Summary</h2>
                <p class="panel-subtitle">Visual overview of your recorded sessions</p>
            </div>
            <a href="index.php?page=my_attendance" class="btn-secondary btn-sm">Full History</a>
        </div>
        <div class="panel-body">
            <?php if ($totalAtt === 0): ?>
                <div class="attendance-boxes">
                    <div class="att-box att-box-present">
                        <span class="att-count">0</span>
                        <span class="att-label">Present</span>
                    </div>
                    <div class="att-box att-box-absent">
                        <span class="att-count">0</span>
                        <span class="att-label">Absent</span>
                    </div>
                </div>
            <?php else: ?>
                <div class="donut-chart-wrap">
                    <div class="donut-svg-box">
                        <svg class="donut-svg" viewBox="0 0 136 136" aria-label="Your attendance rate <?php echo escape($attRate); ?> percent">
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
                            <span class="legend-value"><?php echo escape($presentCount); ?></span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-label"><span class="legend-dot dot-red"></span>Absent</span>
                            <span class="legend-value"><?php echo escape($absentCount); ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Academic &amp; Personal Profile</h2>
                <p class="panel-subtitle">Your current enrollment details</p>
            </div>
            <a href="index.php?page=my_profile" class="btn-secondary btn-sm">My Profile</a>
        </div>
        <div class="panel-body">
            <?php if (!empty($studentProfile)): ?>
                <div class="profile-rows">
                    <div class="profile-row">
                        <span class="profile-key">Student ID</span>
                        <span class="profile-val">STU-<?php echo escape(str_pad((string) $studentProfile['student_id'], 4, '0', STR_PAD_LEFT)); ?></span>
                    </div>
                    <?php if (!empty($studentProfile['roll_number'])): ?>
                        <div class="profile-row">
                            <span class="profile-key">Roll Number</span>
                            <span class="profile-val"><?php echo escape($studentProfile['roll_number']); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="profile-row">
                        <span class="profile-key">Program</span>
                        <span class="profile-val"><?php echo escape($studentProfile['program_name'] ?? '—'); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Semester &amp; Section</span>
                        <span class="profile-val">
                            <?php echo !empty($studentProfile['semester_name'])
                                ? escape($studentProfile['semester_name'] . ' — ' . ($studentProfile['section_name'] ?? '—'))
                                : escape($studentProfile['class']); ?>
                        </span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Enrolled</span>
                        <span class="profile-val"><?php echo escape(date('M Y', strtotime($studentProfile['enrollment_date']))); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <p class="empty-note">Student profile details are not available.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Subject-wise Performance & Recent Attendance History -->
<section class="dashboard-grid-2" aria-label="Grades and attendance history">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Subject-wise Performance</h2>
                <p class="panel-subtitle">Marks across your graded subjects</p>
            </div>
            <a href="index.php?page=my_grades" class="btn-secondary btn-sm">All Grades</a>
        </div>
        <div class="panel-body">
            <?php if (empty($allGrades)): ?>
                <p class="empty-note">No grades added yet.</p>
            <?php else: ?>
                <div class="bar-chart-list">
                    <?php foreach (array_slice($allGrades, 0, 5) as $grade): ?>
                        <?php
                        $marks = (int) $grade['marks'];
                        $barClass = ($marks >= 85) ? 'bar-fill-green' : (($marks >= 70) ? 'bar-fill-blue' : (($marks >= 50) ? 'bar-fill-amber' : 'bar-fill-red'));
                        ?>
                        <div>
                            <div class="bar-row-meta">
                                <span class="bar-row-label"><?php echo escape($grade['subject']); ?> <span style="color: var(--text-muted); font-weight: 500;">(<?php echo escape($grade['teacher_name']); ?>)</span></span>
                                <span class="bar-row-count"><?php echo escape($marks); ?>/100</span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill <?php echo $barClass; ?>" style="width: <?php echo escape(min(100, max(0, $marks))); ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Recent Attendance History</h2>
                <p class="panel-subtitle">Latest 5 attendance logs</p>
            </div>
            <a href="index.php?page=my_attendance" class="btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-card" style="border: none; border-radius: 0; box-shadow: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentAttendanceHistory)): ?>
                        <tr>
                            <td colspan="3" class="empty-cell">No attendance history recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentAttendanceHistory as $att): ?>
                            <?php $attBadge = ($att['status'] === 'Present') ? 'badge-green' : 'badge-red'; ?>
                            <tr>
                                <td><strong><?php echo escape(date('d M Y', strtotime($att['date']))); ?></strong></td>
                                <td><?php echo escape($att['subject_name'] ?? 'General'); ?></td>
                                <td><span class="badge <?php echo $attBadge; ?>"><?php echo escape($att['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
