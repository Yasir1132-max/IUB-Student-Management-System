<?php
/**
 * Database Configuration and PDO Connection Class
 * Student Management System
 * Follows SDD Section 1.7 naming conventions (UPPER_CASE constants, PascalCase class).
 */

// Read private process/Apache environment settings, with standard local XAMPP defaults.
$smsEnvironment = static function ($name, $default = '') {
    $value = getenv($name);
    if ($value === false && isset($_SERVER[$name])) {
        $value = $_SERVER[$name];
    }
    return ($value === false || $value === '') ? $default : (string) $value;
};
define('DB_HOST', $smsEnvironment('SMS_DB_HOST', 'localhost'));
define('DB_NAME', $smsEnvironment('SMS_DB_NAME', 'student_management_system'));
define('DB_USER', $smsEnvironment('SMS_DB_USER'));
define('DB_PASS', $smsEnvironment('SMS_DB_PASS'));
define('DB_CHARSET', 'utf8mb4');

class Database
{
    /** @var PDO|null */
    private $conn = null;

    /**
     * Establish and return a PDO MySQL connection.
     *
     * @return PDO
     */
    public function getConnection()
    {
        if ($this->conn !== null) {
            return $this->conn;
        }

        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(
                '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:8px;color:#991b1b;">'
                . '<h2 style="margin-top:0;">Database Connection Error</h2>'
                . '<p>Could not connect to the MySQL database <strong>' . htmlspecialchars(DB_NAME) . '</strong>.</p>'
                . '<p>Please ensure XAMPP Apache and MySQL are running, the database schema is imported, and the private <code>SMS_DB_HOST</code>, <code>SMS_DB_NAME</code>, <code>SMS_DB_USER</code>, and <code>SMS_DB_PASS</code> environment values are configured.</p>'
                . '</div>'
            );
        }

        return $this->conn;
    }
}
