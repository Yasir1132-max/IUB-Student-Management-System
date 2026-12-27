<?php
/**
 * Student Information View (FR005 / UC005)
 */
$pageTitle = 'Student Information';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Student Information</h1>
        <p class="page-subtitle">Search assigned students and view their academic and personal records.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=teacher_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
    </div>
</div>

<section class="dashboard-section">
    <h2 class="section-heading">Search Assigned Students</h2>

    <div class="form-card search-card">
        <form method="GET" action="index.php" class="filter-bar-form" data-academic-form="teacher">
            <input type="hidden" name="page" value="student_info">

            <div class="filter-field filter-field-grow">
                <label for="info_search_q" class="filter-label">Student Name, Roll No or ID</label>
                <input
                    type="text"
                    id="info_search_q"
                    name="q"
                    class="form-control form-control-sm"
                    placeholder="Search by Name, Roll No, or STU-0001"
                    value="<?php echo escape($searchQuery); ?>"
                >
            </div>

            <?php if (!empty($assignedPrograms)): ?>
                <div class="filter-field">
                    <label for="si_program_id" class="filter-label">Program</label>
                    <select id="si_program_id" name="program_id" class="form-control form-control-sm academic-program-select">
                        <option value="">All Assigned Programs</option>
                        <?php foreach ($assignedPrograms as $prog): ?>
                            <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($programId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($prog['program_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="si_semester_id" class="filter-label">Semester</label>
                    <select id="si_semester_id" name="semester_id" class="form-control form-control-sm academic-semester-select">
                        <option value="">All Semesters</option>
                        <?php foreach ($assignedSemesters as $sem): ?>
                            <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($semesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sem['semester_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="si_section_id" class="filter-label">Section</label>
                    <select id="si_section_id" name="section_id" class="form-control form-control-sm academic-section-select">
                        <option value="">All Sections</option>
                        <?php foreach ($assignedSections as $sec): ?>
                            <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($sectionId === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sec['section_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="filter-actions">
                <button type="submit" class="btn-primary btn-sm">Search</button>
                <a href="index.php?page=student_info" class="btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</section>

<?php if (!empty($selectedStudent)): ?>
    <section class="dashboard-section">
        <h2 class="section-heading">Student Profile &mdash; <?php echo escape($selectedStudent['full_name']); ?></h2>

        <div class="student-overview-grid">
            <div class="info-card">
                <h3 class="card-subtitle">Personal &amp; Academic Details</h3>
                <div class="profile-rows">
                    <div class="profile-row">
                        <span class="profile-key">Roll Number</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['roll_number'] ?: 'Unassigned'); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Student ID</span>
                        <span class="profile-val">STU-<?php echo escape(str_pad((string) $selectedStudent['student_id'], 4, '0', STR_PAD_LEFT)); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Full Name</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['full_name']); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Program</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['program_name'] ?? 'Unassigned'); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Semester / Section</span>
                        <span class="profile-val">
                            <?php echo !empty($selectedStudent['semester_name'])
                                ? escape($selectedStudent['semester_name'] . ' — ' . $selectedStudent['section_name'])
                                : escape($selectedStudent['class']); ?>
                        </span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Email</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['email']); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Phone</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['phone']); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Address</span>
                        <span class="profile-val"><?php echo escape($selectedStudent['address']); ?></span>
                    </div>
                    <div class="profile-row">
                        <span class="profile-key">Enrollment Date</span>
                        <span class="profile-val"><?php echo escape(date('d M Y', strtotime($selectedStudent['enrollment_date']))); ?></span>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h3 class="card-subtitle">Attendance Summary</h3>
                <div class="attendance-boxes">
                    <div class="att-box att-box-present">
                        <span class="att-count"><?php echo escape($attendanceSummary['present']); ?></span>
                        <span class="att-label">Present</span>
                    </div>
                    <div class="att-box att-box-absent">
                        <span class="att-count"><?php echo escape($attendanceSummary['absent']); ?></span>
                        <span class="att-label">Absent</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="student-overview-grid">
            <div>
                <h2 class="section-heading">Academic Grades</h2>
                <div class="table-card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Marks</th>
                                <th>Teacher</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($studentGrades)): ?>
                                <tr>
                                    <td colspan="3" class="empty-cell">No grades recorded for this student.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($studentGrades as $grade): ?>
                                    <tr>
                                        <td><?php echo escape($grade['subject']); ?></td>
                                        <td><strong><?php echo escape($grade['marks']); ?>/100</strong></td>
                                        <td><?php echo escape($grade['teacher_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <h2 class="section-heading">Attendance History</h2>
                <div class="table-card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendanceHistory)): ?>
                                <tr>
                                    <td colspan="2" class="empty-cell">No attendance records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendanceHistory as $att): ?>
                                    <?php $badgeClass = ($att['status'] === 'Present') ? 'badge-green' : 'badge-red'; ?>
                                    <tr>
                                        <td><?php echo escape(date('d M Y', strtotime($att['date']))); ?></td>
                                        <td>
                                            <span class="badge <?php echo $badgeClass; ?>">
                                                <?php echo escape($att['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="dashboard-section">
    <h2 class="section-heading">
        <?php echo ($searchQuery !== '' || $programId > 0) ? 'Search Results (Assigned Classes)' : 'All Assigned Students'; ?>
    </h2>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Academic Class</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">No assigned students found matching your search.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $student): ?>
                        <?php
                        $classLabel = !empty($student['program_name'])
                            ? ($student['program_name'] . ' — ' . $student['semester_name'] . ' (' . $student['section_name'] . ')')
                            : $student['class'];
                        ?>
                        <tr>
                            <td><strong><?php echo escape($student['roll_number'] ?: '—'); ?></strong></td>
                            <td>STU-<?php echo escape(str_pad((string) $student['student_id'], 4, '0', STR_PAD_LEFT)); ?></td>
                            <td><strong><?php echo escape($student['full_name']); ?></strong></td>
                            <td><?php echo escape($classLabel); ?></td>
                            <td><?php echo escape($student['email']); ?></td>
                            <td>
                                <a
                                    href="index.php?page=student_info&student_id=<?php echo (int) $student['student_id']; ?>&q=<?php echo escape(urlencode($searchQuery)); ?>&program_id=<?php echo (int) $programId; ?>&semester_id=<?php echo (int) $semesterId; ?>&section_id=<?php echo (int) $sectionId; ?>"
                                    class="btn-secondary btn-sm"
                                >
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
