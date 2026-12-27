<?php
/**
 * Teacher Dashboard View (SDD 3.5.3) — Minimalist Professional Dashboard
 */
$pageTitle = 'Teacher Dashboard';
require __DIR__ . '/layouts/header.php';

$attTotal   = (int) ($attendanceOverview['total'] ?? 0);
$attPresent = (int) ($attendanceOverview['present'] ?? 0);
$attAbsent  = (int) ($attendanceOverview['absent'] ?? 0);
$attRate    = (float) ($attendanceOverview['rate'] ?? 0.0);

$circumference = 2 * M_PI * 52;
$presentArc    = $attTotal > 0 ? ($attRate / 100) * $circumference : 0;

$gradeTotal = (int) ($gradeOverview['total'] ?? 0);
$gradeAvg   = (float) ($gradeOverview['average'] ?? 0.0);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Teacher Dashboard</h1>
        <p class="page-subtitle">Manage your assigned classes, daily attendance, and student grades.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=mark_attendance" class="btn-primary btn-sm">Mark Attendance</a>
        <a href="index.php?page=add_grades" class="btn-secondary btn-sm">Add Grades</a>
    </div>
</div>

<!-- Teacher KPI Summary Cards (Strictly Scoped to Logged-In Teacher) -->
<section class="dashboard-section" aria-label="Teacher key metrics">
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Assigned Classes</div>
                <div class="kpi-value"><?php echo escape($assignedClassesCount); ?></div>
                <div class="kpi-meta"><?php echo count($teacherAssignments); ?> active assignment(s)</div>
            </div>
            <span class="kpi-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Assigned Subjects</div>
                <div class="kpi-value"><?php echo escape($assignedSubjectsCount); ?></div>
                <div class="kpi-meta">Unique taught subjects</div>
            </div>
            <span class="kpi-icon icon-sky" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Assigned Students</div>
                <div class="kpi-value"><?php echo escape($totalAssignedStudents); ?></div>
                <div class="kpi-meta">Across your assigned sections</div>
            </div>
            <span class="kpi-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-body">
                <div class="kpi-label">Attendance Overview</div>
                <div class="kpi-value"><?php echo escape($attRate); ?>%</div>
                <div class="kpi-meta"><?php echo escape($attPresent); ?> Present &middot; <?php echo escape($attAbsent); ?> Absent</div>
            </div>
            <span class="kpi-icon icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
            </span>
        </div>
    </div>
</section>

<!-- Quick Actions -->
<section class="dashboard-section" aria-label="Quick actions">
    <h2 class="section-heading">Quick Actions</h2>
    <div class="quick-actions-grid quick-actions-grid-3">
        <a href="index.php?page=mark_attendance" class="quick-action-tile">
            <div class="action-icon action-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                    <path d="m9 16 2 2 4-4"/>
                </svg>
            </div>
            <div>
                <h3>Mark Attendance</h3>
                <p>Class-wise attendance marking</p>
            </div>
        </a>

        <a href="index.php?page=add_grades" class="quick-action-tile">
            <div class="action-icon action-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                </svg>
            </div>
            <div>
                <h3>Add Grades</h3>
                <p>Enter marks by class &amp; subject</p>
            </div>
        </a>

        <a href="index.php?page=student_info" class="quick-action-tile">
            <div class="action-icon action-icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="10" cy="7" r="4"/>
                    <path d="M10.3 15H7a4 4 0 0 0-4 4v2"/>
                    <circle cx="17" cy="17" r="3"/>
                    <path d="m21 21-1.9-1.9"/>
                </svg>
            </div>
            <div>
                <h3>Student Info</h3>
                <p>Search assigned students</p>
            </div>
        </a>
    </div>
</section>

<!-- Visual Overview & Recent Grade Activities -->
<section class="dashboard-grid-2" aria-label="Attendance and recent grade activities">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Assigned Classes Attendance</h2>
                <p class="panel-subtitle">Records across students in your classes</p>
            </div>
            <span class="badge badge-blue"><?php echo escape($attTotal); ?> Total</span>
        </div>
        <div class="panel-body">
            <?php if ($attTotal === 0): ?>
                <p class="empty-note">No attendance records logged for your assigned classes yet.</p>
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
                <h2 class="panel-title">Recent Grade Activities</h2>
                <p class="panel-subtitle">Average score: <?php echo escape($gradeAvg); ?>% (<?php echo escape($gradeTotal); ?> entries)</p>
            </div>
            <a href="index.php?page=add_grades" class="btn-secondary btn-sm">Manage Grades</a>
        </div>
        <div class="panel-body">
            <?php if (empty($recentAssignedGrades)): ?>
                <p class="empty-note">No grades recorded for your assigned subjects yet.</p>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($recentAssignedGrades as $g): ?>
                        <?php $gClass = ((int) $g['marks'] >= 70) ? 'badge-green' : (((int) $g['marks'] >= 50) ? 'badge-blue' : 'badge-red'); ?>
                        <div class="activity-item">
                            <div class="activity-main">
                                <div class="activity-title"><?php echo escape($g['student_name']); ?> (<?php echo escape($g['roll_number'] ?: '—'); ?>)</div>
                                <div class="activity-sub">
                                    <?php echo escape($g['subject']); ?>
                                    <?php echo !empty($g['program_name']) ? ' &middot; ' . escape($g['program_name'] . ' ' . $g['section_name']) : ''; ?>
                                </div>
                            </div>
                            <span class="badge <?php echo $gClass; ?>"><?php echo escape($g['marks']); ?>/100</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Class-wise / Overall Student Roster -->
<section class="dashboard-section">
    <div class="section-header-row">
        <h2 class="section-heading">My Assigned Students</h2>
        <div class="view-mode-switch" role="group" aria-label="View mode">
            <a href="index.php?page=teacher_dashboard&view=class" class="btn-sm <?php echo ($viewMode === 'class') ? 'btn-primary' : 'btn-secondary'; ?>">
                Class-wise View
            </a>
            <a href="index.php?page=teacher_dashboard&view=overall" class="btn-sm <?php echo ($viewMode === 'overall') ? 'btn-primary' : 'btn-secondary'; ?>">
                Overall View (All Assigned Classes)
            </a>
        </div>
    </div>

    <?php if (empty($teacherAssignments)): ?>
        <div class="info-card">
            <p class="empty-note">You currently have no classes or subjects assigned by the Admin. Please contact the Admin to assign your classes.</p>
        </div>
    <?php else: ?>
        <?php if ($viewMode === 'class'): ?>
            <div class="form-card filter-bar-card">
                <form method="GET" action="index.php" class="filter-bar-form" data-academic-form="teacher" data-require-subject="1">
                    <input type="hidden" name="page" value="teacher_dashboard">
                    <input type="hidden" name="view" value="class">

                    <div class="filter-field">
                        <label for="td_program_id" class="filter-label">Program</label>
                        <select id="td_program_id" name="program_id" class="form-control form-control-sm academic-program-select" required>
                            <option value="">-- Select Program --</option>
                            <?php foreach ($assignedPrograms as $prog): ?>
                                <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($selectedProgramId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($prog['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="td_semester_id" class="filter-label">Semester</label>
                        <select id="td_semester_id" name="semester_id" class="form-control form-control-sm academic-semester-select" required>
                            <option value="">-- Select Semester --</option>
                            <?php foreach ($assignedSemesters as $sem): ?>
                                <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($selectedSemesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sem['semester_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="td_section_id" class="filter-label">Section</label>
                        <select id="td_section_id" name="section_id" class="form-control form-control-sm academic-section-select" required>
                            <option value="">-- Select Section --</option>
                            <?php foreach ($assignedSections as $sec): ?>
                                <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($selectedSectionId === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sec['section_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="td_subject_id" class="filter-label">Subject</label>
                        <select id="td_subject_id" name="subject_id" class="form-control form-control-sm academic-subject-select" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($assignedSubjects as $sub): ?>
                                <option value="<?php echo (int) $sub['subject_id']; ?>" <?php echo ($selectedSubjectId === (int) $sub['subject_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sub['subject_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn-primary btn-sm">Load Class</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="class-banner">
                Showing all students from your <strong><?php echo count($teacherAssignments); ?> assigned class/subject(s)</strong> (sorted by Roll Number).
            </div>
        <?php endif; ?>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Program</th>
                        <th>Semester</th>
                        <th>Section</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignedStudents)): ?>
                        <tr>
                            <td colspan="6" class="empty-cell">No students enrolled in the selected assigned class yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($assignedStudents as $stu): ?>
                            <tr>
                                <td><strong><?php echo escape($stu['roll_number'] ?: '—'); ?></strong></td>
                                <td><?php echo escape($stu['full_name']); ?></td>
                                <td><?php echo escape($stu['program_name'] ?? '—'); ?></td>
                                <td><?php echo escape($stu['semester_name'] ?? '—'); ?></td>
                                <td><span class="badge badge-blue"><?php echo escape($stu['section_name'] ?? '—'); ?></span></td>
                                <td>
                                    <a href="index.php?page=student_info&student_id=<?php echo (int) $stu['student_id']; ?>" class="btn-secondary btn-sm">View Profile</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="dashboard-section">
    <h2 class="section-heading">Today's Attendance &mdash; <?php echo escape($todayDate); ?></h2>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($todayAttendance)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell">No attendance records marked for your assigned classes today.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($todayAttendance as $record): ?>
                        <?php
                        $statusClass = ($record['status'] === 'Present') ? 'badge-green' : 'badge-red';
                        $confirmMsg  = 'Are you sure you want to delete today\'s attendance record for "' . $record['student_name'] . '"?';
                        $classLabel  = !empty($record['program_name'])
                            ? ($record['program_name'] . ' — ' . $record['semester_name'] . ' (' . $record['section_name'] . ')')
                            : $record['class'];
                        ?>
                        <tr>
                            <td><strong><?php echo escape($record['roll_number'] ?: '—'); ?></strong></td>
                            <td><?php echo escape($record['student_name']); ?></td>
                            <td><?php echo escape($classLabel); ?></td>
                            <td>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo escape($record['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="index.php?page=mark_attendance&edit_id=<?php echo (int) $record['attendance_id']; ?>" class="btn-secondary btn-sm">
                                        Edit
                                    </a>
                                    <form method="POST" action="index.php?page=delete_attendance" class="delete-confirm-form" data-confirm="<?php echo escape($confirmMsg); ?>">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="attendance_id" value="<?php echo (int) $record['attendance_id']; ?>">
                                        <input type="hidden" name="return_to" value="teacher_dashboard">
                                        <button type="submit" class="btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
