<?php
/**
 * Academic Controller
 * Handles Admin Academic Setup (Programs, Semesters, Sections, Subjects),
 * Admin Teacher Assignments, and role-safe dependent dropdown JSON options.
 */

require_once __DIR__ . '/../models/academic.php';
require_once __DIR__ . '/../models/teacher.php';

class AcademicController
{
    /** @var PDO */
    private $conn;

    /** @var Academic */
    private $academicModel;

    /** @var Teacher */
    private $teacherModel;

    public function __construct(PDO $db)
    {
        $this->conn          = $db;
        $this->academicModel = new Academic($db);
        $this->teacherModel  = new Teacher($db);
    }

    /**
     * Admin: Academic Structure Management (Programs, Semesters, Sections, Subjects).
     */
    public function manageAcademic()
    {
        requireRole(['Admin']);

        // Ensure fixed Semester 1..8 structure exists for all existing programs without altering existing rows
        $this->academicModel->ensureDefaultSemestersForAllPrograms();

        $activeTab = $_GET['tab'] ?? ($_POST['active_tab'] ?? 'programs');
        if (!in_array($activeTab, ['programs', 'semesters', 'sections', 'subjects'], true)) {
            $activeTab = 'programs';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=academic_management&tab=' . urlencode($activeTab));
                exit;
            }

            $action = $_POST['action'] ?? '';
            $this->handleAcademicPost($action, $activeTab);
        }

        $filterProgramId = (int) ($_GET['program_id'] ?? 0);
        $programs        = $this->academicModel->getAllPrograms();
        $semesters       = $this->academicModel->getAllSemesters($activeTab === 'semesters' ? $filterProgramId : 0);
        $sections        = $this->academicModel->getAllSections();
        $subjects        = $this->academicModel->getAllSubjects();

        $editProgram  = (isset($_GET['edit_program']) && ctype_digit((string) $_GET['edit_program']))
            ? $this->academicModel->getProgramById((int) $_GET['edit_program']) : null;
        $editSection  = (isset($_GET['edit_section']) && ctype_digit((string) $_GET['edit_section']))
            ? $this->academicModel->getSectionById((int) $_GET['edit_section']) : null;
        $editSubject  = (isset($_GET['edit_subject']) && ctype_digit((string) $_GET['edit_subject']))
            ? $this->academicModel->getSubjectById((int) $_GET['edit_subject']) : null;

        $flash      = getFlashMessage();
        $activePage = 'academic_management';
        require __DIR__ . '/../views/academic_management.php';
    }

    private function handleAcademicPost($action, $activeTab)
    {
        $redirect = 'index.php?page=academic_management&tab=' . urlencode($activeTab);

        switch ($action) {
            case 'save_program':
                $programId   = (int) ($_POST['program_id'] ?? 0);
                $programName = trim($_POST['program_name'] ?? '');
                $programCode = trim($_POST['program_code'] ?? '');

                if ($programName === '') {
                    setFlashMessage('error', 'Program Name is required.');
                } elseif ($this->academicModel->programNameExists($programName, $programId)) {
                    setFlashMessage('error', 'A program with this name already exists.');
                } elseif ($programId > 0) {
                    $this->academicModel->updateProgram($programId, $programName, $programCode);
                    setFlashMessage('success', 'Program updated successfully.');
                } else {
                    $this->academicModel->createProgram($programName, $programCode);
                    setFlashMessage('success', 'Program "' . $programName . '" added with Semesters 1–8 created automatically.');
                }
                break;

            case 'delete_program':
                $programId = (int) ($_POST['program_id'] ?? 0);
                $program   = $this->academicModel->getProgramById($programId);
                if (!$program) {
                    setFlashMessage('error', 'Program not found.');
                    break;
                }
                $deps = $this->academicModel->getProgramDependencies($programId);
                $totalDeps = array_sum($deps);
                if ($totalDeps > 0) {
                    setFlashMessage(
                        'error',
                        'Cannot delete program "' . $program['program_name'] . '" because it is in use ('
                        . $deps['sections'] . ' section(s), '
                        . $deps['subjects'] . ' subject(s), ' . $deps['students'] . ' student(s), '
                        . $deps['assignments'] . ' assignment(s)).'
                    );
                } else {
                    $this->academicModel->deleteProgram($programId);
                    setFlashMessage('success', 'Program "' . $program['program_name'] . '" deleted successfully.');
                }
                break;

            case 'save_semester':
            case 'delete_semester':
                setFlashMessage('error', 'Semesters (Semester 1 to Semester 8) are fixed and managed automatically per program.');
                break;

            case 'save_sections_bulk':
                $programId  = (int) ($_POST['program_id'] ?? 0);
                $semesterId = (int) ($_POST['semester_id'] ?? 0);
                $rawNames   = $_POST['section_names'] ?? [];

                $semester = $this->academicModel->getSemesterById($semesterId);
                if ($programId <= 0 || !$semester || (int) $semester['program_id'] !== $programId) {
                    setFlashMessage('error', 'Please select a valid Program and Semester.');
                    break;
                }

                if (!is_array($rawNames) || empty($rawNames)) {
                    setFlashMessage('error', 'Please enter at least one section name.');
                    break;
                }

                $cleanNames = [];
                $seenLower  = [];
                $errors     = [];

                foreach ($rawNames as $idx => $raw) {
                    $name = trim((string) $raw);
                    $rowNum = $idx + 1;
                    if ($name === '') {
                        $errors[] = 'Section row #' . $rowNum . ' is empty. Please fill in all rows or remove blank rows.';
                        continue;
                    }
                    $lower = strtolower($name);
                    if (isset($seenLower[$lower])) {
                        $errors[] = 'Duplicate section in form: "' . $name . '".';
                        continue;
                    }
                    if ($this->academicModel->sectionExists($programId, $semesterId, $name)) {
                        $errors[] = 'Section "' . $name . '" already exists in this program and semester.';
                        continue;
                    }
                    $seenLower[$lower] = true;
                    $cleanNames[]      = $name;
                }

                if (!empty($errors)) {
                    setFlashMessage('error', implode(' ', $errors));
                    break;
                }

                try {
                    $addedCount = $this->academicModel->createSectionsBulk($programId, $semesterId, $cleanNames);
                    setFlashMessage('success', $addedCount . ' section(s) added successfully.');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Failed to save sections. All changes were rolled back.');
                }
                break;

            case 'save_section':
                $sectionId   = (int) ($_POST['section_id'] ?? 0);
                $programId   = (int) ($_POST['program_id'] ?? 0);
                $semesterId  = (int) ($_POST['semester_id'] ?? 0);
                $sectionName = trim($_POST['section_name'] ?? '');

                $semester = $this->academicModel->getSemesterById($semesterId);
                if ($programId <= 0 || !$semester || (int) $semester['program_id'] !== $programId) {
                    setFlashMessage('error', 'Please select a valid program and matching semester.');
                } elseif ($sectionName === '') {
                    setFlashMessage('error', 'Section Name is required (e.g. A).');
                } elseif ($this->academicModel->sectionExists($programId, $semesterId, $sectionName, $sectionId)) {
                    setFlashMessage('error', 'Duplicate section: "' . $sectionName . '" already exists in this program and semester.');
                } elseif ($sectionId > 0) {
                    $this->academicModel->updateSection($sectionId, $programId, $semesterId, $sectionName);
                    setFlashMessage('success', 'Section updated successfully.');
                } else {
                    $this->academicModel->createSection($programId, $semesterId, $sectionName);
                    setFlashMessage('success', 'Section "' . $sectionName . '" added successfully.');
                }
                break;

            case 'delete_section':
                $sectionId = (int) ($_POST['section_id'] ?? 0);
                $section   = $this->academicModel->getSectionById($sectionId);
                if (!$section) {
                    setFlashMessage('error', 'Section not found.');
                    break;
                }
                $deps = $this->academicModel->getSectionDependencies($sectionId);
                if (array_sum($deps) > 0) {
                    setFlashMessage(
                        'error',
                        'Cannot delete "' . $section['section_name'] . '" because it has '
                        . $deps['students'] . ' student(s) and ' . $deps['assignments'] . ' teacher assignment(s).'
                    );
                } else {
                    $this->academicModel->deleteSection($sectionId);
                    setFlashMessage('success', 'Section "' . $section['section_name'] . '" deleted successfully.');
                }
                break;

            case 'save_subjects_bulk':
                $programId  = (int) ($_POST['program_id'] ?? 0);
                $semesterId = (int) ($_POST['semester_id'] ?? 0);
                $rawNames   = $_POST['subject_names'] ?? [];
                $rawCodes   = $_POST['subject_codes'] ?? [];

                $semester = $this->academicModel->getSemesterById($semesterId);
                if ($programId <= 0 || !$semester || (int) $semester['program_id'] !== $programId) {
                    setFlashMessage('error', 'Please select a valid Program and Semester.');
                    break;
                }

                if (!is_array($rawNames) || empty($rawNames)) {
                    setFlashMessage('error', 'Please enter at least one subject.');
                    break;
                }

                $cleanSubjects = [];
                $seenLower     = [];
                $errors        = [];

                foreach ($rawNames as $idx => $rawName) {
                    $name = trim((string) $rawName);
                    $code = trim((string) ($rawCodes[$idx] ?? ''));
                    $rowNum = $idx + 1;

                    if ($name === '') {
                        $errors[] = 'Subject row #' . $rowNum . ' has an empty Subject Name. Please fill in all rows or remove blank rows.';
                        continue;
                    }
                    $lower = strtolower($name);
                    if (isset($seenLower[$lower])) {
                        $errors[] = 'Duplicate subject in form: "' . $name . '".';
                        continue;
                    }
                    if ($this->academicModel->subjectExists($programId, $semesterId, $name)) {
                        $errors[] = 'Subject "' . $name . '" already exists for this program and semester.';
                        continue;
                    }
                    $seenLower[$lower] = true;
                    $cleanSubjects[]   = [
                        'subject_code' => $code,
                        'subject_name' => $name,
                    ];
                }

                if (!empty($errors)) {
                    setFlashMessage('error', implode(' ', $errors));
                    break;
                }

                try {
                    $addedCount = $this->academicModel->createSubjectsBulk($programId, $semesterId, $cleanSubjects);
                    setFlashMessage('success', $addedCount . ' subject(s) added successfully.');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Failed to save subjects. All changes were rolled back.');
                }
                break;

            case 'save_subject':
                $subjectId   = (int) ($_POST['subject_id'] ?? 0);
                $programId   = (int) ($_POST['program_id'] ?? 0);
                $semesterId  = (int) ($_POST['semester_id'] ?? 0);
                $subjectCode = trim($_POST['subject_code'] ?? '');
                $subjectName = trim($_POST['subject_name'] ?? '');

                if ($programId <= 0 || !$this->academicModel->getProgramById($programId)) {
                    setFlashMessage('error', 'Please select a valid program.');
                } elseif ($semesterId > 0 && (!$this->academicModel->getSemesterById($semesterId) || (int) $this->academicModel->getSemesterById($semesterId)['program_id'] !== $programId)) {
                    setFlashMessage('error', 'Selected semester does not belong to the selected program.');
                } elseif ($subjectName === '') {
                    setFlashMessage('error', 'Subject Name is required.');
                } elseif ($this->academicModel->subjectExists($programId, $semesterId, $subjectName, $subjectId)) {
                    setFlashMessage('error', 'This subject already exists for the selected program/semester.');
                } elseif ($subjectId > 0) {
                    $this->academicModel->updateSubject($subjectId, $programId, $semesterId, $subjectCode, $subjectName);
                    setFlashMessage('success', 'Subject updated successfully.');
                } else {
                    $this->academicModel->createSubject($programId, $semesterId, $subjectCode, $subjectName);
                    setFlashMessage('success', 'Subject "' . $subjectName . '" added successfully.');
                }
                break;

            case 'delete_subject':
                $subjectId = (int) ($_POST['subject_id'] ?? 0);
                $subject   = $this->academicModel->getSubjectById($subjectId);
                if (!$subject) {
                    setFlashMessage('error', 'Subject not found.');
                    break;
                }
                $deps = $this->academicModel->getSubjectDependencies($subjectId);
                if (array_sum($deps) > 0) {
                    setFlashMessage(
                        'error',
                        'Cannot delete subject "' . $subject['subject_name'] . '" because it is used in '
                        . $deps['assignments'] . ' assignment(s), ' . $deps['attendance'] . ' attendance row(s), or '
                        . $deps['grades'] . ' grade row(s).'
                    );
                } else {
                    $this->academicModel->deleteSubject($subjectId);
                    setFlashMessage('success', 'Subject "' . $subject['subject_name'] . '" deleted successfully.');
                }
                break;

            default:
                setFlashMessage('error', 'Unknown academic action.');
                break;
        }

        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Admin: Teacher Subject & Class Assignment Management.
     */
    public function manageTeacherAssignments()
    {
        requireRole(['Admin']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=teacher_assignments');
                exit;
            }

            $action = $_POST['action'] ?? '';

            if ($action === 'save_assignment') {
                $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
                $teacherId    = (int) ($_POST['teacher_id'] ?? 0);
                $programId    = (int) ($_POST['program_id'] ?? 0);
                $semesterId   = (int) ($_POST['semester_id'] ?? 0);
                $sectionId    = (int) ($_POST['section_id'] ?? 0);
                $subjectId    = (int) ($_POST['subject_id'] ?? 0);

                $hierarchyError = $this->academicModel->validateAcademicHierarchy($programId, $semesterId, $sectionId, $subjectId);

                if ($teacherId <= 0 || !$this->teacherModel->findByTeacherId($teacherId)) {
                    setFlashMessage('error', 'Please select a valid teacher.');
                } elseif ($programId <= 0 || $semesterId <= 0 || $sectionId <= 0 || $subjectId <= 0) {
                    setFlashMessage('error', 'Please select Program, Semester, Section, Subject, and Teacher.');
                } elseif ($hierarchyError !== null) {
                    setFlashMessage('error', $hierarchyError);
                } elseif ($this->academicModel->assignmentExists($programId, $semesterId, $sectionId, $subjectId, $assignmentId)) {
                    setFlashMessage('error', 'Duplicate assignment: a teacher is already assigned to this subject in the selected class.');
                } elseif ($assignmentId > 0) {
                    $this->academicModel->updateAssignment($assignmentId, $teacherId, $programId, $semesterId, $sectionId, $subjectId);
                    setFlashMessage('success', 'Teacher assignment updated successfully.');
                } else {
                    $this->academicModel->createAssignment($teacherId, $programId, $semesterId, $sectionId, $subjectId);
                    setFlashMessage('success', 'Teacher assigned to class and subject successfully.');
                }

                header('Location: index.php?page=teacher_assignments');
                exit;
            } elseif ($action === 'delete_assignment') {
                $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
                if ($assignmentId > 0 && $this->academicModel->deleteAssignment($assignmentId)) {
                    setFlashMessage('success', 'Teacher assignment deleted successfully.');
                } else {
                    setFlashMessage('error', 'Teacher assignment not found.');
                }
                header('Location: index.php?page=teacher_assignments');
                exit;
            }
        }

        $filters = [
            'teacher_id'  => (int) ($_GET['teacher_id'] ?? 0),
            'program_id'  => (int) ($_GET['program_id'] ?? 0),
            'semester_id' => (int) ($_GET['semester_id'] ?? 0),
            'section_id'  => (int) ($_GET['section_id'] ?? 0),
        ];

        $teachers    = $this->teacherModel->getAllWithUserInfo();
        $programs    = $this->academicModel->getAllPrograms();
        $semesters   = $this->academicModel->getAllSemesters();
        $sections    = $this->academicModel->getAllSections();
        $assignments = $this->academicModel->getAssignments($filters);

        $editingAssignment = null;
        if (isset($_GET['edit_id']) && ctype_digit((string) $_GET['edit_id'])) {
            $editingAssignment = $this->academicModel->getAssignmentById((int) $_GET['edit_id']);
        }

        $formProgramId  = $editingAssignment ? (int) $editingAssignment['program_id'] : 0;
        $formSemesterId = $editingAssignment ? (int) $editingAssignment['semester_id'] : 0;
        $formSemesters  = ($formProgramId > 0) ? $this->academicModel->getSemestersByProgram($formProgramId) : [];
        $formSections   = ($formProgramId > 0 && $formSemesterId > 0) ? $this->academicModel->getSectionsByProgramAndSemester($formProgramId, $formSemesterId) : [];
        $formSubjects   = ($formProgramId > 0) ? $this->academicModel->getSubjectsByProgramAndSemester($formProgramId, $formSemesterId) : [];

        $flash      = getFlashMessage();
        $activePage = 'teacher_assignments';
        require __DIR__ . '/../views/teacher_assignments.php';
    }

    /**
     * Role-safe JSON endpoint for dependent academic dropdowns (Admin or Teacher only).
     */
    public function getAcademicOptionsJson()
    {
        requireRole(['Admin', 'Teacher']);

        header('Content-Type: application/json; charset=UTF-8');

        $programId  = (int) ($_GET['program_id'] ?? 0);
        $semesterId = (int) ($_GET['semester_id'] ?? 0);
        $sectionId  = (int) ($_GET['section_id'] ?? 0);
        $scope      = ($_SESSION['role'] === 'Teacher') ? 'teacher' : 'admin';

        if ($scope === 'teacher') {
            $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
            if (!$teacherProfile) {
                echo json_encode(['semesters' => [], 'sections' => [], 'subjects' => []]);
                exit;
            }
            $tid = (int) $teacherProfile['teacher_id'];
            echo json_encode([
                'semesters' => ($programId > 0) ? $this->academicModel->getTeacherAssignedSemesters($tid, $programId) : [],
                'sections'  => ($programId > 0 && $semesterId > 0) ? $this->academicModel->getTeacherAssignedSections($tid, $programId, $semesterId) : [],
                'subjects'  => ($programId > 0 && $semesterId > 0 && $sectionId > 0) ? $this->academicModel->getTeacherAssignedSubjects($tid, $programId, $semesterId, $sectionId) : [],
            ]);
            exit;
        }

        echo json_encode([
            'semesters' => ($programId > 0) ? $this->academicModel->getSemestersByProgram($programId) : [],
            'sections'  => ($programId > 0 && $semesterId > 0) ? $this->academicModel->getSectionsByProgramAndSemester($programId, $semesterId) : [],
            'subjects'  => ($programId > 0) ? $this->academicModel->getSubjectsByProgramAndSemester($programId, $semesterId) : [],
        ]);
        exit;
    }
}
