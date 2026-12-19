<?php
/**
 * User Controller (SDD 1.4.1)
 * Handles user authentication, session management, user profiles, and dashboards.
 */

require_once __DIR__ . '/../models/user.php';
require_once __DIR__ . '/../models/student.php';
require_once __DIR__ . '/../models/teacher.php';
require_once __DIR__ . '/../models/attendance.php';
require_once __DIR__ . '/../models/grade.php';
require_once __DIR__ . '/../models/academic.php';

class UserController
{
    /** @var PDO */
    private $conn;

    /** @var User */
    private $userModel;

    /** @var Student */
    private $studentModel;

    /** @var Teacher */
    private $teacherModel;

    /** @var Academic */
    private $academicModel;

    public function __construct(PDO $db)
    {
        $this->conn          = $db;
        $this->userModel     = new User($db);
        $this->studentModel  = new Student($db);
        $this->teacherModel  = new Teacher($db);
        $this->academicModel = new Academic($db);
    }

    /**
     * FR002 / UC002: Authenticate Admin, Teacher, or Student and redirect to role dashboard.
     */
    public function loginUser()
    {
        if (isLoggedIn()) {
            redirectToDashboard($_SESSION['role']);
        }

        $emailInput = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=login');
                exit;
            }

            $emailInput = trim($_POST['email'] ?? '');
            $password   = $_POST['password'] ?? '';

            if ($emailInput === '' || $password === '') {
                setFlashMessage('error', 'Please enter both your email address and password.');
            } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
                setFlashMessage('error', 'Please enter a valid email address.');
            } else {
                $user = $this->userModel->findByEmail($emailInput);

                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = (int) $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email']     = $user['email'];
                    $_SESSION['role']      = $user['role'];

                    redirectToDashboard($user['role']);
                } else {
                    setFlashMessage('error', 'Invalid email address or password.');
                }
            }
        }

        $flash = getFlashMessage();
        require __DIR__ . '/../views/login.php';
    }

    /**
     * SDD 1.4.1: Safely log out the user and redirect to the login page.
     */
    public function logoutUser()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_start();
        setFlashMessage('success', 'You have been logged out successfully.');
        header('Location: index.php?page=login');
        exit;
    }

    /**
     * SDD 1.4.1: Retrieve and return the logged-in user's profile details.
     */
    public function getUserProfile($userId = null)
    {
        $targetId = $userId ?? ($_SESSION['user_id'] ?? 0);
        return $this->userModel->findById($targetId);
    }

    /**
     * Format a compact display label for students.class from academic selections.
     */
    private function buildClassLabel($programId, $semesterId, $sectionId, $fallback = '')
    {
        $prog = $this->academicModel->getProgramById($programId);
        $sem  = $this->academicModel->getSemesterById($semesterId);
        $sec  = $this->academicModel->getSectionById($sectionId);
        if (!$prog || !$sem || !$sec) {
            return ($fallback !== '') ? $fallback : 'Unassigned';
        }
        $progShort = !empty($prog['program_code']) ? $prog['program_code'] : $prog['program_name'];
        $label     = $progShort . ' - ' . $sem['semester_name'] . ' (' . $sec['section_name'] . ')';
        return substr($label, 0, 50);
    }

    /**
     * Validate student academic fields (Program, Semester, Section, Roll Number).
     */
    private function validateStudentAcademicInputs(
        $programId,
        $semesterId,
        $sectionId,
        $rollNumber,
        $legacyClass,
        $excludeStudentId,
        $hasConfiguredPrograms,
        &$errors
    ) {
        $anyProvided = ($programId > 0 || $semesterId > 0 || $sectionId > 0 || $rollNumber !== '');

        if (!$anyProvided) {
            if ($hasConfiguredPrograms && $excludeStudentId === 0) {
                $errors[] = 'Please select Program, Semester, Section, and enter a Roll Number.';
            }
            return ($legacyClass !== '') ? $legacyClass : 'Unassigned';
        }

        if ($programId <= 0 || $semesterId <= 0 || $sectionId <= 0 || $rollNumber === '') {
            $errors[] = 'Program, Semester, Section, and Roll Number are all required when assigning an academic class.';
            return $legacyClass;
        }

        $hierarchyErr = $this->academicModel->validateAcademicHierarchy($programId, $semesterId, $sectionId);
        if ($hierarchyErr !== null) {
            $errors[] = $hierarchyErr;
            return $legacyClass;
        }

        if ($this->studentModel->rollNumberExistsInClass($programId, $semesterId, $sectionId, $rollNumber, $excludeStudentId)) {
            $errors[] = 'Roll Number "' . $rollNumber . '" is already assigned to another student in this class.';
        }

        return $this->buildClassLabel($programId, $semesterId, $sectionId, $legacyClass);
    }

    /**
     * FR001 / UC001: Register new Student or Teacher (Admin only).
     */
    public function registerUser()
    {
        requireRole(['Admin']);

        $programs = $this->academicModel->getAllPrograms();

        $formData = [
            'full_name'       => '',
            'email'           => '',
            'role'            => 'Student',
            'phone'           => '',
            'address'         => '',
            'program_id'      => 0,
            'semester_id'     => 0,
            'section_id'      => 0,
            'roll_number'     => '',
            'class'           => '',
            'enrollment_date' => date('Y-m-d'),
            'subject'         => '',
            'department'      => '',
            'department_type' => '',
            'department_other'=> '',
            'joining_date'    => date('Y-m-d'),
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=register_user');
                exit;
            }

            $formData['full_name']       = trim($_POST['full_name'] ?? '');
            $formData['email']           = trim($_POST['email'] ?? '');
            $password                    = $_POST['password'] ?? '';
            $formData['role']            = $_POST['role'] ?? '';
            $formData['phone']           = trim($_POST['phone'] ?? '');
            $formData['address']         = trim($_POST['address'] ?? '');
            $formData['program_id']      = (int) ($_POST['program_id'] ?? 0);
            $formData['semester_id']     = (int) ($_POST['semester_id'] ?? 0);
            $formData['section_id']      = (int) ($_POST['section_id'] ?? 0);
            $formData['roll_number']     = trim($_POST['roll_number'] ?? '');
            $formData['class']           = trim($_POST['class'] ?? '');
            $formData['enrollment_date'] = trim($_POST['enrollment_date'] ?? date('Y-m-d'));
            $formData['department_type'] = trim($_POST['department_type'] ?? '');
            $formData['department_other'] = trim($_POST['department_other'] ?? '');
            $formData['department'] = ($formData['department_type'] === 'Other')
                ? $formData['department_other']
                : $formData['department_type'];

            if ($formData['full_name'] === '') {
                $errors[] = 'Full Name is required.';
            }

            if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            } elseif ($this->userModel->emailExists($formData['email'])) {
                $errors[] = 'This email address is already registered.';
            }

            if (strlen($password) < 8 || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Password must be at least 8 characters long and include at least one number.';
            }

            if (!in_array($formData['role'], ['Student', 'Teacher'], true)) {
                $errors[] = 'Role must be either Student or Teacher.';
            }

            if (!preg_match('/^[0-9]{11}$/', $formData['phone'])) {
                $errors[] = 'Phone Number must be exactly 11 digits.';
            }

            if ($formData['address'] === '') {
                $errors[] = 'Address is required.';
            }

            if ($formData['role'] === 'Student') {
                $formData['class'] = $this->validateStudentAcademicInputs(
                    $formData['program_id'],
                    $formData['semester_id'],
                    $formData['section_id'],
                    $formData['roll_number'],
                    $formData['class'],
                    0,
                    !empty($programs),
                    $errors
                );

                $enrollDt = DateTime::createFromFormat('Y-m-d', $formData['enrollment_date']);
                if (!$enrollDt || $enrollDt->format('Y-m-d') !== $formData['enrollment_date']) {
                    $errors[] = 'Please enter a valid Enrollment Date (YYYY-MM-DD).';
                }
            } elseif ($formData['role'] === 'Teacher') {
                if (!in_array($formData['department_type'], [
                    'Computer Science', 'Information Technology', 'Software Engineering',
                    'Mathematics', 'Physics', 'English', 'Other',
                ], true) || $formData['department'] === '') {
                    $errors[] = 'Department is required for a Teacher.';
                }
                if (strlen($formData['department']) > 120) {
                    $errors[] = 'Department name must be 120 characters or fewer.';
                }
            }

            if (empty($errors)) {
                $userData = [
                    'full_name' => $formData['full_name'],
                    'email'     => $formData['email'],
                    'password'  => $password,
                    'role'      => $formData['role'],
                    'phone'     => $formData['phone'],
                    'address'   => $formData['address'],
                ];

                $roleData = ($formData['role'] === 'Student')
                    ? [
                        'program_id'      => $formData['program_id'],
                        'semester_id'     => $formData['semester_id'],
                        'section_id'      => $formData['section_id'],
                        'roll_number'     => $formData['roll_number'],
                        'class'           => $formData['class'],
                        'enrollment_date' => $formData['enrollment_date'],
                    ]
                    : [
                        'subject'      => '',
                        'department'   => $formData['department'],
                        'joining_date' => date('Y-m-d'),
                    ];

                try {
                    $this->userModel->createUserWithRole($userData, $roleData);
                    setFlashMessage(
                        'success',
                        $formData['role'] . ' account created successfully for ' . $formData['full_name'] . '.'
                    );
                    header('Location: index.php?page=register_user');
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Could not create user account. Please check the entered details and try again.';
                }
            }
        }

        $semesters = ($formData['program_id'] > 0) ? $this->academicModel->getSemestersByProgram($formData['program_id']) : [];
        $sections  = ($formData['program_id'] > 0 && $formData['semester_id'] > 0)
            ? $this->academicModel->getSectionsByProgramAndSemester($formData['program_id'], $formData['semester_id'])
            : [];

        $flash      = getFlashMessage();
        $activePage = 'register_user';
        require __DIR__ . '/../views/register_user.php';
    }

    /**
     * SDD 3.5.2: Display full Student List for Admin with search and Program/Semester/Section filters.
     */
    public function showStudentList()
    {
        requireRole(['Admin']);

        $searchQuery = trim($_GET['q'] ?? '');
        $programId   = (int) ($_GET['program_id'] ?? 0);
        $semesterId  = (int) ($_GET['semester_id'] ?? 0);
        $sectionId   = (int) ($_GET['section_id'] ?? 0);
        $classFilter = trim($_GET['class'] ?? '');

        $programs  = $this->academicModel->getAllPrograms();
        $semesters = ($programId > 0) ? $this->academicModel->getSemestersByProgram($programId) : [];
        $sections  = ($programId > 0 && $semesterId > 0)
            ? $this->academicModel->getSectionsByProgramAndSemester($programId, $semesterId)
            : [];
        $classes   = $this->studentModel->getDistinctClasses();

        $hasFilters = ($searchQuery !== '' || $classFilter !== '' || $programId > 0 || $semesterId > 0 || $sectionId > 0);
        $students   = $hasFilters
            ? $this->studentModel->filterStudents($searchQuery, $classFilter, $programId, $semesterId, $sectionId)
            : $this->studentModel->getAllWithUserInfo();

        $flash      = getFlashMessage();
        $activePage = 'student_list';
        require __DIR__ . '/../views/student_list.php';
    }

    /**
     * SDD 3.5.2: Display full Teacher List for Admin with optional search and subject filter.
     */
    public function showTeacherList()
    {
        requireRole(['Admin']);

        $searchQuery   = trim($_GET['q'] ?? '');
        $subjectFilter = trim($_GET['subject'] ?? '');
        $subjects      = $this->teacherModel->getDistinctSubjects();
        $teachers      = ($searchQuery !== '' || $subjectFilter !== '')
            ? $this->teacherModel->filterTeachers($searchQuery, $subjectFilter)
            : $this->teacherModel->getAllWithUserInfo();
        $hasFilters    = ($searchQuery !== '' || $subjectFilter !== '');

        $flash      = getFlashMessage();
        $activePage = 'teacher_list';
        require __DIR__ . '/../views/teacher_list.php';
    }

    /**
     * Admin: Edit an existing Student's user and student details.
     */
    public function editStudent()
    {
        requireRole(['Admin']);

        $studentId = isset($_GET['student_id']) ? (int) $_GET['student_id'] : (int) ($_POST['student_id'] ?? 0);
        $student   = ($studentId > 0) ? $this->studentModel->findByStudentId($studentId) : null;

        if (!$student) {
            setFlashMessage('error', 'Student record not found.');
            header('Location: index.php?page=student_list');
            exit;
        }

        $programs = $this->academicModel->getAllPrograms();

        $formData = [
            'student_id'      => (int) $student['student_id'],
            'user_id'         => (int) $student['user_id'],
            'full_name'       => $student['full_name'],
            'email'           => $student['email'],
            'phone'           => $student['phone'],
            'address'         => $student['address'],
            'program_id'      => (int) ($student['program_id'] ?? 0),
            'semester_id'     => (int) ($student['semester_id'] ?? 0),
            'section_id'      => (int) ($student['section_id'] ?? 0),
            'roll_number'     => (string) ($student['roll_number'] ?? ''),
            'class'           => $student['class'],
            'enrollment_date' => $student['enrollment_date'],
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=edit_student&student_id=' . $studentId);
                exit;
            }

            $formData['full_name']       = trim($_POST['full_name'] ?? '');
            $formData['email']           = trim($_POST['email'] ?? '');
            $newPassword                 = $_POST['password'] ?? '';
            $formData['phone']           = trim($_POST['phone'] ?? '');
            $formData['address']         = trim($_POST['address'] ?? '');
            $formData['program_id']      = (int) ($_POST['program_id'] ?? 0);
            $formData['semester_id']     = (int) ($_POST['semester_id'] ?? 0);
            $formData['section_id']      = (int) ($_POST['section_id'] ?? 0);
            $formData['roll_number']     = trim($_POST['roll_number'] ?? '');
            $formData['class']           = trim($_POST['class'] ?? $student['class']);
            $formData['enrollment_date'] = trim($_POST['enrollment_date'] ?? '');

            if ($formData['full_name'] === '') {
                $errors[] = 'Full Name is required.';
            }

            if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            } elseif ($this->userModel->emailExistsForOtherUser($formData['email'], $student['user_id'])) {
                $errors[] = 'This email address is already used by another user.';
            }

            if ($newPassword !== '' && (strlen($newPassword) < 8 || !preg_match('/[0-9]/', $newPassword))) {
                $errors[] = 'New password must be at least 8 characters long and include at least one number.';
            }

            if (!preg_match('/^[0-9]{11}$/', $formData['phone'])) {
                $errors[] = 'Phone Number must be exactly 11 digits.';
            }

            if ($formData['address'] === '') {
                $errors[] = 'Address is required.';
            }

            $formData['class'] = $this->validateStudentAcademicInputs(
                $formData['program_id'],
                $formData['semester_id'],
                $formData['section_id'],
                $formData['roll_number'],
                $formData['class'],
                (int) $student['student_id'],
                !empty($programs),
                $errors
            );

            $enrollDt = DateTime::createFromFormat('Y-m-d', $formData['enrollment_date']);
            if (!$enrollDt || $enrollDt->format('Y-m-d') !== $formData['enrollment_date']) {
                $errors[] = 'Please enter a valid Enrollment Date (YYYY-MM-DD).';
            }

            if (empty($errors)) {
                try {
                    $this->userModel->updateStudentAccount(
                        $student['user_id'],
                        [
                            'full_name' => $formData['full_name'],
                            'email'     => $formData['email'],
                            'password'  => $newPassword,
                            'phone'     => $formData['phone'],
                            'address'   => $formData['address'],
                        ],
                        [
                            'program_id'      => $formData['program_id'],
                            'semester_id'     => $formData['semester_id'],
                            'section_id'      => $formData['section_id'],
                            'roll_number'     => $formData['roll_number'],
                            'class'           => $formData['class'],
                            'enrollment_date' => $formData['enrollment_date'],
                        ]
                    );
                    setFlashMessage('success', 'Student "' . $formData['full_name'] . '" updated successfully.');
                    header('Location: index.php?page=student_list');
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Could not update student record. Please try again.';
                }
            }
        }

        $semesters = ($formData['program_id'] > 0) ? $this->academicModel->getSemestersByProgram($formData['program_id']) : [];
        $sections  = ($formData['program_id'] > 0 && $formData['semester_id'] > 0)
            ? $this->academicModel->getSectionsByProgramAndSemester($formData['program_id'], $formData['semester_id'])
            : [];

        $flash      = getFlashMessage();
        $activePage = 'student_list';
        require __DIR__ . '/../views/edit_student.php';
    }

    /**
     * Admin: Edit an existing Teacher's user and teacher details.
     */
    public function editTeacher()
    {
        requireRole(['Admin']);

        $teacherId = isset($_GET['teacher_id']) ? (int) $_GET['teacher_id'] : (int) ($_POST['teacher_id'] ?? 0);
        $teacher   = ($teacherId > 0) ? $this->teacherModel->findByTeacherId($teacherId) : null;

        if (!$teacher) {
            setFlashMessage('error', 'Teacher record not found.');
            header('Location: index.php?page=teacher_list');
            exit;
        }

        $formData = [
            'teacher_id'   => (int) $teacher['teacher_id'],
            'user_id'      => (int) $teacher['user_id'],
            'full_name'    => $teacher['full_name'],
            'email'        => $teacher['email'],
            'phone'        => $teacher['phone'],
            'address'      => $teacher['address'],
            'subject'      => $teacher['subject'],
            'department'   => $teacher['department'],
            'department_type' => in_array($teacher['department'], [
                'Computer Science', 'Information Technology', 'Software Engineering',
                'Mathematics', 'Physics', 'English',
            ], true) ? $teacher['department'] : 'Other',
            'department_other' => in_array($teacher['department'], [
                'Computer Science', 'Information Technology', 'Software Engineering',
                'Mathematics', 'Physics', 'English',
            ], true) ? '' : $teacher['department'],
            'joining_date' => $teacher['joining_date'],
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken()) {
                setFlashMessage('error', 'Invalid form submission. Please try again.');
                header('Location: index.php?page=edit_teacher&teacher_id=' . $teacherId);
                exit;
            }

            $formData['full_name']    = trim($_POST['full_name'] ?? '');
            $formData['email']        = trim($_POST['email'] ?? '');
            $newPassword              = $_POST['password'] ?? '';
            $formData['phone']        = trim($_POST['phone'] ?? '');
            $formData['address']      = trim($_POST['address'] ?? '');
            $formData['department_type'] = trim($_POST['department_type'] ?? '');
            $formData['department_other'] = trim($_POST['department_other'] ?? '');
            $formData['department'] = ($formData['department_type'] === 'Other')
                ? $formData['department_other']
                : $formData['department_type'];

            if ($formData['full_name'] === '') {
                $errors[] = 'Full Name is required.';
            }

            if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            } elseif ($this->userModel->emailExistsForOtherUser($formData['email'], $teacher['user_id'])) {
                $errors[] = 'This email address is already used by another user.';
            }

            if ($newPassword !== '' && (strlen($newPassword) < 8 || !preg_match('/[0-9]/', $newPassword))) {
                $errors[] = 'New password must be at least 8 characters long and include at least one number.';
            }

            if (!preg_match('/^[0-9]{11}$/', $formData['phone'])) {
                $errors[] = 'Phone Number must be exactly 11 digits.';
            }

            if ($formData['address'] === '') {
                $errors[] = 'Address is required.';
            }

            if (!in_array($formData['department_type'], [
                'Computer Science', 'Information Technology', 'Software Engineering',
                'Mathematics', 'Physics', 'English', 'Other',
            ], true) || $formData['department'] === '') {
                $errors[] = 'Department is required.';
            }
            if (strlen($formData['department']) > 120) {
                $errors[] = 'Department name must be 120 characters or fewer.';
            }

            if (empty($errors)) {
                try {
                    $this->userModel->updateTeacherAccount(
                        $teacher['user_id'],
                        [
                            'full_name' => $formData['full_name'],
                            'email'     => $formData['email'],
                            'password'  => $newPassword,
                            'phone'     => $formData['phone'],
                            'address'   => $formData['address'],
                        ],
                        ['department' => $formData['department']]
                    );
                    setFlashMessage('success', 'Teacher "' . $formData['full_name'] . '" updated successfully.');
                    header('Location: index.php?page=teacher_list');
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Could not update teacher record. Please try again.';
                }
            }
        }

        $flash      = getFlashMessage();
        $activePage = 'teacher_list';
        require __DIR__ . '/../views/edit_teacher.php';
    }

    /**
     * Admin: Delete a Student or Teacher user account (POST + CSRF only).
     * Verifies foreign-key dependencies and reports cascaded attendance/grade deletions.
     */
    public function deleteUser()
    {
        requireRole(['Admin']);

        $returnPage = (($_POST['return_to'] ?? '') === 'teacher_list') ? 'teacher_list' : 'student_list';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            setFlashMessage('error', 'Invalid request method. Deletion must be submitted using the Delete button.');
            header('Location: index.php?page=' . $returnPage);
            exit;
        }

        if (!verifyCsrfToken()) {
            setFlashMessage('error', 'Invalid form submission. Please try again.');
            header('Location: index.php?page=' . $returnPage);
            exit;
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId <= 0 || $userId === (int) $_SESSION['user_id']) {
            setFlashMessage('error', 'Invalid user selection for deletion.');
            header('Location: index.php?page=' . $returnPage);
            exit;
        }

        $targetUser = $this->userModel->findById($userId);
        if (!$targetUser || !in_array($targetUser['role'], ['Student', 'Teacher'], true)) {
            setFlashMessage('error', 'Only Student or Teacher accounts can be deleted.');
            header('Location: index.php?page=' . $returnPage);
            exit;
        }

        $returnPage = ($targetUser['role'] === 'Teacher') ? 'teacher_list' : 'student_list';
        $related    = $this->userModel->getRelatedRecordCounts($userId, $targetUser['role']);

        try {
            $deleted = $this->userModel->deleteUserById($userId);
            if ($deleted) {
                $msg = $targetUser['role'] . ' "' . $targetUser['full_name'] . '" deleted successfully.';
                if ($related['attendance'] > 0 || $related['grades'] > 0) {
                    $msg .= ' Related records removed via cascade: '
                          . $related['attendance'] . ' attendance and '
                          . $related['grades'] . ' grade record(s).';
                }
                setFlashMessage('success', $msg);
            } else {
                setFlashMessage('error', 'User record could not be deleted.');
            }
        } catch (PDOException $e) {
            setFlashMessage('error', 'Database error while deleting user.');
        }

        header('Location: index.php?page=' . $returnPage);
        exit;
    }

    /**
     * FR005 / UC005: Search and view student info strictly scoped to Teacher's assigned classes.
     */
    public function showStudentInfo()
    {
        requireRole(['Teacher']);

        $teacherProfile = $this->teacherModel->findByUserId($_SESSION['user_id']);
        if (!$teacherProfile) {
            setFlashMessage('error', 'Teacher profile not found.');
            redirectToDashboard('Teacher');
        }
        $teacherId = (int) $teacherProfile['teacher_id'];

        $attendanceModel = new Attendance($this->conn);
        $gradeModel      = new Grade($this->conn);

        $searchQuery = trim($_GET['q'] ?? '');
        $programId   = (int) ($_GET['program_id'] ?? 0);
        $semesterId  = (int) ($_GET['semester_id'] ?? 0);
        $sectionId   = (int) ($_GET['section_id'] ?? 0);
        $selectedId  = isset($_GET['student_id']) ? (int) $_GET['student_id'] : 0;

        if ($programId > 0 && $semesterId > 0 && $sectionId > 0) {
            if (!$this->academicModel->teacherHasClassAccess($teacherId, $programId, $semesterId, $sectionId)) {
                setFlashMessage('error', 'Access denied: you are not assigned to this academic class.');
                header('Location: index.php?page=student_info');
                exit;
            }
        }

        $assignedPrograms  = $this->academicModel->getTeacherAssignedPrograms($teacherId);
        $assignedSemesters = ($programId > 0) ? $this->academicModel->getTeacherAssignedSemesters($teacherId, $programId) : [];
        $assignedSections  = ($programId > 0 && $semesterId > 0)
            ? $this->academicModel->getTeacherAssignedSections($teacherId, $programId, $semesterId)
            : [];

        $students = $this->studentModel->getStudentsForTeacher($teacherId, $programId, $semesterId, $sectionId, $searchQuery);

        if ($selectedId === 0 && ($searchQuery !== '' || $sectionId > 0) && count($students) === 1) {
            $selectedId = (int) $students[0]['student_id'];
        }

        $selectedStudent   = null;
        $attendanceSummary = ['present' => 0, 'absent' => 0];
        $attendanceHistory = [];
        $studentGrades     = [];

        if ($selectedId > 0) {
            if (!$this->academicModel->teacherCanAccessStudent($teacherId, $selectedId)) {
                setFlashMessage('error', 'Access denied: this student does not belong to any class assigned to you.');
                header('Location: index.php?page=student_info');
                exit;
            }
            $selectedStudent = $this->studentModel->findByStudentId($selectedId);
            if ($selectedStudent) {
                $attendanceSummary = $attendanceModel->getSummaryByStudentId($selectedId);
                $attendanceHistory = $attendanceModel->getHistoryByStudentId($selectedId);
                $studentGrades     = $gradeModel->getAllByStudentId($selectedId);
            }
        }

        $flash      = getFlashMessage();
        $activePage = 'student_info';
        require __DIR__ . '/../views/student_info.php';
    }

    /**
     * SDD 1.4.1 & 3.5.4: Display Student's own profile information.
     */
    public function showMyProfile()
    {
        requireRole(['Student']);

        $studentProfile = $this->studentModel->findByUserId($_SESSION['user_id']);
        $flash          = getFlashMessage();
        $activePage     = 'my_profile';
        require __DIR__ . '/../views/my_profile.php';
    }

    /**
     * SDD 3.5.2: Render Admin Dashboard with overview counts and recent registrations.
     */
    public function showAdminDashboard()
    {
        requireRole(['Admin']);

        $attendanceModel = new Attendance($this->conn);
        $gradeModel      = new Grade($this->conn);

        $totalStudents       = $this->studentModel->countAll();
        $totalTeachers       = $this->teacherModel->countAll();
        $totalPrograms       = $this->academicModel->countPrograms();
        $totalSubjects       = $this->academicModel->countSubjects();
        $recentCount         = $this->userModel->countRecentRegistrations(30);
        $recentRegistrations = $this->userModel->getRecentRegistrations(5);
        $attendanceOverview  = $attendanceModel->getOverallSummary(0);
        $gradeOverview       = $gradeModel->getPerformanceOverview(0);
        $recentAttendance    = $attendanceModel->getRecentActivity(5, 0);
        $recentGrades        = $gradeModel->getRecentGrades(5, 0);
        $flash               = getFlashMessage();
        $activePage          = 'admin_dashboard';

        require __DIR__ . '/../views/admin_dashboard.php';
    }

    /**
     * SDD 3.5.3: Render Teacher Dashboard with Class-wise & Overall assigned views.
     */
    public function showTeacherDashboard()
    {
        requireRole(['Teacher']);

        $attendanceModel = new Attendance($this->conn);
        $gradeModel      = new Grade($this->conn);
        $teacherProfile  = $this->teacherModel->findByUserId($_SESSION['user_id']);
        $teacherId       = $teacherProfile ? (int) $teacherProfile['teacher_id'] : 0;

        $viewMode = ($_GET['view'] ?? 'class') === 'overall' ? 'overall' : 'class';

        $teacherAssignments = ($teacherId > 0) ? $this->academicModel->getTeacherAssignments($teacherId) : [];
        $assignedPrograms   = ($teacherId > 0) ? $this->academicModel->getTeacherAssignedPrograms($teacherId) : [];

        $uniqueClasses  = [];
        $uniqueSubjects = [];
        foreach ($teacherAssignments as $ta) {
            $classKey = $ta['program_id'] . '-' . $ta['semester_id'] . '-' . $ta['section_id'];
            $uniqueClasses[$classKey] = true;
            $uniqueSubjects[(int) $ta['subject_id']] = true;
        }
        $assignedClassesCount  = count($uniqueClasses);
        $assignedSubjectsCount = count($uniqueSubjects);

        $selectedProgramId  = (int) ($_GET['program_id'] ?? 0);
        $selectedSemesterId = (int) ($_GET['semester_id'] ?? 0);
        $selectedSectionId  = (int) ($_GET['section_id'] ?? 0);
        $selectedSubjectId  = (int) ($_GET['subject_id'] ?? 0);

        if ($viewMode === 'class' && ($selectedProgramId > 0 || $selectedSemesterId > 0 || $selectedSectionId > 0)) {
            if ($selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0) {
                if (!$this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId, $selectedSubjectId)) {
                    setFlashMessage('error', 'Access denied: you are not assigned to the requested class or subject.');
                    header('Location: index.php?page=teacher_dashboard');
                    exit;
                }
            }
        }

        // Auto-select first assigned class in Class-wise view if none selected yet
        if ($viewMode === 'class' && $selectedProgramId === 0 && !empty($teacherAssignments)) {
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

        $allAssignedStudents   = ($teacherId > 0) ? $this->studentModel->getStudentsForTeacher($teacherId) : [];
        $totalAssignedStudents = count($allAssignedStudents);

        $assignedStudents = [];
        if ($viewMode === 'overall' && $teacherId > 0) {
            $assignedStudents = $allAssignedStudents;
        } elseif ($viewMode === 'class' && $selectedProgramId > 0 && $selectedSemesterId > 0 && $selectedSectionId > 0) {
            if ($this->academicModel->teacherHasClassAccess($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId)) {
                $assignedStudents = $this->studentModel->getStudentsForTeacher($teacherId, $selectedProgramId, $selectedSemesterId, $selectedSectionId);
            }
        }

        $todayDate            = date('j M Y');
        $todayAttendance      = ($teacherId > 0) ? $attendanceModel->getTodayAttendance(date('Y-m-d'), $teacherId) : [];
        $attendanceOverview   = ($teacherId > 0) ? $attendanceModel->getOverallSummary($teacherId) : ['present' => 0, 'absent' => 0, 'total' => 0, 'rate' => 0.0];
        $gradeOverview        = ($teacherId > 0) ? $gradeModel->getPerformanceOverview($teacherId) : ['total' => 0, 'average' => 0.0, 'highest' => 0, 'lowest' => 0, 'excellent' => 0, 'good' => 0, 'satisfactory' => 0, 'needs_support' => 0];
        $recentAssignedGrades = ($teacherId > 0) ? $gradeModel->getRecentGrades(5, $teacherId) : [];
        $flash                = getFlashMessage();
        $activePage           = 'teacher_dashboard';

        require __DIR__ . '/../views/teacher_dashboard.php';
    }

    /**
     * FR006 / SDD 3.5.4: Render Student Dashboard with attendance summary, personal info, and recent grades.
     */
    public function showStudentDashboard()
    {
        requireRole(['Student']);

        $attendanceModel = new Attendance($this->conn);
        $gradeModel      = new Grade($this->conn);

        $studentProfile          = $this->studentModel->findByUserId($_SESSION['user_id']);
        $attendanceSummary       = ['present' => 0, 'absent' => 0];
        $recentGrades            = [];
        $allGrades               = [];
        $recentAttendanceHistory = [];
        $averageMarks            = 0.0;

        if ($studentProfile) {
            $attendanceSummary       = $attendanceModel->getSummaryByStudentId($studentProfile['student_id']);
            $recentGrades            = $gradeModel->getRecentByStudentId($studentProfile['student_id'], 5);
            $allGrades               = $gradeModel->getAllByStudentId($studentProfile['student_id']);
            $recentAttendanceHistory = array_slice($attendanceModel->getHistoryByStudentId($studentProfile['student_id']), 0, 5);

            if (!empty($allGrades)) {
                $totalMarks = 0;
                foreach ($allGrades as $g) {
                    $totalMarks += (int) $g['marks'];
                }
                $averageMarks = round($totalMarks / count($allGrades), 1);
            }
        }

        $flash      = getFlashMessage();
        $activePage = 'student_dashboard';

        require __DIR__ . '/../views/student_dashboard.php';
    }
}
