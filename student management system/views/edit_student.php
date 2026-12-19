<?php
/**
 * Edit Student View (Admin)
 */
$pageTitle = 'Edit Student';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Student &mdash; STU-<?php echo escape(str_pad((string) $formData['student_id'], 4, '0', STR_PAD_LEFT)); ?></h1>
        <p class="page-subtitle">Update personal details and academic program assignment.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=student_list" class="btn-secondary btn-sm">Back to Student List</a>
    </div>
</div>

<section class="dashboard-section">
    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Student Information</h2>
        </div>
        <div class="panel-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo escape($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="editStudentForm" method="POST" action="index.php?page=edit_student&student_id=<?php echo (int) $formData['student_id']; ?>" data-academic-form="admin" novalidate>
            <?php echo csrfField(); ?>
            <input type="hidden" name="student_id" value="<?php echo (int) $formData['student_id']; ?>">
            <input type="hidden" name="class" value="<?php echo escape($formData['class']); ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        value="<?php echo escape($formData['full_name']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="<?php echo escape($formData['email']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="edit_password">New Password (Optional)</label>
                    <input
                        type="password"
                        id="edit_password"
                        name="password"
                        class="form-control"
                        placeholder="Leave blank to keep current password"
                    >
                    <small class="field-hint">If changing password, use at least 8 characters with at least one number.</small>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number (11 digits)</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        class="form-control"
                        maxlength="11"
                        value="<?php echo escape($formData['phone']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="address">Address</label>
                    <input
                        type="text"
                        id="address"
                        name="address"
                        class="form-control"
                        value="<?php echo escape($formData['address']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="enrollment_date">Enrollment Date</label>
                    <input
                        type="date"
                        id="enrollment_date"
                        name="enrollment_date"
                        class="form-control"
                        value="<?php echo escape($formData['enrollment_date']); ?>"
                        required
                    >
                </div>
            </div>

            <div class="role-fields form-grid">
                <?php if (!empty($programs)): ?>
                    <div class="form-group">
                        <label for="edit_stu_program_id">Program</label>
                        <select id="edit_stu_program_id" name="program_id" class="form-control academic-program-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($programs as $prog): ?>
                                <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ((int) $formData['program_id'] === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($prog['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_stu_semester_id">Semester</label>
                        <select id="edit_stu_semester_id" name="semester_id" class="form-control academic-semester-select">
                            <option value="">-- Select Semester --</option>
                            <?php foreach ($semesters as $sem): ?>
                                <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ((int) $formData['semester_id'] === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sem['semester_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_stu_section_id">Section</label>
                        <select id="edit_stu_section_id" name="section_id" class="form-control academic-section-select">
                            <option value="">-- Select Section --</option>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ((int) $formData['section_id'] === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sec['section_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="roll_number">Roll Number</label>
                        <input
                            type="text"
                            id="roll_number"
                            name="roll_number"
                            class="form-control"
                            placeholder="e.g. 101"
                            value="<?php echo escape($formData['roll_number']); ?>"
                        >
                        <?php if (!empty($formData['class']) && (int) $formData['program_id'] === 0): ?>
                            <small class="field-hint">Current legacy label: <?php echo escape($formData['class']); ?> (unassigned academic structure).</small>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="class">Class / Section</label>
                        <input
                            type="text"
                            id="class"
                            name="class"
                            class="form-control"
                            value="<?php echo escape($formData['class']); ?>"
                            required
                        >
                    </div>
                <?php endif; ?>
            </div>

            <p id="editStudentClientError" class="client-error" hidden></p>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Save Changes</button>
                <a href="index.php?page=student_list" class="btn-secondary">Cancel</a>
            </div>
        </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
