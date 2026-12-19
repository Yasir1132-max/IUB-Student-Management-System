<?php
/**
 * Create the first administrator only when the database has no accounts.
 * Credentials are supplied by the server environment and are never stored here.
 * Returns true when setup is complete, false when credentials are missing/invalid.
 */
function seedInitialData(PDO $conn)
{
    $count = (int) $conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return true;
    }

    $environmentValue = static function ($name) {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $value = $_SERVER[$name] ?? '';
        }
        return is_string($value) ? trim($value) : '';
    };

    $name = $environmentValue('SMS_ADMIN_NAME');
    $email = $environmentValue('SMS_ADMIN_EMAIL');
    $password = getenv('SMS_ADMIN_PASSWORD');
    if (($password === false || $password === '') && isset($_SERVER['SMS_ADMIN_PASSWORD'])) {
        $password = (string) $_SERVER['SMS_ADMIN_PASSWORD'];
    }
    $password = is_string($password) ? $password : '';

    if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 150 || strlen($password) < 12) {
        if (function_exists('setFlashMessage')) {
            setFlashMessage('error', 'No administrator account exists. Configure SMS_ADMIN_NAME, SMS_ADMIN_EMAIL, and a password of at least 12 characters in the private server environment, then reload.');
        }
        return false;
    }

    try {
        $conn->beginTransaction();
        // Recheck after acquiring the transaction to make repeated startup safe.
        if ((int) $conn->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
            $conn->commit();
            return true;
        }
        $stmt = $conn->prepare(
            'INSERT INTO users (full_name, email, password, role, phone, address)
             VALUES (:full_name, :email, :password, \'Admin\', \'00000000000\', \'\')'
        );
        $stmt->execute([
            ':full_name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $conn->commit();
        return true;
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        // A concurrent first request may have inserted the administrator.
        if ((int) $conn->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
            return true;
        }
        error_log('Initial administrator setup failed: ' . $e->getMessage());
        return false;
    }
}
