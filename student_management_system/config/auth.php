<?php
/**
 * Session, CSRF, and Role-Based Access Control Helpers
 * Student Management System
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or retrieve the current session CSRF token.
 */
function getCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF token field inside POST forms.
 */
function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . escape(getCsrfToken()) . '">';
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCsrfToken()
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';
    return ($expected !== '' && hash_equals($expected, (string) $submitted));
}

/**
 * Safely escape output for HTML rendering (prevents XSS).
 */
function escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Check whether a user is currently authenticated.
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Require authentication before accessing a protected page.
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please log in to continue.');
        header('Location: index.php?page=login');
        exit;
    }
}

/**
 * Enforce role-based access control (Admin, Teacher, or Student).
 *
 * @param array $allowedRoles
 */
function requireRole($allowedRoles)
{
    requireLogin();

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        setFlashMessage('error', 'Access denied for your account role.');
        redirectToDashboard($_SESSION['role']);
        exit;
    }
}

/**
 * Redirect an authenticated user to their role-specific dashboard.
 */
function redirectToDashboard($role)
{
    switch ($role) {
        case 'Admin':
            header('Location: index.php?page=admin_dashboard');
            break;
        case 'Teacher':
            header('Location: index.php?page=teacher_dashboard');
            break;
        case 'Student':
            header('Location: index.php?page=student_dashboard');
            break;
        default:
            header('Location: index.php?page=login');
            break;
    }
    exit;
}

/**
 * Store a one-time flash message in session.
 */
function setFlashMessage($type, $message)
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message, if any.
 */
function getFlashMessage()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Build two-letter initials from a user's full name for the top-bar avatar.
 */
function getInitials($fullName)
{
    $parts = preg_split('/\s+/', trim((string) $fullName));
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr((string) $fullName, 0, 2));
}

/**
 * Validate a YYYY-MM-DD date string; returns the trimmed date or an empty string.
 */
function sanitizeDateParam($value)
{
    $trimmed = trim((string) $value);
    if ($trimmed === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $trimmed);
    if ($dt && $dt->format('Y-m-d') === $trimmed) {
        return $trimmed;
    }
    return '';
}
