<?php
/**
 * Application Entry Point and MVC Router
 * Student Management System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/seed_data.php';
require_once __DIR__ . '/controllers/user_controller.php';
require_once __DIR__ . '/controllers/attendance_controller.php';
require_once __DIR__ . '/controllers/grade_controller.php';
require_once __DIR__ . '/controllers/academic_controller.php';

$database = new Database();
$db       = $database->getConnection();

// Create the initial Admin from private environment settings when users is empty.
seedInitialData($db);

$userController       = new UserController($db);
$attendanceController = new AttendanceController($db);
$gradeController      = new GradeController($db);
$academicController   = new AcademicController($db);

$page = $_GET['page'] ?? (isLoggedIn() ? strtolower($_SESSION['role']) . '_dashboard' : 'login');

switch ($page) {
    case 'login':
        $userController->loginUser();
        break;

    case 'logout':
        $userController->logoutUser();
        break;

    // Role Dashboards
    case 'admin_dashboard':
        $userController->showAdminDashboard();
        break;

    case 'teacher_dashboard':
        $userController->showTeacherDashboard();
        break;

    case 'student_dashboard':
        $userController->showStudentDashboard();
        break;

    // Admin Routes (FR001 & SDD 3.5.2)
    case 'register_user':
        $userController->registerUser();
        break;

    case 'student_list':
        $userController->showStudentList();
        break;

    case 'edit_student':
        $userController->editStudent();
        break;

    case 'teacher_list':
        $userController->showTeacherList();
        break;

    case 'edit_teacher':
        $userController->editTeacher();
        break;

    case 'delete_user':
        $userController->deleteUser();
        break;

    // Academic Structure & Teacher Assignments (Admin)
    case 'academic_management':
        $academicController->manageAcademic();
        break;

    case 'teacher_assignments':
        $academicController->manageTeacherAssignments();
        break;

    case 'academic_options':
        $academicController->getAcademicOptionsJson();
        break;

    // Teacher Routes (FR003, FR004, FR005)
    case 'mark_attendance':
        $attendanceController->markAttendance();
        break;

    case 'update_attendance':
        $attendanceController->updateAttendance();
        break;

    case 'delete_attendance':
        $attendanceController->deleteAttendance();
        break;

    case 'add_grades':
        $gradeController->addGrade();
        break;

    case 'update_grade':
        $gradeController->updateGrade();
        break;

    case 'delete_grade':
        $gradeController->deleteGrade();
        break;

    case 'student_info':
        $userController->showStudentInfo();
        break;

    // Student Routes (FR006, FR007, FR008)
    case 'my_attendance':
        $attendanceController->viewAttendance();
        break;

    case 'my_grades':
        $gradeController->viewGrades();
        break;

    case 'my_profile':
        $userController->showMyProfile();
        break;

    default:
        if (isLoggedIn()) {
            redirectToDashboard($_SESSION['role']);
        } else {
            $userController->loginUser();
        }
        break;
}
