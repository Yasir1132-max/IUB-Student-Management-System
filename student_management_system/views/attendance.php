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
            <p class="page-subtitle">Mark attendance and review your assigned class records by semester.</p>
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

        <?php if (empty($attendanceHistory)): ?>
            <div class="empty-cell"><?php echo $hasFilters ? 'No attendance records found matching your filter criteria.' : 'No attendance records found for your assigned classes.'; ?></div>
        <?php else: ?>
            <?php
            $teacherSemesterGroups = [];
            foreach ($attendanceHistory as $row) {
                $semesterKey = ($row['semester_id'] !== null) ? (string) (int) $row['semester_id'] : 'unavailable';
                $sectionKey = ($row['record_section_id'] !== null) ? (string) (int) $row['record_section_id'] : 'unavailable';
                $groupKey = $semesterKey . ':' . $sectionKey;
                if (!isset($teacherSemesterGroups[$groupKey])) {
                    $teacherSemesterGroups[$groupKey] = [
                        'semester_name' => $row['semester_name'] ?: 'Semester unavailable',
                        'semester_number' => $row['semester_number'],
                        'program_name' => $row['program_name'] ?: 'Program unavailable',
                        'section_name' => $row['section_name'] ?: 'Section unavailable',
                        'records' => [],
                    ];
                }
                $teacherSemesterGroups[$groupKey]['records'][] = $row;
            }
            ?>
            <div class="semester-list">
                <?php foreach ($teacherSemesterGroups as $group): ?>
                    <?php
                    $presentCount = 0;
                    $absentCount = 0;
                    foreach ($group['records'] as $row) {
                        if ($row['status'] === 'Present') $presentCount++;
                        elseif ($row['status'] === 'Absent') $absentCount++;
                    }
                    $semesterTitle = $group['semester_number'] !== null
                        ? $group['semester_name'] . ' (' . (int) $group['semester_number'] . ')'
                        : $group['semester_name'];
                    $subjectGroups = [];
                    foreach ($group['records'] as $row) {
                        $subjectKey = ($row['subject_id'] !== null) ? (string) (int) $row['subject_id'] : 'unavailable';
                        if (!isset($subjectGroups[$subjectKey])) {
                            $subjectGroups[$subjectKey] = [
                                'name' => $row['subject_name'] ?: 'Subject unavailable',
                                'code' => $row['subject_code'] ?? '',
                                'records' => [],
                            ];
                        }
                        $subjectGroups[$subjectKey]['records'][] = $row;
                    }
                    ?>
                    <details class="semester-record-group">
                        <summary class="semester-record-summary">
                            <span><strong><?php echo escape($semesterTitle); ?></strong><span class="semester-record-context"><?php echo escape($group['program_name'] . ' / ' . $group['section_name']); ?></span></span>
                            <span class="semester-summary-counts"><span>Total <?php echo count($group['records']); ?></span><span>Present <?php echo $presentCount; ?></span><span>Absent <?php echo $absentCount; ?></span></span>
                        </summary>
                        <div class="semester-record-content">
                            <?php foreach ($subjectGroups as $subject): ?>
                                <?php
                                $subjectPresent = 0;
                                $subjectAbsent = 0;
                                $dateGroups = [];
                                foreach ($subject['records'] as $row) {
                                    if ($row['status'] === 'Present') $subjectPresent++;
                                    elseif ($row['status'] === 'Absent') $subjectAbsent++;
                                    $dateGroups[$row['date']][] = $row;
                                }
                                ?>
                                <details class="attendance-subject-group">
                                    <summary class="attendance-subject-summary">
                                        <strong><?php echo escape($subject['name']); ?><?php if ($subject['code'] !== ''): ?> (<?php echo escape($subject['code']); ?>)<?php endif; ?></strong>
                                        <span class="semester-summary-counts"><span>Total <?php echo count($subject['records']); ?></span><span>Present <?php echo $subjectPresent; ?></span><span>Absent <?php echo $subjectAbsent; ?></span></span>
                                    </summary>
                                    <div class="attendance-subject-content">
                                        <?php foreach ($dateGroups as $date => $dateRecords): ?>
                                            <?php
                                            $datePresent = 0;
                                            $dateAbsent = 0;
                                            foreach ($dateRecords as $dateRecord) {
                                                if ($dateRecord['status'] === 'Present') $datePresent++;
                                                elseif ($dateRecord['status'] === 'Absent') $dateAbsent++;
                                            }
                                            ?>
                                            <details class="attendance-date-group">
                                                <summary class="attendance-date-summary">
                                                    <strong><?php echo escape(date('d M Y', strtotime($date))); ?></strong>
                                                    <span class="semester-summary-counts"><span>Total <?php echo count($dateRecords); ?></span><span>Present <?php echo $datePresent; ?></span><span>Absent <?php echo $dateAbsent; ?></span></span>
                                                </summary>
                                                <div class="attendance-date-content">
                                                    <table class="data-table"><thead><tr><th>Student</th><th>Roll No</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                                                        <?php foreach ($dateRecords as $row): ?>
                                                            <?php
                                                            $badgeClass = ($row['status'] === 'Present') ? 'badge-green' : 'badge-red';
                                                            $confirmAtt = 'Are you sure you want to delete the attendance record for "'
                                                                        . $row['student_name'] . '" on ' . date('d M Y', strtotime($row['date'])) . '?';
                                                            $editHref   = 'index.php?page=mark_attendance&edit_id=' . (int) $row['attendance_id']
                                                                        . '&program_id=' . (int) $row['program_id']
                                                                        . '&semester_id=' . (int) $row['semester_id']
                                                                        . '&section_id=' . (int) $row['record_section_id']
                                                                        . '&subject_id=' . (int) $row['subject_id'];
                                                            ?>
                                                            <tr>
                                                                <td><strong><?php echo escape($row['student_name']); ?></strong></td>
                                                                <td><strong><?php echo escape($row['roll_number'] ?: '—'); ?></strong></td>
                                                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo escape($row['status']); ?></span></td>
                                                                <td><div class="table-actions">
                                                                    <a href="<?php echo $editHref; ?>" class="btn-secondary btn-sm">Edit</a>
                                                                    <form method="POST" action="index.php?page=delete_attendance" class="delete-confirm-form" data-confirm="<?php echo escape($confirmAtt); ?>">
                                                                        <?php echo csrfField(); ?><input type="hidden" name="attendance_id" value="<?php echo (int) $row['attendance_id']; ?>"><input type="hidden" name="filter_date" value="<?php echo escape($dateFilter); ?>"><button type="submit" class="btn-danger btn-sm">Delete</button>
                                                                    </form>
                                                                </div></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody></table>
                                                </div>
                                            </details>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <div class="page-header">
        <div>
            <h1 class="page-title">My Attendance History</h1>
            <p class="page-subtitle">Review attendance totals and date-wise history by assigned semester.</p>
        </div>
        <div class="page-header-actions">
            <a href="index.php?page=student_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2 class="section-heading">Semester Attendance</h2>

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

        <?php
        $semesterAttendance = [];
        foreach ($assignedSemesters as $semester) {
            $key = (string) (int) $semester['semester_id'];
            $semesterAttendance[$key] = ['title' => $semester['semester_name'], 'class' => ($semester['program_name'] ?: 'Program unavailable') . ' / ' . ($semester['section_name'] ?: 'Section unavailable'), 'subjects' => [], 'records' => []];
        }
        foreach ($assignedSubjects as $subject) {
            $key = (string) (int) $subject['semester_id'];
            if (isset($semesterAttendance[$key])) $semesterAttendance[$key]['subjects'][] = $subject;
        }
        foreach ($records as $record) {
            $key = ($record['semester_id'] !== null) ? (string) (int) $record['semester_id'] : 'unavailable';
            if (!isset($semesterAttendance[$key])) {
                $semesterAttendance[$key] = [
                    'title' => ($record['semester_name'] !== null) ? $record['semester_name'] : 'Semester unavailable',
                    'class' => trim(($record['program_name'] ?? '') . ' / ' . ($record['section_name'] ?? ''), ' /'),
                    'subjects' => [],
                    'records' => [],
                ];
            }
            $semesterAttendance[$key]['records'][] = $record;
        }
        ?>
        <?php if (empty($semesterAttendance)): ?>
            <div class="empty-cell"><?php echo $hasFilters ? 'No attendance records found matching your selected filters.' : 'No semester is currently assigned to your class.'; ?></div>
        <?php else: ?>
            <div class="semester-list">
                <?php foreach ($semesterAttendance as $semester): ?>
                    <?php
                    $presentCount = 0;
                    $absentCount = 0;
                    foreach ($semester['records'] as $record) {
                        if ($record['status'] === 'Present') $presentCount++;
                        elseif ($record['status'] === 'Absent') $absentCount++;
                    }
                    ?>
                    <details class="semester-record-group">
                        <summary class="semester-record-summary">
                            <span><strong><?php echo escape($semester['title']); ?></strong><span class="semester-record-context"><?php echo escape($semester['class']); ?></span></span>
                            <span class="semester-summary-counts"><span>Total <?php echo count($semester['records']); ?></span><span>Present <?php echo $presentCount; ?></span><span>Absent <?php echo $absentCount; ?></span></span>
                        </summary>
                        <div class="semester-record-content">
                            <?php
                            $subjectGroups = [];
                            foreach ($semester['subjects'] as $subject) {
                                $subjectKey = (string) (int) $subject['subject_id'];
                                $subjectGroups[$subjectKey] = [
                                    'name' => $subject['subject_name'],
                                    'code' => $subject['subject_code'] ?? '',
                                    'teacher' => $subject['teacher_name'] ?? '',
                                    'records' => [],
                                ];
                            }
                            foreach ($semester['records'] as $record) {
                                $subjectKey = ($record['subject_id'] !== null) ? (string) (int) $record['subject_id'] : 'unavailable';
                                if (!isset($subjectGroups[$subjectKey])) {
                                    $subjectGroups[$subjectKey] = [
                                        'name' => $record['subject_name'] ?: 'Subject unavailable',
                                        'code' => $record['subject_code'] ?? '',
                                        'teacher' => '',
                                        'records' => [],
                                    ];
                                }
                                $subjectGroups[$subjectKey]['records'][] = $record;
                                if ($subjectGroups[$subjectKey]['teacher'] === '' && !empty($record['teacher_name'])) {
                                    $subjectGroups[$subjectKey]['teacher'] = $record['teacher_name'];
                                }
                            }
                            ?>
                            <?php if (empty($subjectGroups)): ?>
                                <p class="empty-cell"><?php echo $hasFilters ? 'No attendance records match the selected filters in this semester.' : 'No subjects or attendance records are currently assigned for this semester.'; ?></p>
                            <?php else: ?>
                                <?php foreach ($subjectGroups as $subject): ?>
                                    <?php
                                    $subjectPresent = 0;
                                    $subjectAbsent = 0;
                                    foreach ($subject['records'] as $record) {
                                        if ($record['status'] === 'Present') $subjectPresent++;
                                        elseif ($record['status'] === 'Absent') $subjectAbsent++;
                                    }
                                    ?>
                                    <details class="attendance-subject-group">
                                        <summary class="attendance-subject-summary">
                                            <span><strong><?php echo escape($subject['name']); ?><?php if ($subject['code'] !== ''): ?> (<?php echo escape($subject['code']); ?>)<?php endif; ?></strong><?php if ($subject['teacher'] !== ''): ?><span class="semester-record-context"><?php echo escape($subject['teacher']); ?></span><?php endif; ?></span>
                                            <span class="semester-summary-counts"><span>Total <?php echo count($subject['records']); ?></span><span>Present <?php echo $subjectPresent; ?></span><span>Absent <?php echo $subjectAbsent; ?></span></span>
                                        </summary>
                                        <div class="attendance-subject-content">
                                            <?php if (empty($subject['records'])): ?>
                                                <p class="empty-cell"><?php echo $hasFilters ? 'No records for this subject match the selected filters.' : 'No attendance has been recorded for this subject yet.'; ?></p>
                                            <?php else: ?>
                                                <table class="data-table"><thead><tr><th>Date</th><th>Teacher</th><th>Status</th></tr></thead><tbody>
                                                    <?php foreach ($subject['records'] as $record): ?>
                                                        <?php $badgeClass = ($record['status'] === 'Present') ? 'badge-green' : 'badge-red'; ?>
                                                        <tr>
                                                            <td><?php echo escape(date('d M Y', strtotime($record['date']))); ?></td>
                                                            <td><?php echo escape($record['teacher_name'] ?: '—'); ?></td>
                                                            <td><span class="badge <?php echo $badgeClass; ?>"><?php echo escape($record['status']); ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody></table>
                                            <?php endif; ?>
                                        </div>
                                    </details>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/layouts/footer.php'; ?>
