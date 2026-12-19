<?php
/**
 * Admin Teacher Assignment Management View
 * Assigns Teachers to Program -> Semester -> Section -> Subject with dependent dropdowns.
 */
$pageTitle = 'Teacher Assignments';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Teacher Assignments</h1>
        <p class="page-subtitle">Assign faculty members to specific programs, semesters, sections, and subjects.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=academic_management" class="btn-secondary btn-sm">Manage Programs &amp; Subjects</a>
    </div>
</div>

<section class="dashboard-section">
    <div class="section-header-row">
        <h2 class="section-heading">
            <?php echo $editingAssignment ? 'Edit Teacher Assignment' : 'Assign Teacher to Class &amp; Subject'; ?>
        </h2>
    </div>

    <div class="form-card">
        <form method="POST" action="index.php?page=teacher_assignments" data-academic-form="admin">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="save_assignment">
            <input type="hidden" name="assignment_id" value="<?php echo $editingAssignment ? (int) $editingAssignment['assignment_id'] : 0; ?>">

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="ta_program_id">1. Program</label>
                    <select id="ta_program_id" name="program_id" class="form-control academic-program-select" required>
                        <option value="">-- Select Program --</option>
                        <?php foreach ($programs as $prog): ?>
                            <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($formProgramId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($prog['program_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ta_semester_id">2. Semester</label>
                    <select id="ta_semester_id" name="semester_id" class="form-control academic-semester-select" required>
                        <option value="">-- Select Semester --</option>
                        <?php foreach ($formSemesters as $sem): ?>
                            <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($formSemesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sem['semester_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ta_section_id">3. Section</label>
                    <select id="ta_section_id" name="section_id" class="form-control academic-section-select" required>
                        <option value="">-- Select Section --</option>
                        <?php foreach ($formSections as $sec): ?>
                            <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($editingAssignment && (int) $editingAssignment['section_id'] === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sec['section_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ta_subject_id">4. Subject</label>
                    <select id="ta_subject_id" name="subject_id" class="form-control academic-subject-select" required>
                        <option value="">-- Select Subject --</option>
                        <?php foreach ($formSubjects as $sub): ?>
                            <option value="<?php echo (int) $sub['subject_id']; ?>" <?php echo ($editingAssignment && (int) $editingAssignment['subject_id'] === (int) $sub['subject_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($sub['subject_name'] . (!empty($sub['subject_code']) ? ' (' . $sub['subject_code'] . ')' : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ta_teacher_id">5. Teacher</label>
                    <select id="ta_teacher_id" name="teacher_id" class="form-control" required>
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo (int) $teacher['teacher_id']; ?>" <?php echo ($editingAssignment && (int) $editingAssignment['teacher_id'] === (int) $teacher['teacher_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($teacher['full_name'] . ' (' . $teacher['email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <?php echo $editingAssignment ? 'Update Assignment' : 'Assign Teacher'; ?>
                </button>
                <?php if ($editingAssignment): ?>
                    <a href="index.php?page=teacher_assignments" class="btn-secondary">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<section class="dashboard-section">
    <h2 class="section-heading">Current Teacher Assignments</h2>

    <div class="form-card filter-bar-card">
        <form method="GET" action="index.php" class="filter-bar-form">
            <input type="hidden" name="page" value="teacher_assignments">
            <div class="filter-field">
                <label for="f_teacher_id" class="filter-label">Teacher</label>
                <select id="f_teacher_id" name="teacher_id" class="form-control form-control-sm">
                    <option value="">All Teachers</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo (int) $teacher['teacher_id']; ?>" <?php echo ($filters['teacher_id'] === (int) $teacher['teacher_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($teacher['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="f_program_id" class="filter-label">Program</label>
                <select id="f_program_id" name="program_id" class="form-control form-control-sm">
                    <option value="">All Programs</option>
                    <?php foreach ($programs as $prog): ?>
                        <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($filters['program_id'] === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($prog['program_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="f_semester_id" class="filter-label">Semester</label>
                <select id="f_semester_id" name="semester_id" class="form-control form-control-sm">
                    <option value="">All Semesters</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($filters['semester_id'] === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($sem['program_name'] . ' — ' . $sem['semester_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="f_section_id" class="filter-label">Section</label>
                <select id="f_section_id" name="section_id" class="form-control form-control-sm">
                    <option value="">All Sections</option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($filters['section_id'] === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                            <?php echo escape($sec['program_name'] . ' — ' . $sec['semester_name'] . ' (' . $sec['section_name'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                <a href="index.php?page=teacher_assignments" class="btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Program</th>
                    <th>Semester</th>
                    <th>Section</th>
                    <th>Subject</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($assignments)): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">No teacher assignments found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($assignments as $row): ?>
                        <tr>
                            <td><strong><?php echo escape($row['teacher_name']); ?></strong></td>
                            <td><?php echo escape($row['program_name']); ?></td>
                            <td><?php echo escape($row['semester_name']); ?></td>
                            <td><span class="badge badge-blue"><?php echo escape($row['section_name']); ?></span></td>
                            <td><span class="badge badge-green"><?php echo escape($row['subject_name']); ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="index.php?page=teacher_assignments&edit_id=<?php echo (int) $row['assignment_id']; ?>" class="btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="index.php?page=teacher_assignments" class="delete-confirm-form" data-confirm="Remove assignment of &quot;<?php echo escape($row['teacher_name']); ?>&quot; from <?php echo escape($row['subject_name']); ?>?">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="delete_assignment">
                                        <input type="hidden" name="assignment_id" value="<?php echo (int) $row['assignment_id']; ?>">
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
