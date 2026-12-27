<?php
/**
 * Admin Student List View (SDD 3.5.2)
 */
$pageTitle = 'Student List';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Student Directory</h1>
        <p class="page-subtitle">Search, filter by academic class, and manage enrolled students.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=register_user" class="btn-primary btn-sm">+ Register New Student</a>
    </div>
</div>

<section class="dashboard-section">

    <div class="form-card filter-bar-card">
        <form method="GET" action="index.php" class="filter-bar-form" data-academic-form="admin">
            <input type="hidden" name="page" value="student_list">

            <div class="filter-field filter-field-grow">
                <label for="student_search_q" class="filter-label">Search Name, Roll No or ID</label>
                <input
                    type="text"
                    id="student_search_q"
                    name="q"
                    class="form-control form-control-sm"
                    placeholder="Name, Roll No, or STU-0001"
                    value="<?php echo escape($searchQuery); ?>"
                >
            </div>

            <?php if (!empty($programs)): ?>
                <div class="filter-field">
                    <label for="sl_program_id" class="filter-label">Program</label>
                    <select id="sl_program_id" name="program_id" class="form-control form-control-sm academic-program-select">
                        <option value="">All Programs</option>
                        <?php foreach ($programs as $prog): ?>
                            <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($programId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($prog['program_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="sl_semester_id" class="filter-label">Semester</label>
                    <select id="sl_semester_id" name="semester_id" class="form-control form-control-sm academic-semester-select">
                        <option value="">All Semesters</option>
                        <?php foreach ($semesters as $sem): ?>
                            <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($semesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sem['semester_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field">
                    <label for="sl_section_id" class="filter-label">Section</label>
                    <select id="sl_section_id" name="section_id" class="form-control form-control-sm academic-section-select">
                        <option value="">All Sections</option>
                        <?php foreach ($sections as $sec): ?>
                            <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($sectionId === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sec['section_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php elseif (!empty($classes)): ?>
                <div class="filter-field">
                    <label for="student_class_filter" class="filter-label">Class</label>
                    <select id="student_class_filter" name="class" class="form-control form-control-sm">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?php echo escape($cls); ?>" <?php echo ($classFilter === $cls) ? 'selected' : ''; ?>>
                                <?php echo escape($cls); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="filter-actions">
                <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                <a href="index.php?page=student_list" class="btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Academic Class</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="7" class="empty-cell">
                            <?php echo $hasFilters ? 'No students found matching your search or class filter.' : 'No students registered in the system.'; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $student): ?>
                        <?php
                        $attCount   = (int) ($student['attendance_count'] ?? 0);
                        $gradeCount = (int) ($student['grades_count'] ?? 0);
                        $confirmMsg = 'Are you sure you want to delete student "' . $student['full_name'] . '"?';
                        if ($attCount > 0 || $gradeCount > 0) {
                            $confirmMsg .= ' WARNING: Deleting this user will also permanently delete '
                                         . $attCount . ' attendance record(s) and '
                                         . $gradeCount . ' grade record(s) via ON DELETE CASCADE.';
                        }
                        $academicLabel = !empty($student['program_name'])
                            ? ($student['program_name'] . ' | ' . $student['semester_name'] . ' (' . $student['section_name'] . ')')
                            : ($student['class'] . ' (Unassigned)');
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($student['roll_number'])): ?>
                                    <strong><?php echo escape($student['roll_number']); ?></strong>
                                <?php else: ?>
                                    <span class="empty-note">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>STU-<?php echo escape(str_pad((string) $student['student_id'], 4, '0', STR_PAD_LEFT)); ?></td>
                            <td><strong><?php echo escape($student['full_name']); ?></strong></td>
                            <td><span class="badge badge-blue"><?php echo escape($academicLabel); ?></span></td>
                            <td><?php echo escape($student['email']); ?></td>
                            <td><?php echo escape($student['phone']); ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="index.php?page=edit_student&student_id=<?php echo (int) $student['student_id']; ?>" class="btn-secondary btn-sm">
                                        Edit
                                    </a>
                                    <form method="POST" action="index.php?page=delete_user" class="delete-confirm-form" data-confirm="<?php echo escape($confirmMsg); ?>">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int) $student['user_id']; ?>">
                                        <input type="hidden" name="return_to" value="student_list">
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
