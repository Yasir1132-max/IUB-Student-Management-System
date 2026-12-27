<?php
/**
 * Admin Academic Structure Management View
 * - Programs: Add, View, Edit, Delete (unused)
 * - Semesters: Fixed Semester 1–8 automatically managed per program
 * - Sections: Bulk Section creation with dynamic rows + Edit/Delete
 * - Subjects: Bulk Subject creation with dynamic rows + Edit/Delete
 */
$pageTitle = 'Academic Structure Management';
require __DIR__ . '/layouts/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Academic Structure Setup</h1>
        <p class="page-subtitle">Manage degree programs, fixed 8 semesters, bulk sections, and subjects.</p>
    </div>
    <div class="page-header-actions">
        <a href="index.php?page=teacher_assignments" class="btn-secondary btn-sm">Go to Teacher Assignments</a>
    </div>
</div>

<section class="dashboard-section">

    <div class="tab-bar" role="tablist" aria-label="Academic setup tabs">
        <a href="index.php?page=academic_management&tab=programs" class="tab-link <?php echo ($activeTab === 'programs') ? 'active' : ''; ?>">
            Programs (<?php echo count($programs); ?>)
        </a>
        <a href="index.php?page=academic_management&tab=semesters" class="tab-link <?php echo ($activeTab === 'semesters') ? 'active' : ''; ?>">
            Semesters (<?php echo count($semesters); ?>)
        </a>
        <a href="index.php?page=academic_management&tab=sections" class="tab-link <?php echo ($activeTab === 'sections') ? 'active' : ''; ?>">
            Sections (<?php echo count($sections); ?>)
        </a>
        <a href="index.php?page=academic_management&tab=subjects" class="tab-link <?php echo ($activeTab === 'subjects') ? 'active' : ''; ?>">
            Subjects (<?php echo count($subjects); ?>)
        </a>
    </div>

    <?php if ($activeTab === 'programs'): ?>
        <div class="form-card" style="margin-bottom: 20px;">
            <h3 class="card-subtitle"><?php echo $editProgram ? 'Edit Program' : 'Add New Program'; ?></h3>
            <form method="POST" action="index.php?page=academic_management&tab=programs">
                <?php echo csrfField(); ?>
                <input type="hidden" name="active_tab" value="programs">
                <input type="hidden" name="action" value="save_program">
                <input type="hidden" name="program_id" value="<?php echo $editProgram ? (int) $editProgram['program_id'] : 0; ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="program_name">Program Name</label>
                        <input
                            type="text"
                            id="program_name"
                            name="program_name"
                            class="form-control"
                            placeholder="e.g. BS Information Technology"
                            value="<?php echo escape($editProgram['program_name'] ?? ''); ?>"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label for="program_code">Program Code (Optional)</label>
                        <input
                            type="text"
                            id="program_code"
                            name="program_code"
                            class="form-control"
                            placeholder="e.g. BSIT"
                            value="<?php echo escape($editProgram['program_code'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <?php if (!$editProgram): ?>
                    <p class="field-hint">Note: Semesters 1 through 8 are created automatically for every new program.</p>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="btn-primary"><?php echo $editProgram ? 'Update Program' : 'Add Program'; ?></button>
                    <?php if ($editProgram): ?>
                        <a href="index.php?page=academic_management&tab=programs" class="btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Program Name</th>
                        <th>Code</th>
                        <th>Semesters</th>
                        <th>Students</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($programs)): ?>
                        <tr>
                            <td colspan="5" class="empty-cell">No academic programs added yet. Add a program above to get started.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($programs as $prog): ?>
                            <tr>
                                <td><strong><?php echo escape($prog['program_name']); ?></strong></td>
                                <td><?php echo escape($prog['program_code'] ?: '—'); ?></td>
                                <td><span class="badge badge-blue"><?php echo (int) $prog['semester_count']; ?> Semesters</span></td>
                                <td><?php echo (int) $prog['student_count']; ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="index.php?page=academic_management&tab=programs&edit_program=<?php echo (int) $prog['program_id']; ?>" class="btn-secondary btn-sm">Edit</a>
                                        <form method="POST" action="index.php?page=academic_management&tab=programs" class="delete-confirm-form" data-confirm="Are you sure you want to delete program &quot;<?php echo escape($prog['program_name']); ?>&quot;?">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="active_tab" value="programs">
                                            <input type="hidden" name="action" value="delete_program">
                                            <input type="hidden" name="program_id" value="<?php echo (int) $prog['program_id']; ?>">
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

    <?php elseif ($activeTab === 'semesters'): ?>
        <div class="class-banner">
            Standard semester structure (<strong>Semester 1</strong> through <strong>Semester 8</strong>) is generated automatically for each program. No manual semester creation is required.
        </div>

        <div class="form-card filter-bar-card">
            <form method="GET" action="index.php" class="filter-bar-form">
                <input type="hidden" name="page" value="academic_management">
                <input type="hidden" name="tab" value="semesters">

                <div class="filter-field filter-field-grow">
                    <label for="sem_filter_program" class="filter-label">Filter by Program</label>
                    <select id="sem_filter_program" name="program_id" class="form-control form-control-sm">
                        <option value="0">All Programs</option>
                        <?php foreach ($programs as $prog): ?>
                            <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($filterProgramId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                <?php echo escape($prog['program_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-field filter-field-grow">
                    <label for="semestersSearch" class="filter-label">Search semesters</label>
                    <input type="search" id="semestersSearch" class="form-control form-control-sm" data-listing-search="semesters" placeholder="Semester name or number">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-primary btn-sm">Filter</button>
                    <?php if ($filterProgramId > 0): ?>
                        <a href="index.php?page=academic_management&tab=semesters" class="btn-secondary btn-sm">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <p class="listing-no-results" data-no-results="semesters" hidden>No semesters match your search.</p>
        <div class="listing-tree" data-listing="semesters">
            <?php if (empty($semesters)): ?>
                <div class="empty-cell">No semesters available yet. Add a Program in the Programs tab to initialize Semesters 1–8 automatically.</div>
            <?php else: ?>
                <?php $semesterGroups = []; foreach ($semesters as $sem) { $pid = (int) $sem['program_id']; if (!isset($semesterGroups[$pid])) { $semesterGroups[$pid] = ['program_name' => $sem['program_name'], 'items' => []]; } $semesterGroups[$pid]['items'][] = $sem; } ?>
                <?php foreach ($semesterGroups as $group): ?>
                    <details class="listing-group" data-search-group="<?php echo escape($group['program_name']); ?>">
                        <summary class="listing-summary"><span><?php echo escape($group['program_name']); ?></span><span class="listing-count"><?php echo count($group['items']); ?> semesters</span></summary>
                        <div class="listing-children"><table class="data-table"><thead><tr><th>Semester No.</th><th>Semester Name</th><th>Sections</th><th>Students</th></tr></thead><tbody>
                            <?php foreach ($group['items'] as $sem): ?>
                                <tr data-search-item="<?php echo escape($sem['semester_name'] . ' ' . $sem['semester_number']); ?>">
                                    <td><?php echo (int) $sem['semester_number']; ?></td>
                                    <td><strong><?php echo escape($sem['semester_name']); ?></strong></td>
                                    <td><?php echo (int) $sem['section_count']; ?></td>
                                    <td><?php echo (int) $sem['student_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody></table></div>
                    </details>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <?php elseif ($activeTab === 'sections'): ?>
        <?php if ($editSection): ?>
            <?php
            $secFormProg = (int) $editSection['program_id'];
            $secFormSems = ($secFormProg > 0) ? $this->academicModel->getSemestersByProgram($secFormProg) : [];
            ?>
            <div class="form-card" style="margin-bottom: 20px;">
                <h3 class="card-subtitle">Edit Section</h3>
                <form method="POST" action="index.php?page=academic_management&tab=sections" data-academic-form="admin">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="active_tab" value="sections">
                    <input type="hidden" name="action" value="save_section">
                    <input type="hidden" name="section_id" value="<?php echo (int) $editSection['section_id']; ?>">

                    <div class="form-grid form-grid-3">
                        <div class="form-group">
                            <label for="sec_program_id">Program</label>
                            <select id="sec_program_id" name="program_id" class="form-control academic-program-select" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($secFormProg === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($prog['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="sec_semester_id">Semester</label>
                            <select id="sec_semester_id" name="semester_id" class="form-control academic-semester-select" required>
                                <option value="">-- Select Semester --</option>
                                <?php foreach ($secFormSems as $sem): ?>
                                    <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ((int) $editSection['semester_id'] === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($sem['semester_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="section_name">Section Name</label>
                            <input
                                type="text"
                                id="section_name"
                                name="section_name"
                                class="form-control"
                                placeholder="e.g. A"
                                value="<?php echo escape($editSection['section_name']); ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Update Section</button>
                        <a href="index.php?page=academic_management&tab=sections" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="form-card" style="margin-bottom: 20px;">
                <h3 class="card-subtitle">Bulk Add Sections</h3>
                <form id="bulkSectionsForm" method="POST" action="index.php?page=academic_management&tab=sections" data-academic-form="admin">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="active_tab" value="sections">
                    <input type="hidden" name="action" value="save_sections_bulk">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bulk_sec_program_id">1. Program</label>
                            <select id="bulk_sec_program_id" name="program_id" class="form-control academic-program-select" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?php echo (int) $prog['program_id']; ?>">
                                        <?php echo escape($prog['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="bulk_sec_semester_id">2. Semester</label>
                            <select id="bulk_sec_semester_id" name="semester_id" class="form-control academic-semester-select" required>
                                <option value="">-- Select Semester --</option>
                            </select>
                        </div>
                    </div>

                    <div class="bulk-header-row">
                        <label class="filter-label">3. Section Names (Add one or more sections)</label>
                        <button type="button" id="addSectionRowBtn" class="btn-secondary btn-sm">+ Add Section Row</button>
                    </div>

                    <div id="bulkSectionRows" class="bulk-rows-container">
                        <div class="bulk-row">
                            <input type="text" name="section_names[]" class="form-control" placeholder="Section Name (e.g. A)" required>
                            <button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>
                        </div>
                        <div class="bulk-row">
                            <input type="text" name="section_names[]" class="form-control" placeholder="Section Name (e.g. B)" required>
                            <button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>
                        </div>
                    </div>

                    <p id="bulkSectionClientError" class="client-error" hidden></p>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Save All Sections</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="form-card listing-search-card">
            <label for="sectionsSearch" class="filter-label">Search programs, semesters, or sections</label>
            <input type="search" id="sectionsSearch" class="form-control" data-listing-search="sections" placeholder="Type a program, semester, or section name">
            <p class="listing-no-results" data-no-results="sections" hidden>No sections match your search.</p>
        </div>
        <div class="listing-tree" data-listing="sections">
            <?php $sectionGroups = []; foreach ($sections as $sec) { $key = (int) $sec['program_id'] . ':' . (int) $sec['semester_id']; if (!isset($sectionGroups[$key])) { $sectionGroups[$key] = ['program_id' => (int) $sec['program_id'], 'program_name' => $sec['program_name'], 'semester_name' => $sec['semester_name'], 'semester_number' => $sec['semester_number'], 'items' => []]; } $sectionGroups[$key]['items'][] = $sec; } foreach ($programs as $prog) { $hasGroup = false; foreach ($sectionGroups as $group) { if ($group['program_id'] === (int) $prog['program_id']) { $hasGroup = true; break; } } if (!$hasGroup) { $sectionGroups[(int) $prog['program_id'] . ':0'] = ['program_id' => (int) $prog['program_id'], 'program_name' => $prog['program_name'], 'semester_name' => 'Sections', 'semester_number' => '', 'items' => []]; } } ?>
            <?php if (empty($sectionGroups)): ?><div class="empty-cell">No sections added yet.</div><?php endif; ?>
                <?php foreach ($sectionGroups as $group): ?>
                    <details class="listing-group" data-search-group="<?php echo escape($group['program_name'] . ' ' . $group['semester_name'] . ' ' . $group['semester_number']); ?>">
                        <summary class="listing-summary"><span><?php echo escape($group['program_name']); ?> <span class="listing-context">/ <?php echo escape($group['semester_name']); ?></span></span><span class="listing-count"><?php echo count($group['items']); ?> sections</span></summary>
                        <div class="listing-children">
                            <?php if (empty($group['items'])): ?><p class="empty-cell">No sections in this class.</p><?php else: ?>
                            <table class="data-table"><thead><tr><th>Section</th><th>Students</th><th>Actions</th></tr></thead><tbody>
                            <?php foreach ($group['items'] as $sec): ?>
                                <tr data-search-item="<?php echo escape($sec['section_name']); ?>">
                                    <td><span class="badge badge-blue"><?php echo escape($sec['section_name']); ?></span></td><td><?php echo (int) $sec['student_count']; ?></td>
                                    <td><div class="table-actions"><a href="index.php?page=academic_management&tab=sections&edit_section=<?php echo (int) $sec['section_id']; ?>" class="btn-secondary btn-sm">Edit</a>
                                        <form method="POST" action="index.php?page=academic_management&tab=sections" class="delete-confirm-form" data-confirm="Delete section &quot;<?php echo escape($sec['section_name']); ?>&quot;?">
                                            <?php echo csrfField(); ?><input type="hidden" name="active_tab" value="sections"><input type="hidden" name="action" value="delete_section"><input type="hidden" name="section_id" value="<?php echo (int) $sec['section_id']; ?>"><button type="submit" class="btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody></table><?php endif; ?></div>
                    </details>
                <?php endforeach; ?>
        </div>
    <?php else: ?>
        <?php if ($editSubject): ?>
            <?php
            $subFormProg = (int) $editSubject['program_id'];
            $subFormSems = ($subFormProg > 0) ? $this->academicModel->getSemestersByProgram($subFormProg) : [];
            ?>
            <div class="form-card" style="margin-bottom: 20px;">
                <h3 class="card-subtitle">Edit Subject</h3>
                <form method="POST" action="index.php?page=academic_management&tab=subjects" data-academic-form="admin">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="active_tab" value="subjects">
                    <input type="hidden" name="action" value="save_subject">
                    <input type="hidden" name="subject_id" value="<?php echo (int) $editSubject['subject_id']; ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="sub_program_id">Program</label>
                            <select id="sub_program_id" name="program_id" class="form-control academic-program-select" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($subFormProg === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($prog['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="sub_semester_id">Semester</label>
                            <select id="sub_semester_id" name="semester_id" class="form-control academic-semester-select" required>
                                <option value="">-- Select Semester --</option>
                                <?php foreach ($subFormSems as $sem): ?>
                                    <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ((int) $editSubject['semester_id'] === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($sem['semester_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="subject_code">Subject Code (Optional)</label>
                            <input
                                type="text"
                                id="subject_code"
                                name="subject_code"
                                class="form-control"
                                placeholder="e.g. IT-101"
                                value="<?php echo escape($editSubject['subject_code'] ?? ''); ?>"
                            >
                        </div>
                        <div class="form-group">
                            <label for="subject_name">Subject Name</label>
                            <input
                                type="text"
                                id="subject_name"
                                name="subject_name"
                                class="form-control"
                                placeholder="e.g. Programming Fundamentals"
                                value="<?php echo escape($editSubject['subject_name']); ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Update Subject</button>
                        <a href="index.php?page=academic_management&tab=subjects" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="form-card" style="margin-bottom: 20px;">
                <h3 class="card-subtitle">Bulk Add Subjects</h3>
                <form id="bulkSubjectsForm" method="POST" action="index.php?page=academic_management&tab=subjects" data-academic-form="admin">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="active_tab" value="subjects">
                    <input type="hidden" name="action" value="save_subjects_bulk">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bulk_sub_program_id">1. Program</label>
                            <select id="bulk_sub_program_id" name="program_id" class="form-control academic-program-select" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($programs as $prog): ?>
                                    <option value="<?php echo (int) $prog['program_id']; ?>">
                                        <?php echo escape($prog['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="bulk_sub_semester_id">2. Semester</label>
                            <select id="bulk_sub_semester_id" name="semester_id" class="form-control academic-semester-select" required>
                                <option value="">-- Select Semester --</option>
                            </select>
                        </div>
                    </div>

                    <div class="bulk-header-row">
                        <label class="filter-label">3. Subjects (Subject Name is required; Code is optional)</label>
                        <button type="button" id="addSubjectRowBtn" class="btn-secondary btn-sm">+ Add Subject Row</button>
                    </div>

                    <div id="bulkSubjectRows" class="bulk-rows-container">
                        <div class="bulk-row bulk-row-subject">
                            <input type="text" name="subject_names[]" class="form-control" placeholder="Subject Name (e.g. Programming Fundamentals)" required>
                            <input type="text" name="subject_codes[]" class="form-control bulk-code-input" placeholder="Code (Optional)">
                            <button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>
                        </div>
                        <div class="bulk-row bulk-row-subject">
                            <input type="text" name="subject_names[]" class="form-control" placeholder="Subject Name (e.g. English)" required>
                            <input type="text" name="subject_codes[]" class="form-control bulk-code-input" placeholder="Code (Optional)">
                            <button type="button" class="btn-danger btn-sm remove-bulk-row">Remove</button>
                        </div>
                    </div>

                    <p id="bulkSubjectClientError" class="client-error" hidden></p>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Save All Subjects</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="form-card listing-search-card">
            <label for="subjectsSearch" class="filter-label">Search programs, semesters, subjects, or codes</label>
            <input type="search" id="subjectsSearch" class="form-control" data-listing-search="subjects" placeholder="Type a program, semester, subject, or code">
            <p class="listing-no-results" data-no-results="subjects" hidden>No subjects match your search.</p>
        </div>
        <div class="listing-tree" data-listing="subjects">
            <?php $subjectGroups = []; foreach ($programs as $prog) { $subjectGroups[(int) $prog['program_id']] = ['program_name' => $prog['program_name'], 'semesters' => []]; } foreach ($semesters as $sem) { $pid = (int) $sem['program_id']; if (!isset($subjectGroups[$pid])) { continue; } $sid = (string) (int) $sem['semester_id']; $subjectGroups[$pid]['semesters'][$sid] = ['semester_name' => $sem['semester_name'], 'semester_number' => $sem['semester_number'], 'items' => []]; } foreach ($subjects as $sub) { $pid = (int) $sub['program_id']; if (!isset($subjectGroups[$pid])) { continue; } $sid = $sub['semester_id'] === null ? 'none' : (string) (int) $sub['semester_id']; if (!isset($subjectGroups[$pid]['semesters'][$sid])) { $subjectGroups[$pid]['semesters'][$sid] = ['semester_name' => $sub['semester_name'] ?: 'All Semesters', 'semester_number' => $sub['semester_number'], 'items' => []]; } $subjectGroups[$pid]['semesters'][$sid]['items'][] = $sub; } ?>
                <?php foreach ($subjectGroups as $program): ?>
                    <details class="listing-group listing-program" data-search-group="<?php echo escape($program['program_name']); ?>">
                        <summary class="listing-summary"><span><?php echo escape($program['program_name']); ?></span><span class="listing-count"><?php echo count($program['semesters']); ?> semesters</span></summary>
                        <div class="listing-children">
                            <?php foreach ($program['semesters'] as $semester): ?>
                                <details class="listing-group listing-semester" data-search-group="<?php echo escape($semester['semester_name'] . ' ' . ($semester['semester_number'] ?? '')); ?>">
                                    <summary class="listing-summary"><span><?php echo escape($semester['semester_name']); ?></span><span class="listing-count"><?php echo count($semester['items']); ?> subjects</span></summary>
                                    <div class="listing-children">
                                        <?php if (empty($semester['items'])): ?><p class="empty-cell">No subjects in this semester.</p><?php else: ?>
                                        <table class="data-table"><thead><tr><th>Code</th><th>Subject Name</th><th>Actions</th></tr></thead><tbody>
                                        <?php foreach ($semester['items'] as $sub): ?>
                                            <tr data-search-item="<?php echo escape(($sub['subject_name'] ?? '') . ' ' . ($sub['subject_code'] ?? '')); ?>">
                                                <td><?php echo escape($sub['subject_code'] ?: '—'); ?></td><td><strong><?php echo escape($sub['subject_name']); ?></strong></td>
                                                <td><div class="table-actions"><a href="index.php?page=academic_management&tab=subjects&edit_subject=<?php echo (int) $sub['subject_id']; ?>" class="btn-secondary btn-sm">Edit</a>
                                                    <form method="POST" action="index.php?page=academic_management&tab=subjects" class="delete-confirm-form" data-confirm="Delete subject &quot;<?php echo escape($sub['subject_name']); ?>&quot;?">
                                                        <?php echo csrfField(); ?><input type="hidden" name="active_tab" value="subjects"><input type="hidden" name="action" value="delete_subject"><input type="hidden" name="subject_id" value="<?php echo (int) $sub['subject_id']; ?>"><button type="submit" class="btn-danger btn-sm">Delete</button>
                                                    </form></div></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody></table><?php endif; ?></div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/layouts/footer.php'; ?>

