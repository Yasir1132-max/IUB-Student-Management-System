<?php
/**
 * Student Profile View (SDD 1.4.1 & 3.5.4)
 */
$pageTitle = 'My Profile';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">My Profile</h1>
        <p class="page-subtitle">Your personal account information and academic enrollment details.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=student_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
    </div>
</div>

<section class="dashboard-section">
    <div class="panel-card profile-card">
        <div class="panel-header">
            <h2 class="panel-title">Student Details</h2>
            <?php if (!empty($studentProfile)): ?>
                <span class="badge badge-blue">STU-<?php echo escape(str_pad((string) $studentProfile['student_id'], 4, '0', STR_PAD_LEFT)); ?></span>
            <?php endif; ?>
        </div>
        <div class="panel-body">
        <?php if (!empty($studentProfile)): ?>
            <div class="profile-rows">
                <div class="profile-row">
                    <span class="profile-key">Student ID</span>
                    <span class="profile-val">STU-<?php echo escape(str_pad((string) $studentProfile['student_id'], 4, '0', STR_PAD_LEFT)); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Roll Number</span>
                    <span class="profile-val"><?php echo escape($studentProfile['roll_number'] ?: 'Unassigned'); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Full Name</span>
                    <span class="profile-val"><?php echo escape($studentProfile['full_name']); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Email Address</span>
                    <span class="profile-val"><?php echo escape($studentProfile['email']); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Role</span>
                    <span class="profile-val"><span class="badge badge-blue">Student</span></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Program</span>
                    <span class="profile-val"><?php echo escape($studentProfile['program_name'] ?? 'Unassigned'); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Semester / Section</span>
                    <span class="profile-val">
                        <?php echo !empty($studentProfile['semester_name'])
                            ? escape($studentProfile['semester_name'] . ' — ' . $studentProfile['section_name'])
                            : escape($studentProfile['class']); ?>
                    </span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Phone Number</span>
                    <span class="profile-val"><?php echo escape($studentProfile['phone']); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Address</span>
                    <span class="profile-val"><?php echo escape($studentProfile['address']); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-key">Enrollment Date</span>
                    <span class="profile-val"><?php echo escape(date('d M Y', strtotime($studentProfile['enrollment_date']))); ?></span>
                </div>
            </div>
        <?php else: ?>
            <p class="empty-note">Your student profile could not be loaded.</p>
        <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>
