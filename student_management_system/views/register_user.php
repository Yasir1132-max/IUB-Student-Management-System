<?php
/**
 * Register New User View (FR001 / UC001 - Admin)
 */
$pageTitle = 'Register New User';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Register New User</h1>
        <p class="page-subtitle">Create a new Student or Teacher account and assign academic details.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=student_list" class="btn-secondary btn-sm">Student List</a>
        <a href="index.php?page=teacher_list" class="btn-secondary btn-sm">Teacher List</a>
    </div>
</div>

<section class="dashboard-section">
    <div class="panel-card">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Account &amp; Academic Details</h2>
                <p class="panel-subtitle">All required fields must follow validation rules.</p>
            </div>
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

        <form id="registerUserForm" method="POST" action="index.php?page=register_user" data-academic-form="admin" novalidate>
            <?php echo csrfField(); ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        placeholder="Enter full name"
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
                        placeholder="user@example.com"
                        value="<?php echo escape($formData['email']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="reg_password">Password</label>
                    <input
                        type="password"
                        id="reg_password"
                        name="password"
                        class="form-control"
                        placeholder="Minimum 8 chars with at least 1 number"
                        required
                    >
                    <small class="field-hint">Must be at least 8 characters and include at least one number.</small>
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="Student" <?php echo ($formData['role'] === 'Student') ? 'selected' : ''; ?>>Student</option>
                        <option value="Teacher" <?php echo ($formData['role'] === 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number (11 digits)</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        class="form-control"
                        placeholder="03001234567"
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
                        placeholder="Enter current address"
                        value="<?php echo escape($formData['address']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="department_type">Department Type</label>
                    <select id="department_type" name="department_type" class="form-control" <?php echo ($formData['role'] === 'Teacher') ? 'required' : ''; ?>>
                        <option value="">-- Select Department --</option>
                        <?php foreach (['Computer Science', 'Information Technology', 'Software Engineering', 'Mathematics', 'Physics', 'English', 'Other'] as $departmentOption): ?>
                            <option value="<?php echo escape($departmentOption); ?>" <?php echo ($formData['department_type'] === $departmentOption) ? 'selected' : ''; ?>><?php echo escape($departmentOption); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="departmentOtherGroup" class="form-group" <?php echo ($formData['department_type'] !== 'Other') ? 'hidden' : ''; ?>>
                    <label for="department_other">Department Name</label>
                    <input
                        type="text"
                        id="department_other"
                        name="department_other"
                        class="form-control"
                        maxlength="120"
                        placeholder="Enter department name"
                        value="<?php echo escape($formData['department_other']); ?>"
                        <?php echo ($formData['role'] === 'Teacher' && $formData['department_type'] === 'Other') ? 'required' : ''; ?>
                    >
                </div>
            </div>

            <!-- Student-specific Academic Fields (SDD 2.1.2) -->
            <div id="studentFields" class="role-fields form-grid" style="display: <?php echo ($formData['role'] === 'Student') ? 'grid' : 'none'; ?>;">
                <?php if (!empty($programs)): ?>
                    <div class="form-group">
                        <label for="stu_program_id">Program</label>
                        <select id="stu_program_id" name="program_id" class="form-control academic-program-select">
                            <option value="">-- Select Program --</option>
                            <?php foreach ($programs as $prog): ?>
                                <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ((int) $formData['program_id'] === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($prog['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stu_semester_id">Semester</label>
                        <select id="stu_semester_id" name="semester_id" class="form-control academic-semester-select">
                            <option value="">-- Select Semester --</option>
                            <?php foreach ($semesters as $sem): ?>
                                <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ((int) $formData['semester_id'] === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                    <?php echo escape($sem['semester_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stu_section_id">Section</label>
                        <select id="stu_section_id" name="section_id" class="form-control academic-section-select">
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
                        <small class="field-hint">Must be unique within the selected Program, Semester, and Section.</small>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="class">Class / Section</label>
                        <input
                            type="text"
                            id="class"
                            name="class"
                            class="form-control"
                            placeholder="e.g. BSIT-3M"
                            value="<?php echo escape($formData['class']); ?>"
                        >
                        <small class="field-hint">Tip: Configure Programs, Semesters, and Sections in <a href="index.php?page=academic_management">Academic Setup</a>.</small>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="enrollment_date">Enrollment Date</label>
                    <input
                        type="date"
                        id="enrollment_date"
                        name="enrollment_date"
                        class="form-control"
                        value="<?php echo escape($formData['enrollment_date']); ?>"
                    >
                </div>
            </div>

            <p id="registerClientError" class="client-error" hidden></p>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Register User</button>
                <a href="index.php?page=admin_dashboard" class="btn-secondary">Cancel</a>
            </div>
        </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
