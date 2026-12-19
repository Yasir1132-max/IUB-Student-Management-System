<?php
/**
 * User Model (SDD 1.2 & 2.1.1)
 * Handles database operations for the users table.
 */

class User
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Find a user record by email address for authentication.
     */
    public function findByEmail($email)
    {
        $sql = 'SELECT user_id, full_name, email, password, role, phone, address, created_at
                FROM users
                WHERE email = :email
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    /**
     * Find a user record by primary key (excluding password hash).
     */
    public function findById($userId)
    {
        $sql = 'SELECT user_id, full_name, email, role, phone, address, created_at
                FROM users
                WHERE user_id = :user_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Retrieve the most recent Student and Teacher registrations for Admin Dashboard.
     */
    public function getRecentRegistrations($limit = 5)
    {
        $sql = "SELECT user_id, full_name, role, created_at
                FROM users
                WHERE role IN ('Student', 'Teacher')
                ORDER BY created_at DESC, user_id DESC
                LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count Student and Teacher registrations within the last N days.
     */
    public function countRecentRegistrations($days = 30)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM users
                WHERE role IN ('Student', 'Teacher')
                  AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':days', (int) $days, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ? (int) $row['total'] : 0;
    }

    /**
     * Check if an email address is already registered.
     */
    public function emailExists($email)
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * FR001: Create a new user and its linked Student or Teacher record in an ACID transaction.
     */
    public function createUserWithRole(array $userData, array $roleData)
    {
        try {
            $this->conn->beginTransaction();

            $userSql = 'INSERT INTO users (full_name, email, password, role, phone, address)
                        VALUES (:full_name, :email, :password, :role, :phone, :address)';
            $userStmt = $this->conn->prepare($userSql);
            $userStmt->execute([
                ':full_name' => $userData['full_name'],
                ':email'     => $userData['email'],
                ':password'  => password_hash($userData['password'], PASSWORD_DEFAULT),
                ':role'      => $userData['role'],
                ':phone'     => $userData['phone'],
                ':address'   => $userData['address'],
            ]);

            $userId = (int) $this->conn->lastInsertId();

            if ($userData['role'] === 'Student') {
                $studentSql = 'INSERT INTO students (user_id, program_id, semester_id, section_id, roll_number, class, enrollment_date)
                               VALUES (:user_id, :program_id, :semester_id, :section_id, :roll_number, :class, :enrollment_date)';
                $studentStmt = $this->conn->prepare($studentSql);
                $studentStmt->execute([
                    ':user_id'         => $userId,
                    ':program_id'      => !empty($roleData['program_id']) ? (int) $roleData['program_id'] : null,
                    ':semester_id'     => !empty($roleData['semester_id']) ? (int) $roleData['semester_id'] : null,
                    ':section_id'      => !empty($roleData['section_id']) ? (int) $roleData['section_id'] : null,
                    ':roll_number'     => ($roleData['roll_number'] ?? '') !== '' ? trim($roleData['roll_number']) : null,
                    ':class'           => $roleData['class'],
                    ':enrollment_date' => $roleData['enrollment_date'],
                ]);
            } elseif ($userData['role'] === 'Teacher') {
                $teacherSql = 'INSERT INTO teachers (user_id, subject, department, joining_date)
                               VALUES (:user_id, :subject, :department, :joining_date)';
                $teacherStmt = $this->conn->prepare($teacherSql);
                $teacherStmt->execute([
                    ':user_id'      => $userId,
                    ':subject'      => $roleData['subject'],
                    ':department'   => $roleData['department'],
                    ':joining_date' => $roleData['joining_date'],
                ]);
            }

            $this->conn->commit();
            return $userId;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Check if an email address is already used by a different user account.
     */
    public function emailExistsForOtherUser($email, $excludeUserId)
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email AND user_id != :user_id LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':email'   => $email,
            ':user_id' => (int) $excludeUserId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Update a Student's user and student profile records inside an ACID transaction.
     */
    public function updateStudentAccount($userId, array $userData, array $studentData)
    {
        try {
            $this->conn->beginTransaction();

            if (!empty($userData['password'])) {
                $userSql = 'UPDATE users
                            SET full_name = :full_name, email = :email, password = :password,
                                phone = :phone, address = :address
                            WHERE user_id = :user_id AND role = \'Student\'';
                $userParams = [
                    ':full_name' => $userData['full_name'],
                    ':email'     => $userData['email'],
                    ':password'  => password_hash($userData['password'], PASSWORD_DEFAULT),
                    ':phone'     => $userData['phone'],
                    ':address'   => $userData['address'],
                    ':user_id'   => (int) $userId,
                ];
            } else {
                $userSql = 'UPDATE users
                            SET full_name = :full_name, email = :email,
                                phone = :phone, address = :address
                            WHERE user_id = :user_id AND role = \'Student\'';
                $userParams = [
                    ':full_name' => $userData['full_name'],
                    ':email'     => $userData['email'],
                    ':phone'     => $userData['phone'],
                    ':address'   => $userData['address'],
                    ':user_id'   => (int) $userId,
                ];
            }

            $userStmt = $this->conn->prepare($userSql);
            $userStmt->execute($userParams);

            $studentSql = 'UPDATE students
                           SET program_id = :program_id,
                               semester_id = :semester_id,
                               section_id = :section_id,
                               roll_number = :roll_number,
                               class = :class,
                               enrollment_date = :enrollment_date
                           WHERE user_id = :user_id';
            $studentStmt = $this->conn->prepare($studentSql);
            $studentStmt->execute([
                ':program_id'      => !empty($studentData['program_id']) ? (int) $studentData['program_id'] : null,
                ':semester_id'     => !empty($studentData['semester_id']) ? (int) $studentData['semester_id'] : null,
                ':section_id'      => !empty($studentData['section_id']) ? (int) $studentData['section_id'] : null,
                ':roll_number'     => ($studentData['roll_number'] ?? '') !== '' ? trim($studentData['roll_number']) : null,
                ':class'           => $studentData['class'],
                ':enrollment_date' => $studentData['enrollment_date'],
                ':user_id'         => (int) $userId,
            ]);

            $this->conn->commit();
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update a Teacher's user and teacher profile records inside an ACID transaction.
     */
    public function updateTeacherAccount($userId, array $userData, array $teacherData)
    {
        try {
            $this->conn->beginTransaction();

            if (!empty($userData['password'])) {
                $userSql = 'UPDATE users
                            SET full_name = :full_name, email = :email, password = :password,
                                phone = :phone, address = :address
                            WHERE user_id = :user_id AND role = \'Teacher\'';
                $userParams = [
                    ':full_name' => $userData['full_name'],
                    ':email'     => $userData['email'],
                    ':password'  => password_hash($userData['password'], PASSWORD_DEFAULT),
                    ':phone'     => $userData['phone'],
                    ':address'   => $userData['address'],
                    ':user_id'   => (int) $userId,
                ];
            } else {
                $userSql = 'UPDATE users
                            SET full_name = :full_name, email = :email,
                                phone = :phone, address = :address
                            WHERE user_id = :user_id AND role = \'Teacher\'';
                $userParams = [
                    ':full_name' => $userData['full_name'],
                    ':email'     => $userData['email'],
                    ':phone'     => $userData['phone'],
                    ':address'   => $userData['address'],
                    ':user_id'   => (int) $userId,
                ];
            }

            $userStmt = $this->conn->prepare($userSql);
            $userStmt->execute($userParams);

            $teacherSql = 'UPDATE teachers
                           SET department = :department
                           WHERE user_id = :user_id';
            $teacherStmt = $this->conn->prepare($teacherSql);
            $teacherStmt->execute([
                ':department'   => $teacherData['department'],
                ':user_id'      => (int) $userId,
            ]);

            $this->conn->commit();
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Check foreign-key linked attendance and grade counts before deleting a user.
     */
    public function getRelatedRecordCounts($userId, $role)
    {
        if ($role === 'Student') {
            $sql = 'SELECT
                        (SELECT COUNT(*) FROM attendance a INNER JOIN students s ON a.student_id = s.student_id WHERE s.user_id = :uid1) AS attendance_count,
                        (SELECT COUNT(*) FROM grades g INNER JOIN students s ON g.student_id = s.student_id WHERE s.user_id = :uid2) AS grades_count';
        } elseif ($role === 'Teacher') {
            $sql = 'SELECT
                        (SELECT COUNT(*) FROM attendance a INNER JOIN teachers t ON a.teacher_id = t.teacher_id WHERE t.user_id = :uid1) AS attendance_count,
                        (SELECT COUNT(*) FROM grades g INNER JOIN teachers t ON g.teacher_id = t.teacher_id WHERE t.user_id = :uid2) AS grades_count';
        } else {
            return ['attendance' => 0, 'grades' => 0];
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':uid1' => (int) $userId,
            ':uid2' => (int) $userId,
        ]);
        $row = $stmt->fetch();

        return [
            'attendance' => $row ? (int) $row['attendance_count'] : 0,
            'grades'     => $row ? (int) $row['grades_count'] : 0,
        ];
    }

    /**
     * Delete a Student or Teacher user account inside a transaction.
     * Foreign keys with ON DELETE CASCADE remove linked student/teacher, attendance, and grade rows.
     */
    public function deleteUserById($userId)
    {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                "DELETE FROM users WHERE user_id = :user_id AND role IN ('Student', 'Teacher')"
            );
            $stmt->execute([':user_id' => (int) $userId]);
            $deleted = $stmt->rowCount() > 0;

            $this->conn->commit();
            return $deleted;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
