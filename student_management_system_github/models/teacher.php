<?php
/**
 * Teacher Model (SDD 1.2 & 2.1.3)
 * Handles database operations for the teachers table.
 */

class Teacher
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Count total registered teachers.
     */
    public function countAll()
    {
        $stmt = $this->conn->query('SELECT COUNT(*) AS total FROM teachers');
        $row = $stmt->fetch();
        return $row ? (int) $row['total'] : 0;
    }

    /**
     * Get a teacher's profile and user details using their user_id.
     */
    public function findByUserId($userId)
    {
        $sql = 'SELECT t.teacher_id, t.user_id, t.subject, t.department, t.joining_date,
                       u.full_name, u.email, u.phone, u.address, u.created_at
                FROM teachers t
                INNER JOIN users u ON t.user_id = u.user_id
                WHERE t.user_id = :user_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Retrieve all teachers joined with their user account details and related record counts.
     */
    public function getAllWithUserInfo()
    {
        $sql = 'SELECT t.teacher_id, t.subject, t.department, t.joining_date,
                       u.user_id, u.full_name, u.email, u.phone, u.address,
                       (SELECT COUNT(*) FROM attendance a WHERE a.teacher_id = t.teacher_id) AS attendance_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.teacher_id = t.teacher_id) AS grades_count
                FROM teachers t
                INNER JOIN users u ON t.user_id = u.user_id
                ORDER BY u.full_name ASC';
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get a teacher's profile and user details using their teacher_id.
     */
    public function findByTeacherId($teacherId)
    {
        $sql = 'SELECT t.teacher_id, t.user_id, t.subject, t.department, t.joining_date,
                       u.full_name, u.email, u.phone, u.address, u.created_at
                FROM teachers t
                INNER JOIN users u ON t.user_id = u.user_id
                WHERE t.teacher_id = :teacher_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':teacher_id' => (int) $teacherId]);
        return $stmt->fetch();
    }

    /**
     * Retrieve distinct subjects taught for filter dropdowns.
     */
    public function getDistinctSubjects()
    {
        $stmt = $this->conn->query('SELECT DISTINCT subject FROM teachers ORDER BY subject ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Admin Teacher List: filter teachers by name/email and optional subject.
     */
    public function filterTeachers($searchQuery = '', $subjectFilter = '')
    {
        $sql = 'SELECT t.teacher_id, t.subject, t.department, t.joining_date,
                       u.user_id, u.full_name, u.email, u.phone, u.address,
                       (SELECT COUNT(*) FROM attendance a WHERE a.teacher_id = t.teacher_id) AS attendance_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.teacher_id = t.teacher_id) AS grades_count
                FROM teachers t
                INNER JOIN users u ON t.user_id = u.user_id';

        $conditions = [];
        $params     = [];
        $trimmed    = trim((string) $searchQuery);

        if ($trimmed !== '') {
            $conditions[]          = '(u.full_name LIKE :name_like OR u.email LIKE :email_like)';
            $params[':name_like']  = '%' . $trimmed . '%';
            $params[':email_like'] = '%' . $trimmed . '%';
        }

        $trimmedSubject = trim((string) $subjectFilter);
        if ($trimmedSubject !== '') {
            $conditions[]       = 't.subject = :subject';
            $params[':subject'] = $trimmedSubject;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY u.full_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
