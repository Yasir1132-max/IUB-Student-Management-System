<?php
/**
 * Edit Teacher View (Admin)
 */
$pageTitle = 'Edit Teacher';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Teacher &mdash; TCH-<?php echo escape(str_pad((string) $formData['teacher_id'], 4, '0', STR_PAD_LEFT)); ?></h1>
        <p class="page-subtitle">Update teacher profile, subject specialization, and joining record.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=teacher_list" class="btn-secondary btn-sm">Back to Teacher List</a>
    </div>
</div>

<section class="dashboard-section">
    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Teacher Information</h2>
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

        <form id="editTeacherForm" method="POST" action="index.php?page=edit_teacher&teacher_id=<?php echo (int) $formData['teacher_id']; ?>" novalidate>
            <?php echo csrfField(); ?>
            <input type="hidden" name="teacher_id" value="<?php echo (int) $formData['teacher_id']; ?>">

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
                    <label for="department_type">Department Type</label>
                    <select id="department_type" name="department_type" class="form-control" required>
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
                        <?php echo ($formData['department_type'] === 'Other') ? 'required' : ''; ?>
                    >
                </div>
            </div>

            <p id="editTeacherClientError" class="client-error" hidden></p>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Save Changes</button>
                <a href="index.php?page=teacher_list" class="btn-secondary">Cancel</a>
            </div>
        </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
