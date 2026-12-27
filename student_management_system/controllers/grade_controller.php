<?php
/**
 * Grade Controller (SDD 1.4.3)
 * Handles adding, viewing, and updating student grades strictly for assigned classes & subjects.
 */

require_once __DIR__ . '/../models/grade.php';
require_once __DIR__ . '/../models/student.php';
require_once __DIR__ . '/../models/teacher.php';
require_once __DIR__ . '/../models/academic.php';

class GradeController
{
    /** @var PDO */
    private $conn;

    /** @var Grade */
    private $gradeModel;

    /** @var Student */
    private $studentModel;

    /** @var Teacher */
    private $teacherModel;

    /** @var Academic */
    private $academicModel;

    public function __construct(PDO $db)
    {
        $this->conn          = $db;
        $this->gradeModel    = new Grade($db);
        $this->studentModel  = new Student($db);
        $this->teacherModel  = new Teacher($db);
        $this->academicModel = new Academic($db);
    }

    /**
     * FR004 / UC004: Class-wise grade entry and management (Teacher).
     */
    public function addGrade()
    {
        requireRole(['Teacher']);

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        if (!$teacherProfile) {
            setFlashMessage('error', 'Teacher profile not found.');
            redirectToDashboard('Teacher');
        }
        $teacherId = (int) $teacherProfile['teacher_id'];

        $teacherAssignments = $this->academicModel->getTeacherAssignments($teacherId);
        $assignedPrograms   = $this->academicModel->getTeacherAssignedPrograms($teacherId);

        $selectedProgramId  = (int) ($_GET['program_id'] ?? ($_POST['program_id'] ?? 0));
        $selectedSemesterId = (int) ($_GET['semester_id'] ?? ($_POST['semester_id'] ?? 0));
        $selectedSectionId  = (int) ($_GET['section_id'] ?? ($_POST['section_id'] ?? 0));
        $selectedSubjectId  = (int) ($_GET['subject_id'] ?? ($_POST['subject_id'] ?? 0));

        if ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0) {
            if (!$this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                setFlashMessage('error', 'Access denied: you are not assigned to the requested class or subject.');
                header('Location: index.php?page=add_grades');
                exit;
            }
        }

        if ($selectedProgramId === 0 && !empty($teacherAssignments)) {
            $first              = $teacherAssignments[0];
            $selectedProgramId  = (int) $first['program_id'];
            $selectedSemesterId = (int) $first['semester_id'];
            $selectedSectionId  = (int) $first['section_id'];
            $selectedSubjectId  = (int) $first['subject_id'];
        }

        $formData = [
            'student_id' => '',
            'marks'      => '',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=add_grades');
                exit;
            }

            $formData['student_id'] = trim($_POST['student_id'] ?? '');
            $formData['marks']      = trim($_POST['marks'] ?? '');

            if ($selectedProgramId <= 0 || $selectedSemesterId <= 0 || $selectedSectionId <= 0 || $selectedSubjectId <= 0) {
                $errors[] = 'Please select an assigned Program, Semester, Section, and Subject.';
            } elseif (!$this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                $errors[] = 'Access denied: you are not assigned to add grades for this class and subject.';
            }

            $subjectRow = ($selectedSubjectId > 0) ? $this->academicModel->getSubjectById($selectedSubjectId) : null;
            if (!$subjectRow) {
                $errors[] = 'Please select a valid subject.';
            }

            $studentRow = ctype_digit($formData['student_id']) ? $this->studentModel->findByStudentId((int) $formData['student_id']) : null;
            if (
                !$studentRow ||
                (int) $studentRow['program_id'] !== $selectedProgramId ||
                (int) $studentRow['semester_id'] !== $selectedSemesterId ||
                (int) $studentRow['section_id'] !== $selectedSectionId
            ) {
                $errors[] = 'Please select a valid student belonging to the selected class.';
            }

            if ($formData['marks'] === '' || !ctype_digit($formData['marks']) || (int) $formData['marks'] < 0 || (int) $formData['marks'] > 100) {
                $errors[] = 'Marks must be a whole number between 0 and 100.';
            }

            if (empty($errors)) {
                try {
                    $gradeCreated = $this->gradeModel->addGrade(
                        (int) $formData['student_id'],
                        $teacherId,
                        $subjectRow['subject_name'],
                        (int) $formData['marks'],
                        $selectedSectionId,
                        $selectedSubjectId
                    );
                    if (!$gradeCreated) {
                        $errors[] = 'A grade already exists for this student and subject.';
                    } else {
                        setFlashMessage('success', 'Grade added successfully.');
                        header(
                            'Location: index.php?page=add_grades&program_id=' . $selectedProgramId
                            . '&semester_id=' . $selectedSemesterId
                            . '&section_id=' . $selectedSectionId
                            . '&subject_id=' . $selectedSubjectId
                        );
                        exit;
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Could not save grade. Please try again.';
                }
            }
        }

        $assignedSemesters = ($selectedProgramId > 0)
            ? $this->academicModel->getTeacherAssignedSemesters($teacherId, $selectedProgramId)
            : [];
        $assignedSections = ($selectedProgramId > 0 && $selectedSemesterId > 0)
            ? $this->academicModel->getTeacherAssignedSections($teacherId, $selectedProgramId, $selectedSemesterId)
            : [];
        $assignedSubjects = ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0)
            ? $this->academicModel->getTeacherAssignedSubjects($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId)
            : [];

        $students          = [];
        $selectedClassInfo = null;
        $selectedSubject   = ($selectedSubjectId > 0) ? $this->academicModel->getSubjectById($selectedSubjectId) : null;

        if ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0 && $selectedSubjectId > 0) {
            if ($this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                $students = $this->studentModel->getStudentsByClass($selectedProgramId, $selectedSemesterId, $selectedSectionId);
                $prog = $this->academicModel->getProgramById($selectedProgramId);
                $sem  = $this->academicModel->getSemesterById($selectedSemesterId);
                $sec  = $this->academicModel->getSectionById($selectedSectionId);
                if ($prog && $sem && $sec && $selectedSubject) {
                    $selectedClassInfo = $prog['program_name'] . ' — ' . $sem['semester_name'] . ' (' . $sec['section_name'] . ') | ' . $selectedSubject['subject_name'];
                }
            }
        }

        $editingGrade = null;
        if (isset($_GET['edit_id']) && ctype_digit((string) $_GET['edit_id'])) {
            $candidate = $this->gradeModel->getById((int) $_GET['edit_id']);
            if ($candidate && $this->teacherCanManageGrade($teacherId, $candidate)) {
                $editingGrade = $candidate;
            } elseif ($candidate) {
                setFlashMessage('error', 'Access denied: you cannot edit grades outside your assigned classes and subjects.');
                header('Location: index.php?page=add_grades');
                exit;
            }
        }

        $searchQuery   = trim($_GET['q'] ?? '');
        $subjectFilter = trim($_GET['subject_filter'] ?? '');
        $hasFilters    = ($searchQuery !== '' || $subjectFilter !== '');

        $subjects   = $this->gradeModel->getDistinctSubjects(null, $teacherId);
        $allGrades  = $this->gradeModel->getAllGrades(
            $searchQuery,
            $subjectFilter,
            $teacherId,
            $selectedProgramId,
            $selectedSemesterId,
            $selectedSectionId,
            $selectedSubjectId
        );
        $flash      = getFlashMessage();
        $activePage = 'add_grades';
        $viewMode   = 'teacher';

        require __DIR__ . '/../views/grades.php';
    }

    /**
     * FR007 / UC007: View subject-wise grades (Student views own; Teacher views assigned).
     */
    public function viewGrades()
    {
        requireRole(['Teacher', 'Student']);

        if ($_SESSION['role'] === 'Teacher') {
            $this->addGrade();
            return;
        }

        $studentProfile = $this->studentModel->findByUserId($_SESSION['user_id']);
        $studentGrades  = [];
        $subjects       = [];
        $subjectFilter  = trim($_GET['subject_filter'] ?? '');
        $hasFilters     = ($subjectFilter !== '');

        if ($studentProfile) {
            $allAssignedSubjects = $this->gradeModel->getAssignedSubjectsByStudentId($studentProfile['student_id']);
            $subjects = array_values(array_unique(array_map(static function ($subject) {
                return $subject['subject_name'];
            }, $allAssignedSubjects)));
            $studentGrades = ($subjectFilter === '') ? $allAssignedSubjects : array_values(array_filter($allAssignedSubjects, static function ($subject) use ($subjectFilter) {
                return $subject['subject_name'] === $subjectFilter;
            }));
        }

        $flash      = getFlashMessage();
        $activePage = 'my_grades';
        $viewMode   = 'student';

        require __DIR__ . '/../views/grades.php';
    }

    /**
     * SDD 1.4.3 / UC004 Alternative Flow: Update an existing grade record (authorized Teacher only).
     */
    public function updateGrade()
    {
        requireRole(['Teacher']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=add_grades');
            exit;
        }

        if (!verifyCsrfToken()) {
            setFlashMessage('error', 'Invalid form submission. Please try again.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        $teacherId      = $teacherProfile ? (int) $teacherProfile['teacher_id'] : 0;
        $gradeId        = (int) ($_POST['grade_id'] ?? 0);
        $marksRaw       = trim($_POST['marks'] ?? '');

        $existing = ($gradeId > 0) ? $this->gradeModel->getById($gradeId) : null;

        if ($teacherId <= 0 || !$existing) {
            setFlashMessage('error', 'Grade record not found.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        if (!$this->teacherCanManageGrade($teacherId, $existing)) {
            setFlashMessage('error', 'Access denied: you are not assigned to update this grade.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        if ($marksRaw === '' || !ctype_digit($marksRaw) || (int) $marksRaw < 0 || (int) $marksRaw > 100) {
            setFlashMessage('error', 'Marks must be a whole number between 0 and 100.');
            header('Location: index.php?page=add_grades&edit_id=' . $gradeId);
            exit;
        }

        $this->gradeModel->updateGrade(
            $gradeId,
            (int) $existing['student_id'],
            $existing['subject'],
            (int) $marksRaw,
            $teacherId,
            $existing['section_id'] ?? $existing['student_section_id'],
            $existing['subject_id']
        );
        setFlashMessage('success', 'Grade updated successfully.');
        header('Location: index.php?page=add_grades');
        exit;
    }

    /**
     * Teacher: Delete a grade record (POST + CSRF + Teacher Assignment check).
     */
    public function deleteGrade()
    {
        requireRole(['Teacher']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            setFlashMessage('error', 'Invalid request method. Deletion must be submitted using the Delete button.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        if (!verifyCsrfToken()) {
            setFlashMessage('error', 'Invalid form submission. Please try again.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        $teacherId      = $teacherProfile ? (int) $teacherProfile['teacher_id'] : 0;
        $gradeId        = (int) ($_POST['grade_id'] ?? 0);
        $existing       = ($gradeId > 0) ? $this->gradeModel->getById($gradeId) : null;

        if (!$existing) {
            setFlashMessage('error', 'Grade record not found.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        if ($teacherId <= 0 || !$this->teacherCanManageGrade($teacherId, $existing)) {
            setFlashMessage('error', 'Access denied: you are not assigned to delete this grade.');
            header('Location: index.php?page=add_grades');
            exit;
        }

        if ($this->gradeModel->deleteById($gradeId)) {
            setFlashMessage(
                'success',
                'Deleted grade for ' . $existing['student_name'] . ' (' . $existing['subject'] . ').'
            );
        } else {
            setFlashMessage('error', 'Could not delete grade record.');
        }

        header('Location: index.php?page=add_grades');
        exit;
    }

    /**
     * Server-side RBAC check verifying the teacher owns the student's class and grade's subject.
     */
    private function teacherCanManageGrade($teacherId, array $gradeRow)
    {
        $progId  = (int) ($gradeRow['program_id'] ?? 0);
        $semId   = (int) ($gradeRow['semester_id'] ?? 0);
        $secId   = (int) ($gradeRow['student_section_id'] ?? 0);
        $subId   = (int) ($gradeRow['subject_id'] ?? 0);

        if ($progId <= 0 || $semId <= 0 || $secId <= 0) {
            return false;
        }

        if ($subId > 0) {
            return $this->academicModel->teacherHasClassAccess($teacherId, $progId, $semId, $secId, $subId);
        }

        // Legacy grade row without subject_id: verify teacher teaches a matching subject name in this class
        $subjects = $this->academicModel->getTeacherAssignedSubjects($teacherId, $progId, $semId, $secId);
        foreach ($subjects as $sub) {
            if (strcasecmp($sub['subject_name'], $gradeRow['subject']) === 0) {
                return true;
            }
        }
        return false;
    }
}
