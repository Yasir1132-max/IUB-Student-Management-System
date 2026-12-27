<?php
/**
 * Admin Teacher List View (SDD 3.5.2)
 */
$pageTitle = 'Teacher List';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Teacher Directory</h1>
        <p class="page-subtitle">Manage faculty profiles, specializations, and account records.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=register_user" class="btn-primary btn-sm">+ Register New Teacher</a>
    </div>
</div>

<section class="dashboard-section">

    <div class="form-card filter-bar-card">
        <form method="GET" action="index.php" class="filter-bar-form">
            <input type="hidden" name="page" value="teacher_list">
            <div class="filter-field filter-field-grow">
                <label for="teacher_search_q" class="filter-label">Search Teacher</label>
                <input
                    type="text"
                    id="teacher_search_q"
                    name="q"
                    class="form-control form-control-sm"
                    placeholder="Search by Name or Email"
                    value="<?php echo escape($searchQuery); ?>"
                >
            </div>
            <?php if (!empty($subjects)): ?>
                <div class="filter-field">
                    <label for="teacher_subject_filter" class="filter-label">Subject</label>
                    <select id="teacher_subject_filter" name="subject" class="form-control form-control-sm">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subj): ?>
                            <option value="<?php echo escape($subj); ?>" <?php echo ($subjectFilter === $subj) ? 'selected' : ''; ?>>
                                <?php echo escape($subj); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="filter-actions">
                <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                <a href="index.php?page=teacher_list" class="btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Teacher ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Subject</th>
                    <th>Department</th>
                    <th>Joining Date</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($teachers)): ?>
                    <tr>
                        <td colspan="9" class="empty-cell">
                            <?php echo $hasFilters ? 'No teachers found matching your search or subject filter.' : 'No teachers registered in the system.'; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($teachers as $teacher): ?>
                        <?php
                        $attCount   = (int) ($teacher['attendance_count'] ?? 0);
                        $gradeCount = (int) ($teacher['grades_count'] ?? 0);
                        $confirmMsg = 'Are you sure you want to delete teacher "' . $teacher['full_name'] . '"?';
                        if ($attCount > 0 || $gradeCount > 0) {
                            $confirmMsg .= ' WARNING: Deleting this user will also permanently delete '
                                         . $attCount . ' attendance record(s) and '
                                         . $gradeCount . ' grade record(s) marked by this teacher via ON DELETE CASCADE.';
                        }
                        ?>
                        <tr>
                            <td>TCH-<?php echo escape(str_pad((string) $teacher['teacher_id'], 4, '0', STR_PAD_LEFT)); ?></td>
                            <td><strong><?php echo escape($teacher['full_name']); ?></strong></td>
                            <td><?php echo escape($teacher['email']); ?></td>
                            <td><?php echo escape($teacher['phone']); ?></td>
                            <td><span class="badge badge-green"><?php echo escape($teacher['subject']); ?></span></td>
                            <td><?php echo escape($teacher['department'] ?: '—'); ?></td>
                            <td><?php echo escape(date('d M Y', strtotime($teacher['joining_date']))); ?></td>
                            <td><?php echo escape($teacher['address']); ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="index.php?page=edit_teacher&teacher_id=<?php echo (int) $teacher['teacher_id']; ?>" class="btn-secondary btn-sm">
                                        Edit
                                    </a>
                                    <form method="POST" action="index.php?page=delete_user" class="delete-confirm-form" data-confirm="<?php echo escape($confirmMsg); ?>">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int) $teacher['user_id']; ?>">
                                        <input type="hidden" name="return_to" value="teacher_list">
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
