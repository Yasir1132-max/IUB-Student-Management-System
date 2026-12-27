<?php
/**
 * Grades View (FR004, FR007, UC004, UC007)
 */
$pageTitle = ($viewMode === 'teacher') ? 'Add & Manage Grades' : 'My Grades';
require __DIR__ . '/layouts/header.php';
?>

<?php if ($viewMode === 'teacher'): ?>
    <div class="page-header">
        <div>
            <h1 class="page-title">Grade Management</h1>
            <p class="page-subtitle">Record, update, and filter marks for your assigned classes and subjects.</p>
        </div>
        <div class="page-header-actions">
            <a href="index.php?page=teacher_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2 class="section-heading">
            <?php echo !empty($editingGrade) ? 'Update Student Grade' : 'Add Student Grade'; ?>
        </h2>

        <?php if (empty($teacherAssignments)): ?>
            <div class="info-card">
                <p class="empty-note">You have no assigned classes or subjects yet. Please contact Admin to assign your classes before adding grades.</p>
            </div>
        <?php else: ?>
            <?php if (empty($editingGrade)): ?>
                <div class="form-card filter-bar-card">
                    <form method="GET" action="index.php" class="filter-bar-form" data-academic-form="teacher" data-require-subject="1">
                        <input type="hidden" name="page" value="add_grades">

                        <div class="filter-field">
                            <label for="gr_program_id" class="filter-label">1. Program</label>
                            <select id="gr_program_id" name="program_id" class="form-control form-control-sm academic-program-select" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($assignedPrograms as $prog): ?>
                                    <option value="<?php echo (int) $prog['program_id']; ?>" <?php echo ($selectedProgramId === (int) $prog['program_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($prog['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="gr_semester_id" class="filter-label">2. Semester</label>
                            <select id="gr_semester_id" name="semester_id" class="form-control form-control-sm academic-semester-select" required>
                                <option value="">-- Select Semester --</option>
                                <?php foreach ($assignedSemesters as $sem): ?>
                                    <option value="<?php echo (int) $sem['semester_id']; ?>" <?php echo ($selectedSemesterId === (int) $sem['semester_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($sem['semester_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="gr_section_id" class="filter-label">3. Section</label>
                            <select id="gr_section_id" name="section_id" class="form-control form-control-sm academic-section-select" required>
                                <option value="">-- Select Section --</option>
                                <?php foreach ($assignedSections as $sec): ?>
                                    <option value="<?php echo (int) $sec['section_id']; ?>" <?php echo ($selectedSectionId === (int) $sec['section_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($sec['section_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="gr_subject_id" class="filter-label">4. Subject</label>
                            <select id="gr_subject_id" name="subject_id" class="form-control form-control-sm academic-subject-select" required>
                                <option value="">-- Select Subject --</option>
                                <?php foreach ($assignedSubjects as $sub): ?>
                                    <option value="<?php echo (int) $sub['subject_id']; ?>" <?php echo ($selectedSubjectId === (int) $sub['subject_id']) ? 'selected' : ''; ?>>
                                        <?php echo escape($sub['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="btn-primary btn-sm">Load Class &amp; Subject</button>
                        </div>
                    </form>
                </div>

                <?php if ($selectedClassInfo): ?>
                    <div class="class-banner">
                        Selected Class &amp; Subject: <strong><?php echo escape($selectedClassInfo); ?></strong>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="form-card">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul class="error-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo escape($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($editingGrade)): ?>
                    <form id="gradeForm" method="POST" action="index.php?page=update_grade" novalidate>
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="grade_id" value="<?php echo (int) $editingGrade['grade_id']; ?>">

                        <div class="form-grid form-grid-3">
                            <div class="form-group">
                                <label>Student</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?php echo escape(($editingGrade['roll_number'] ? $editingGrade['roll_number'] . ' — ' : '') . $editingGrade['student_name']); ?>"
                                    disabled
                                >
                            </div>

                            <div class="form-group">
                                <label>Subject</label>
                                <input
                                    type="text"
                                    id="subject"
                                    class="form-control"
                                    value="<?php echo escape($editingGrade['subject']); ?>"
                                    disabled
                                >
                            </div>

                            <div class="form-group">
                                <label for="marks">Marks (0 - 100)</label>
                                <input
                                    type="number"
                                    id="marks"
                                    name="marks"
                                    class="form-control"
                                    min="0"
                                    max="100"
                                    value="<?php echo escape($editingGrade['marks']); ?>"
                                    required
                                >
                            </div>
                        </div>

                        <p id="gradeClientError" class="client-error" hidden></p>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Update Grade</button>
                            <a href="index.php?page=add_grades" class="btn-secondary">Cancel Edit</a>
                        </div>
                    </form>
                <?php elseif (!$selectedClassInfo): ?>
                    <p class="empty-note">Please select your assigned Program, Semester, Section, and Subject above to add grades.</p>
                <?php elseif (empty($students)): ?>
                    <p class="empty-note">No students are enrolled in this assigned class yet.</p>
                <?php else: ?>
                    <form id="gradeForm" method="POST" action="index.php?page=add_grades" novalidate>
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="program_id" value="<?php echo (int) $selectedProgramId; ?>">
                        <input type="hidden" name="semester_id" value="<?php echo (int) $selectedSemesterId; ?>">
                        <input type="hidden" name="section_id" value="<?php echo (int) $selectedSectionId; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo (int) $selectedSubjectId; ?>">

                        <div class="form-grid form-grid-3">
                            <div class="form-group">
                                <label for="student_id">Select Student (Sorted by Roll No)</label>
                                <select id="student_id" name="student_id" class="form-control" required>
                                    <option value="">-- Choose Student --</option>
                                    <?php foreach ($students as $student): ?>
                                        <?php $selected = ($formData['student_id'] === (string) $student['student_id']) ? 'selected' : ''; ?>
                                        <option value="<?php echo (int) $student['student_id']; ?>" <?php echo $selected; ?>>
                                            <?php echo escape(($student['roll_number'] ?: 'No Roll') . ' — ' . $student['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Subject</label>
                                <input
                                    type="text"
                                    id="subject"
                                    class="form-control"
                                    value="<?php echo escape($selectedSubject['subject_name'] ?? ''); ?>"
                                    disabled
                                >
                            </div>

                            <div class="form-group">
                                <label for="marks">Marks (0 - 100)</label>
                                <input
                                    type="number"
                                    id="marks"
                                    name="marks"
                                    class="form-control"
                                    placeholder="0 - 100"
                                    min="0"
                                    max="100"
                                    value="<?php echo escape($formData['marks']); ?>"
                                    required
                                >
                            </div>
                        </div>

                        <p id="gradeClientError" class="client-error" hidden></p>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Save Grade</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dashboard-section">
        <h2 class="section-heading">Recorded Grades (Assigned Classes)</h2>

        <div class="form-card filter-bar-card">
            <form method="GET" action="index.php" class="filter-bar-form">
                <input type="hidden" name="page" value="add_grades">
                <input type="hidden" name="program_id" value="<?php echo (int) $selectedProgramId; ?>">
                <input type="hidden" name="semester_id" value="<?php echo (int) $selectedSemesterId; ?>">
                <input type="hidden" name="section_id" value="<?php echo (int) $selectedSectionId; ?>">
                <input type="hidden" name="subject_id" value="<?php echo (int) $selectedSubjectId; ?>">

                <div class="filter-field filter-field-grow">
                    <label for="grade_search_q" class="filter-label">Student Name, Roll No or ID</label>
                    <input
                        type="text"
                        id="grade_search_q"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Search by Student Name, Roll No or ID"
                        value="<?php echo escape($searchQuery); ?>"
                    >
                </div>
                <?php if (!empty($subjects)): ?>
                    <div class="filter-field">
                        <label for="grade_subject_filter" class="filter-label">Subject</label>
                        <select id="grade_subject_filter" name="subject_filter" class="form-control form-control-sm">
                            <option value="">All Assigned Subjects</option>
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
                    <a href="index.php?page=add_grades" class="btn-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allGrades)): ?>
                        <tr>
                            <td colspan="6" class="empty-cell">
                                <?php echo $hasFilters ? 'No grades found matching your search or subject filter.' : 'No grades recorded for your assigned classes yet.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($allGrades as $grade): ?>
                            <?php
                            $marks = (int) $grade['marks'];
                            $marksClass = ($marks >= 70) ? 'marks-good' : 'marks-mid';
                            $confirmGrade = 'Are you sure you want to delete the grade for "'
                                          . $grade['student_name'] . '" in ' . $grade['subject'] . '?';
                            $classLabel = !empty($grade['program_name'])
                                ? ($grade['program_name'] . ' — ' . $grade['semester_name'] . ' (' . $grade['section_name'] . ')')
                                : $grade['class'];
                            ?>
                            <tr>
                                <td><strong><?php echo escape($grade['roll_number'] ?: '—'); ?></strong></td>
                                <td><strong><?php echo escape($grade['student_name']); ?></strong></td>
                                <td><?php echo escape($classLabel); ?></td>
                                <td><?php echo escape($grade['subject']); ?></td>
                                <td>
                                    <span class="<?php echo $marksClass; ?>">
                                        <?php echo escape($marks); ?>/100
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="index.php?page=add_grades&edit_id=<?php echo (int) $grade['grade_id']; ?>" class="btn-secondary btn-sm">
                                            Edit
                                        </a>
                                        <form method="POST" action="index.php?page=delete_grade" class="delete-confirm-form" data-confirm="<?php echo escape($confirmGrade); ?>">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="grade_id" value="<?php echo (int) $grade['grade_id']; ?>">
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

<?php else: ?>
    <div class="page-header">
        <div>
            <h1 class="page-title">My Subject-Wise Grades</h1>
            <p class="page-subtitle">View your assigned subjects and latest saved marks.</p>
        </div>
        <div class="page-header-actions">
            <a href="index.php?page=student_dashboard" class="btn-secondary btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <section class="dashboard-section">
        <h2 class="section-heading">Academic Grades</h2>

        <?php if (count($subjects) > 1): ?>
            <div class="form-card filter-bar-card">
                <form method="GET" action="index.php" class="filter-bar-form">
                    <input type="hidden" name="page" value="my_grades">
                    <div class="filter-field">
                        <label for="my_subject_filter" class="filter-label">Filter by Subject</label>
                        <select id="my_subject_filter" name="subject_filter" class="form-control form-control-sm">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $subj): ?>
                                <option value="<?php echo escape($subj); ?>" <?php echo ($subjectFilter === $subj) ? 'selected' : ''; ?>>
                                    <?php echo escape($subj); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn-primary btn-sm">Apply Filter</button>
                        <a href="index.php?page=my_grades" class="btn-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Code</th>
                        <th>Semester</th>
                        <th>Marks</th>
                        <th>Teacher</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($studentGrades)): ?>
                        <tr>
                            <td colspan="5" class="empty-cell">
                                <?php echo $hasFilters ? 'No assigned subject found for the selected subject.' : 'No subjects are currently assigned to your class.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($studentGrades as $grade): ?>
                            <?php
                            $hasGrade = $grade['grade_id'] !== null;
                            $marks = $hasGrade ? (int) $grade['marks'] : null;
                            $marksClass = $hasGrade ? (($marks >= 70) ? 'marks-good' : 'marks-mid') : '';
                            ?>
                            <tr>
                                <td><strong><?php echo escape($grade['subject_name']); ?></strong></td>
                                <td><?php echo escape($grade['subject_code'] ?: '—'); ?></td>
                                <td><?php echo escape($grade['semester_name']); ?></td>
                                <td>
                                    <?php if ($hasGrade): ?><span class="<?php echo $marksClass; ?>"><?php echo escape($marks); ?>/100</span><?php else: ?><span class="badge badge-blue">Not Graded Yet</span><?php endif; ?>
                                </td>
                                <td><?php echo escape($grade['teacher_name']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/layouts/footer.php'; ?>
