<?php
/**
 * Attendance View (FR003, FR008, UC003, UC006)
 */
$pageTitle = ($viewMode === 'teacher') ? 'Mark Attendance' : 'My Attendance';
require __DIR__ . '/layouts/header.php';
?>

<?php if ($viewMode === 'teacher'): ?>
    <div class="page-header">
        <div>
            <h1 class="page-title">Attendance Management</h1>
            <p class="page-subtitle">Mark, review, update, or filter attendance for your assigned classes.</p>
        </div>
        <div class="page-header-actions">
            <a href="index.php?page=teacher_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <?php if (!empty($editingAttendance)): ?>
        <section class="dashboard-section">
            <h2 class="section-heading">Edit Attendance Record</h2>

            <div class="form-card">
                <form method="POST" action="index.php?page=update_attendance">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="attendance_id" value="<?php echo (int) $editingAttendance['attendance_id']; ?>">
                    <input type="hidden" name="filter_date" value="<?php echo escape($dateFilter); ?>">

                    <div class="form-grid form-grid-3">
                        <div class="form-group">
                            <label>Student</label>
                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo escape(($editingAttendance['roll_number'] ? $editingAttendance['roll_number'] . ' — ' : '') . $editingAttendance['student_name']); ?>"
                                disabled
                            >
                        </div>

                        <div class="form-group">
                            <label>Date</label>
                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo escape(date('d M Y', strtotime($editingAttendance['date']))); ?>"
                                disabled
                            >
                        </div>

                        <div class="form-group">
                            <label for="edit_attendance_status">Status</label>
                            <select id="edit_attendance_status" name="status" class="form-control" required>
                                <option value="Present" <?php echo ($editingAttendance['status'] === 'Present') ? 'selected' : ''; ?>>Present</option>
                                <option value="Absent" <?php echo ($editingAttendance['status'] === 'Absent') ? 'selected' : ''; ?>>Absent</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Update Attendance</button>
                        <a href="index.php?page=mark_attendance" class="btn-secondary">Cancel Edit</a>
                    </div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="dashboard-section">
        <div class="section-header-row">
            <h2 class="section-heading">Mark Daily Attendance &mdash; <?php echo escape(date('d M Y', strtotime($todayDate))); ?></h2>
        </div>

        <?php if (empty($teacherAssignments)): ?>
            <div class="info-card">
                <p class="empty-note">You have no assigned classes or subjects yet. Please contact Admin to assign your classes before marking attendance.</p>
            </div>
        <?php else: ?>
            <div class="form-card filter-bar-card">
                <form method="GET" action="index.php" class="filter-bar-form" data-academic-form="teacher" data-require-subject="1">
                    <input type="hidden" name="page" value="mark_attendance">

                    <div class="filter-field">
                        <label for="att_program_id" class="filter-label">1. Program</label>
                        <select id="att_program_id" name="program_id" class="form-control form-control-sm academic-program-select" required>
                            <option value="">-- Select Program --</option>
                            <?php foreach ($assignedPrograms as $prog): ?>
                                <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($selectedProgramId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($prog['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="att_semester_id" class="filter-label">2. Semester</label>
                        <select id="att_semester_id" name="semester_id" class="form-control form-control-sm academic-semester-select" required>
                            <option value="">-- Select Semester --</option>
                            <?php foreach ($assignedSemesters as $sem): ?>
                                <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($selectedSemesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sem['semester_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="att_section_id" class="filter-label">3. Section</label>
                        <select id="att_section_id" name="section_id" class="form-control form-control-sm academic-section-select" required>
                            <option value="">-- Select Section --</option>
                            <?php foreach ($assignedSections as $sec): ?>
                                <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($selectedSectionId === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sec['section_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="att_subject_id" class="filter-label">4. Subject</label>
                        <select id="att_subject_id" name="subject_id" class="form-control form-control-sm academic-subject-select" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($assignedSubjects as $sub): ?>
                                <option value="<?php echo (int) $sub['subject_id']; ?>" <?php echo ($selectedSubjectId === (int) $sub['subject_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sub['subject_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn-primary btn-sm">Load Class Students</button>
                    </div>
                </form>
            </div>

            <?php if ($selectedClassInfo): ?>
                <div class="class-banner">
                    Selected Class: <strong><?php echo escape($selectedClassInfo); ?></strong>
                </div>
            <?php endif; ?>

            <div class="table-card">
                <?php if (!$selectedClassInfo): ?>
                    <div class="empty-block">Please select Program, Semester, Section, and Subject above to load students.</div>
                <?php elseif (empty($students)): ?>
                    <div class="empty-block">No students are enrolled in this assigned class yet.</div>
                <?php else: ?>
                    <form method="POST" action="index.php?page=mark_attendance">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="program_id" value="<?php echo (int) $selectedProgramId; ?>">
                        <input type="hidden" name="semester_id" value="<?php echo (int) $selectedSemesterId; ?>">
                        <input type="hidden" name="section_id" value="<?php echo (int) $selectedSectionId; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo (int) $selectedSubjectId; ?>">

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th>Student ID</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <?php
                                    $sid = (int) $student['student_id'];
                                    $currentStatus = $todayStatusMap[$sid] ?? 'Present';
                                    ?>
                                    <tr>
                                        <td><strong><?php echo escape($student['roll_number'] ?: '—'); ?></strong></td>
                                        <td><strong><?php echo escape($student['full_name']); ?></strong></td>
                                        <td>STU-<?php echo escape(str_pad((string) $sid, 4, '0', STR_PAD_LEFT)); ?></td>
                                        <td>
                                            <div class="radio-group">
                                                <label class="radio-pill radio-present">
                                                    <input
                                                        type="radio"
                                                        name="status[<?php echo $sid; ?>]"
                                                        value="Present"
                                                        <?php echo ($currentStatus === 'Present') ? 'checked' : ''; ?>
                                                    >
                                                    <span>Present</span>
                                                </label>
                                                <label class="radio-pill radio-absent">
                                                    <input
                                                        type="radio"
                                                        name="status[<?php echo $sid; ?>]"
                                                        value="Absent"
                                                        <?php echo ($currentStatus === 'Absent') ? 'checked' : ''; ?>
                                                    >
                                                    <span>Absent</span>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <div class="table-footer-actions">
                            <button type="submit" class="btn-primary">Save Today's Attendance</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <div class="section-header-row">
            <h2 class="section-heading">Attendance Records (View &amp; Update)</h2>
        </div>

        <div class="form-card filter-bar-card">
            <form method="GET" action="index.php" class="filter-bar-form">
                <input type="hidden" name="page" value="mark_attendance">
                <input type="hidden" name="program_id" value="<?php echo (int) $selectedProgramId; ?>">
                <input type="hidden" name="semester_id" value="<?php echo (int) $selectedSemesterId; ?>">
                <input type="hidden" name="section_id" value="<?php echo (int) $selectedSectionId; ?>">
                <input type="hidden" name="subject_id" value="<?php echo (int) $selectedSubjectId; ?>">

                <div class="filter-field filter-field-grow">
                    <label for="att_search_q" class="filter-label">Student Name, Roll No or ID</label>
                    <input
                        type="text"
                        id="att_search_q"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Search by Name, Roll No or ID"
                        value="<?php echo escape($searchQuery); ?>"
                    >
                </div>
                <div class="filter-field">
                    <label for="att_date_from" class="filter-label">From Date</label>
                    <input
                        type="date"
                        id="att_date_from"
                        name="date_from"
                        class="form-control form-control-sm"
                        value="<?php echo escape($dateFrom); ?>"
                    >
                </div>
                <div class="filter-field">
                    <label for="att_date_to" class="filter-label">To Date</label>
                    <input
                        type="date"
                        id="att_date_to"
                        name="date_to"
                        class="form-control form-control-sm"
                        value="<?php echo escape($dateTo); ?>"
                    >
                </div>
                <div class="filter-field">
                    <label for="att_status_filter" class="filter-label">Status</label>
                    <select id="att_status_filter" name="status" class="form-control form-control-sm">
                        <option value="">All Statuses</option>
                        <option value="Present" <?php echo ($statusFilter === 'Present') ? 'selected' : ''; ?>>Present</option>
                        <option value="Absent" <?php echo ($statusFilter === 'Absent') ? 'selected' : ''; ?>>Absent</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                    <a href="index.php?page=mark_attendance" class="btn-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Roll No</th>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceHistory)): ?>
                        <tr>
                            <td colspan="6" class="empty-cell">
                                <?php echo $hasFilters ? 'No attendance records found matching your filter criteria.' : 'No attendance records found for your assigned classes.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceHistory as $row): ?>
                            <?php
                            $badgeClass = ($row['status'] === 'Present') ? 'badge-green' : 'badge-red';
                            $confirmAtt = 'Are you sure you want to delete the attendance record for "'
                                        . $row['student_name'] . '" on ' . date('d M Y', strtotime($row['date'])) . '?';
                            $editHref   = 'index.php?page=mark_attendance&edit_id=' . (int) $row['attendance_id']
                                        . '&program_id=' . (int) $selectedProgramId
                                        . '&semester_id=' . (int) $selectedSemesterId
                                        . '&section_id=' . (int) $selectedSectionId
                                        . '&subject_id=' . (int) $selectedSubjectId;
                            ?>
                            <tr>
                                <td><?php echo escape(date('d M Y', strtotime($row['date']))); ?></td>
                                <td><strong><?php echo escape($row['roll_number'] ?: '—'); ?></strong></td>
                                <td><strong><?php echo escape($row['student_name']); ?></strong></td>
                                <td><?php echo escape($row['subject_name'] ?: 'General'); ?></td>
                                <td>
                                    <span class="badge <?php echo $badgeClass; ?>">
                                        <?php echo escape($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?php echo $editHref; ?>" class="btn-secondary btn-sm">
                                            Edit
                                        </a>
                                        <form method="POST" action="index.php?page=delete_attendance" class="delete-confirm-form" data-confirm="<?php echo escape($confirmAtt); ?>">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="attendance_id" value="<?php echo (int) $row['attendance_id']; ?>">
                                            <input type="hidden" name="filter_date" value="<?php echo escape($dateFilter); ?>">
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

<?php else: ?>
    <div class="page-header">
        <div>
            <h1 class="page-title">My Attendance History</h1>
            <p class="page-subtitle">Review your overall attendance counts and filter session records by date or status.</p>
        </div>
        <div class="page-header-actions">
            <a href="index.php?page=student_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2 class="section-heading">Attendance Summary</h2>

        <div class="info-card summary-strip">
            <div class="attendance-boxes">
                <div class="att-box att-box-present">
                    <span class="att-count"><?php echo escape($summary['present']); ?></span>
                    <span class="att-label">Total Present</span>
                </div>
                <div class="att-box att-box-absent">
                    <span class="att-count"><?php echo escape($summary['absent']); ?></span>
                    <span class="att-label">Total Absent</span>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <h2 class="section-heading">Attendance History</h2>

        <div class="form-card filter-bar-card">
            <form method="GET" action="index.php" class="filter-bar-form">
                <input type="hidden" name="page" value="my_attendance">
                <div class="filter-field">
                    <label for="stu_date_from" class="filter-label">From Date</label>
                    <input
                        type="date"
                        id="stu_date_from"
                        name="date_from"
                        class="form-control form-control-sm"
                        value="<?php echo escape($dateFrom); ?>"
                    >
                </div>
                <div class="filter-field">
                    <label for="stu_date_to" class="filter-label">To Date</label>
                    <input
                        type="date"
                        id="stu_date_to"
                        name="date_to"
                        class="form-control form-control-sm"
                        value="<?php echo escape($dateTo); ?>"
                    >
                </div>
                <div class="filter-field">
                    <label for="stu_status_filter" class="filter-label">Status</label>
                    <select id="stu_status_filter" name="status" class="form-control form-control-sm">
                        <option value="">All Statuses</option>
                        <option value="Present" <?php echo ($statusFilter === 'Present') ? 'selected' : ''; ?>>Present</option>
                        <option value="Absent" <?php echo ($statusFilter === 'Absent') ? 'selected' : ''; ?>>Absent</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                    <a href="index.php?page=my_attendance" class="btn-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Marked By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="3" class="empty-cell">
                                <?php echo $hasFilters ? 'No attendance records found matching your selected filters.' : 'No attendance records found yet.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $record): ?>
                            <?php $badgeClass = ($record['status'] === 'Present') ? 'badge-green' : 'badge-red'; ?>
                            <tr>
                                <td><?php echo escape(date('d M Y', strtotime($record['date']))); ?></td>
                                <td>
                                    <span class="badge <?php echo $badgeClass; ?>">
                                        <?php echo escape($record['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo escape($record['teacher_name']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/layouts/footer.php'; ?>
