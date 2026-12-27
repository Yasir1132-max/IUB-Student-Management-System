<?php
/**
 * Attendance Controller (SDD 1.4.2)
 * Handles marking, viewing, and updating student attendance strictly for assigned classes.
 */

require_once __DIR__ . '/../models/attendance.php';
require_once __DIR__ . '/../models/student.php';
require_once __DIR__ . '/../models/teacher.php';
require_once __DIR__ . '/../models/academic.php';

class AttendanceController
{
    /** @var PDO */
    private $conn;

    /** @var Attendance */
    private $attendanceModel;

    /** @var Student */
    private $studentModel;

    /** @var Teacher */
    private $teacherModel;

    /** @var Academic */
    private $academicModel;

    public function __construct(PDO $db)
    {
        $this->conn            = $db;
        $this->attendanceModel = new Attendance($db);
        $this->studentModel    = new Student($db);
        $this->teacherModel    = new Teacher($db);
        $this->academicModel   = new Academic($db);
    }

    /**
     * FR003 / UC003: Class-wise daily attendance marking and record management (Teacher).
     */
    public function markAttendance()
    {
        requireRole(['Teacher']);

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        if (!$teacherProfile) {
            setFlashMessage('error', 'Teacher profile not found.');
            redirectToDashboard('Teacher');
        }
        $teacherId = (int) $teacherProfile['teacher_id'];
        $todayDate = date('Y-m-d');

        $teacherAssignments = $this->academicModel->getTeacherAssignments($teacherId);
        $assignedPrograms   = $this->academicModel->getTeacherAssignedPrograms($teacherId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=mark_attendance');
                exit;
            }

            $programId  = (int) ($_POST['program_id'] ?? 0);
            $semesterId = (int) ($_POST['semester_id'] ?? 0);
            $sectionId  = (int) ($_POST['section_id'] ?? 0);
            $subjectId  = (int) ($_POST['subject_id'] ?? 0);
            $statuses   = $_POST['status'] ?? [];

            $returnQuery = 'index.php?page=mark_attendance&program_id=' . $programId
                         . '&semester_id=' . $semesterId
                         . '&section_id=' . $sectionId
                         . '&subject_id=' . $subjectId;

            if ($programId <= 0 || $semesterId <= 0 || $sectionId <= 0 || $subjectId <= 0) {
                setFlashMessage('error', 'Please select Program, Semester, Section, and Subject before marking attendance.');
                header('Location: index.php?page=mark_attendance');
                exit;
            }

            if (!$this->academicModel->teacherHasClassAccess($teacherId, $programId, $semesterId, $sectionId, $subjectId)) {
                setFlashMessage('error', 'Access denied: you are not assigned to mark attendance for this class or subject.');
                header('Location: index.php?page=mark_attendance');
                exit;
            }

            if (empty($statuses) || !is_array($statuses)) {
                setFlashMessage('error', 'Please select attendance status for at least one student.');
                header('Location: ' . $returnQuery);
                exit;
            }

            // Server-side filter: only allow students belonging to this exact authorized class
            $classStudents   = $this->studentModel->getStudentsByClass($programId, $semesterId, $sectionId);
            $allowedIds      = array_flip(array_map('intval', array_column($classStudents, 'student_id')));
            $validStatuses   = [];

            foreach ($statuses as $sid => $st) {
                if (ctype_digit((string) $sid) && isset($allowedIds[(int) $sid]) && in_array($st, ['Present', 'Absent'], true)) {
                    $validStatuses[(int) $sid] = $st;
                }
            }

            if (empty($validStatuses)) {
                setFlashMessage('error', 'No valid students from your assigned class were submitted.');
                header('Location: ' . $returnQuery);
                exit;
            }

            try {
                $this->attendanceModel->saveDailyAttendance(
                    $teacherId,
                    $todayDate,
                    $validStatuses,
                    $sectionId,
                    $subjectId
                );
                setFlashMessage('success', 'Attendance for ' . date('d M Y', strtotime($todayDate)) . ' saved successfully.');
                header('Location: ' . $returnQuery);
                exit;
            } catch (PDOException $e) {
                setFlashMessage('error', 'Failed to save attendance. Please try again.');
                header('Location: ' . $returnQuery);
                exit;
            }
        }

        $selectedProgramId  = (int) ($_GET['program_id'] ?? 0);
        $selectedSemesterId = (int) ($_GET['semester_id'] ?? 0);
        $selectedSectionId  = (int) ($_GET['section_id'] ?? 0);
        $selectedSubjectId  = (int) ($_GET['subject_id'] ?? 0);

        if ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0) {
            if (!$this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                setFlashMessage('error', 'Access denied: you are not assigned to the requested class or subject.');
                header('Location: index.php?page=mark_attendance');
                exit;
            }
        }

        // Auto-select the first assigned class if the teacher has assignments and none was picked
        if ($selectedProgramId === 0 && !empty($teacherAssignments)) {
            $first              = $teacherAssignments[0];
            $selectedProgramId  = (int) $first['program_id'];
            $selectedSemesterId = (int) $first['semester_id'];
            $selectedSectionId  = (int) $first['section_id'];
            $selectedSubjectId  = (int) $first['subject_id'];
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

        $students = [];
        $selectedClassInfo = null;
        if ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0 && $selectedSubjectId > 0) {
            if ($this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                $students = $this->studentModel->getStudentsByClass($selectedProgramId, $selectedSemesterId, $selectedSectionId);
                $prog = $this->academicModel->getProgramById($selectedProgramId);
                $sem  = $this->academicModel->getSemesterById($selectedSemesterId);
                $sec  = $this->academicModel->getSectionById($selectedSectionId);
                $sub  = $this->academicModel->getSubjectById($selectedSubjectId);
                if ($prog && $sem && $sec && $sub) {
                    $selectedClassInfo = $prog['program_name'] . ' — ' . $sem['semester_name'] . ' (' . $sec['section_name'] . ') | ' . $sub['subject_name'];
                }
            }
        }

        $todayRecords   = $this->attendanceModel->getTodayAttendance(
            $todayDate,
            $teacherId,
            $selectedSectionId,
            $selectedSubjectId
        );
        $todayStatusMap = [];
        foreach ($todayRecords as $rec) {
            $todayStatusMap[(int) $rec['student_id']] = $rec['status'];
        }

        $dateFilter   = sanitizeDateParam($_GET['filter_date'] ?? '');
        $searchQuery  = trim($_GET['q'] ?? '');
        $dateFrom     = sanitizeDateParam($_GET['date_from'] ?? '');
        $dateTo       = sanitizeDateParam($_GET['date_to'] ?? '');
        $statusFilter = trim($_GET['status'] ?? '');
        if (!in_array($statusFilter, ['Present', 'Absent'], true)) {
            $statusFilter = '';
        }

        $hasFilters = ($dateFilter !== '' || $searchQuery !== '' || $dateFrom !== '' || $dateTo !== '' || $statusFilter !== '');

        $editingAttendance = null;
        if (isset($_GET['edit_id']) && ctype_digit((string) $_GET['edit_id'])) {
            $candidate = $this->attendanceModel->getById((int) $_GET['edit_id']);
            if ($candidate && $this->attendanceModel->teacherCanAccessRecord($teacherId, $candidate['attendance_id'])) {
                $editingAttendance = $candidate;
            } elseif ($candidate) {
                setFlashMessage('error', 'Access denied: you cannot edit attendance for an unassigned student.');
                header('Location: index.php?page=mark_attendance');
                exit;
            }
        }

        $attendanceHistory = $this->attendanceModel->getAllAttendance(
            $dateFilter,
            $searchQuery,
            $dateFrom,
            $dateTo,
            $statusFilter,
            $teacherId,
            $selectedProgramId,
            $selectedSemesterId,
            $selectedSectionId
        );

        $flash      = getFlashMessage();
        $activePage = 'mark_attendance';
        $viewMode   = 'teacher';
        require __DIR__ . '/../views/attendance.php';
    }

    /**
     * FR008 / UC006: View attendance records (Student views own; Teacher views assigned).
     */
    public function viewAttendance()
    {
        requireRole(['Teacher', 'Student']);

        if ($_SESSION['role'] === 'Teacher') {
            $this->markAttendance();
            return;
        }

        $studentProfile = $this->studentModel->findByUserId($_SESSION['user_id']);
        $records        = [];
        $assignedSemesters = [];
        $assignedSubjects = [];

        $dateFrom     = sanitizeDateParam($_GET['date_from'] ?? '');
        $dateTo       = sanitizeDateParam($_GET['date_to'] ?? '');
        $statusFilter = trim($_GET['status'] ?? '');
        if (!in_array($statusFilter, ['Present', 'Absent'], true)) {
            $statusFilter = '';
        }
        $hasFilters = ($dateFrom !== '' || $dateTo !== '' || $statusFilter !== '');

        if ($studentProfile) {
            $assignedSemesters = $this->attendanceModel->getAssignedSemestersByStudentId($studentProfile['student_id']);
            $assignedSubjects = $this->attendanceModel->getAssignedSubjectTeachersByStudentId($studentProfile['student_id']);
            $records = $this->attendanceModel->getHistoryByStudentId(
                $studentProfile['student_id'],
                $dateFrom,
                $dateTo,
                $statusFilter
            );
        }

        $flash      = getFlashMessage();
        $activePage = 'my_attendance';
        $viewMode   = 'student';
        require __DIR__ . '/../views/attendance.php';
    }

    /**
     * SDD 1.4.2 / UC003 Alternative Flow: Update an existing attendance record (authorized Teacher only).
     */
    public function updateAttendance()
    {
        requireRole(['Teacher']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=mark_attendance');
            exit;
        }

        if (!verifyCsrfToken()) {
            setFlashMessage('error', 'Invalid form submission. Please try again.');
            header('Location: index.php?page=mark_attendance');
            exit;
        }

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        $teacherId      = $teacherProfile ? (int) $teacherProfile['teacher_id'] : 0;
        $attendanceId   = (int) ($_POST['attendance_id'] ?? 0);
        $newStatus      = $_POST['status'] ?? '';

        if ($teacherId <= 0 || $attendanceId <= 0 || !in_array($newStatus, ['Present', 'Absent'], true)) {
            setFlashMessage('error', 'Invalid attendance update request.');
            header('Location: index.php?page=mark_attendance');
            exit;
        }

        $existing = $this->attendanceModel->getById($attendanceId);
        if (!$existing) {
            setFlashMessage('error', 'Attendance record not found.');
            header('Location: index.php?page=mark_attendance');
            exit;
        }

        if (!$this->attendanceModel->teacherCanAccessRecord($teacherId, $attendanceId)) {
            setFlashMessage('error', 'Access denied: you are not assigned to this student\'s class.');
            header('Location: index.php?page=mark_attendance');
            exit;
        }

        $this->attendanceModel->updateStatus($attendanceId, $newStatus, $teacherId);
        setFlashMessage(
            'success',
            'Updated attendance for ' . $existing['student_name'] . ' (' . date('d M Y', strtotime($existing['date'])) . ') to ' . $newStatus . '.'
        );

        $redirectUrl = 'index.php?page=mark_attendance';
        $filterDate  = sanitizeDateParam($_POST['filter_date'] ?? '');
        if ($filterDate !== '') {
            $redirectUrl .= '&filter_date=' . urlencode($filterDate);
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Teacher: Delete an attendance record (POST + CSRF + Teacher Assignment check).
     */
    public function deleteAttendance()
    {
        requireRole(['Teacher']);

        $redirectTo  = (($_POST['return_to'] ?? '') === 'teacher_dashboard') ? 'teacher_dashboard' : 'mark_attendance';
        $redirectUrl = 'index.php?page=' . $redirectTo;
        $filterDate  = sanitizeDateParam($_POST['filter_date'] ?? '');
        if ($redirectTo === 'mark_attendance' && $filterDate !== '') {
            $redirectUrl .= '&filter_date=' . urlencode($filterDate);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            setFlashMessage('error', 'Invalid request method. Deletion must be submitted using the Delete button.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (!verifyCsrfToken()) {
            setFlashMessage('error', 'Invalid form submission. Please try again.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        $teacherId      = $teacherProfile ? (int) $teacherProfile['teacher_id'] : 0;
        $attendanceId   = (int) ($_POST['attendance_id'] ?? 0);
        $existing       = ($attendanceId > 0) ? $this->attendanceModel->getById($attendanceId) : null;

        if (!$existing) {
            setFlashMessage('error', 'Attendance record not found.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($teacherId <= 0 || !$this->attendanceModel->teacherCanAccessRecord($teacherId, $attendanceId)) {
            setFlashMessage('error', 'Access denied: you are not assigned to this student\'s class.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($this->attendanceModel->deleteById($attendanceId)) {
            setFlashMessage(
                'success',
                'Deleted attendance record for ' . $existing['student_name'] . ' (' . date('d M Y', strtotime($existing['date'])) . ').'
            );
        } else {
            setFlashMessage('error', 'Could not delete attendance record.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
}
