<?php
/**
 * Student Model (SDD 1.2 & 2.1.2)
 * Handles database operations for the students table.
 */

class Student
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Reusable SELECT columns including joined Program, Semester, and Section names.
     */
    private function baseSelectColumns()
    {
        return 's.student_id, s.user_id, s.program_id, s.semester_id, s.section_id, s.roll_number,
                s.class, s.enrollment_date,
                u.full_name, u.email, u.phone, u.address, u.created_at,
                p.program_name, p.program_code,
                sem.semester_name, sem.semester_number,
                sec.section_name';
    }

    /**
     * Reusable JOINs to users, programs, semesters, and sections.
     */
    private function baseFromJoins()
    {
        return 'FROM students s
                INNER JOIN users u ON s.user_id = u.user_id
                LEFT JOIN programs p ON s.program_id = p.program_id
                LEFT JOIN semesters sem ON s.semester_id = sem.semester_id
                LEFT JOIN sections sec ON s.section_id = sec.section_id';
    }

    /**
     * Natural ascending Roll Number ORDER BY expression.
     */
    private function rollOrderBy()
    {
        return "CASE WHEN s.roll_number IS NULL OR s.roll_number = '' THEN 1 ELSE 0 END ASC,
                (s.roll_number REGEXP '^[0-9]+$') DESC,
                CAST(s.roll_number AS UNSIGNED) ASC,
                s.roll_number ASC,
                u.full_name ASC";
    }

    /**
     * Count total registered students.
     */
    public function countAll()
    {
        $stmt = $this->conn->query('SELECT COUNT(*) AS total FROM students');
        $row  = $stmt->fetch();
        return $row ? (int) $row['total'] : 0;
    }

    /**
     * Get a student's profile and academic details using their user_id.
     */
    public function findByUserId($userId)
    {
        $sql = 'SELECT ' . $this->baseSelectColumns() . ' ' . $this->baseFromJoins() . '
                WHERE s.user_id = :user_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':user_id' => (int) $userId]);
        return $stmt->fetch();
    }

    /**
     * Get a student's profile and academic details using their student_id.
     */
    public function findByStudentId($studentId)
    {
        $sql = 'SELECT ' . $this->baseSelectColumns() . ' ' . $this->baseFromJoins() . '
                WHERE s.student_id = :student_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':student_id' => (int) $studentId]);
        return $stmt->fetch();
    }

    /**
     * Retrieve all students joined with user and academic info, sorted by Roll Number.
     */
    public function getAllWithUserInfo()
    {
        $sql = 'SELECT ' . $this->baseSelectColumns() . ',
                       (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.student_id) AS attendance_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id) AS grades_count
                ' . $this->baseFromJoins() . '
                ORDER BY p.program_name ASC, sem.semester_number ASC, sec.section_name ASC, ' . $this->rollOrderBy();
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Parse a numeric student ID from plain digits ("1") or formatted code ("STU-0001").
     */
    public static function parseSearchId($query)
    {
        $trimmed = trim((string) $query);
        if (ctype_digit($trimmed)) {
            return (int) $trimmed;
        }
        if (preg_match('/^STU-0*(\d+)$/i', $trimmed, $matches)) {
            return (int) $matches[1];
        }
        return null;
    }

    /**
     * Check whether a Roll Number already exists in a given academic class (Program + Semester + Section).
     */
    public function rollNumberExistsInClass($programId, $semesterId, $sectionId, $rollNumber, $excludeStudentId = 0)
    {
        $sql = 'SELECT 1 FROM students
                WHERE program_id = :pid
                  AND semester_id = :semid
                  AND section_id = :secid
                  AND LOWER(roll_number) = LOWER(:roll)
                  AND student_id != :exclude_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':pid'        => (int) $programId,
            ':semid'      => (int) $semesterId,
            ':secid'      => (int) $sectionId,
            ':roll'       => trim((string) $rollNumber),
            ':exclude_id' => (int) $excludeStudentId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Retrieve distinct class labels (legacy + formatted) for filter dropdowns.
     */
    public function getDistinctClasses()
    {
        $stmt = $this->conn->query("SELECT DISTINCT class FROM students WHERE class != '' ORDER BY class ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Admin Student List: filter students by name/student ID/roll number, program, semester, section, or legacy class.
     */
    public function filterStudents($searchQuery = '', $classFilter = '', $programId = 0, $semesterId = 0, $sectionId = 0)
    {
        $sql = 'SELECT ' . $this->baseSelectColumns() . ',
                       (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.student_id) AS attendance_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.student_id = s.student_id) AS grades_count
                ' . $this->baseFromJoins();

        $conditions = [];
        $params     = [];
        $trimmed    = trim((string) $searchQuery);

        if ($trimmed !== '') {
            $numericId = self::parseSearchId($trimmed);
            if ($numericId !== null) {
                $conditions[]          = '(s.student_id = :student_id OR u.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':student_id'] = $numericId;
                $params[':name_like']  = '%' . $trimmed . '%';
                $params[':roll_like']  = '%' . $trimmed . '%';
            } else {
                $conditions[]         = '(u.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':name_like'] = '%' . $trimmed . '%';
                $params[':roll_like'] = '%' . $trimmed . '%';
            }
        }

        if (trim((string) $classFilter) !== '') {
            $conditions[]     = 's.class = :class';
            $params[':class'] = trim((string) $classFilter);
        }
        if ((int) $programId > 0) {
            $conditions[]          = 's.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        if ((int) $semesterId > 0) {
            $conditions[]           = 's.semester_id = :semester_id';
            $params[':semester_id'] = (int) $semesterId;
        }
        if ((int) $sectionId > 0) {
            $conditions[]          = 's.section_id = :section_id';
            $params[':section_id'] = (int) $sectionId;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY p.program_name ASC, sem.semester_number ASC, sec.section_name ASC, ' . $this->rollOrderBy();
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * FR005: Search students by full name, student ID, or roll number (Admin use).
     */
    public function searchByNameOrId($query, $classFilter = '')
    {
        return $this->filterStudents($query, $classFilter);
    }

    /**
     * Get students belonging to a specific Program + Semester + Section sorted by Roll Number ascending.
     */
    public function getStudentsByClass($programId, $semesterId, $sectionId)
    {
        $sql = 'SELECT ' . $this->baseSelectColumns() . ' ' . $this->baseFromJoins() . '
                WHERE s.program_id = :pid AND s.semester_id = :semid AND s.section_id = :secid
                ORDER BY ' . $this->rollOrderBy();
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Teacher-scoped student query: returns ONLY students in classes assigned to $teacherId,
     * optionally filtered by a selected class and search query, sorted by ascending Roll Number.
     */
    public function getStudentsForTeacher($teacherId, $programId = 0, $semesterId = 0, $sectionId = 0, $searchQuery = '')
    {
        $sql = 'SELECT DISTINCT ' . $this->baseSelectColumns() . '
                ' . $this->baseFromJoins() . '
                INNER JOIN teacher_assignments ta
                    ON s.program_id = ta.program_id
                   AND s.semester_id = ta.semester_id
                   AND s.section_id = ta.section_id
                WHERE ta.teacher_id = :teacher_id';

        $params = [':teacher_id' => (int) $teacherId];

        if ((int) $programId > 0) {
            $sql .= ' AND s.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        if ((int) $semesterId > 0) {
            $sql .= ' AND s.semester_id = :semester_id';
            $params[':semester_id'] = (int) $semesterId;
        }
        if ((int) $sectionId > 0) {
            $sql .= ' AND s.section_id = :section_id';
            $params[':section_id'] = (int) $sectionId;
        }

        $trimmed = trim((string) $searchQuery);
        if ($trimmed !== '') {
            $numericId = self::parseSearchId($trimmed);
            if ($numericId !== null) {
                $sql .= ' AND (s.student_id = :student_id OR u.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':student_id'] = $numericId;
                $params[':name_like']  = '%' . $trimmed . '%';
                $params[':roll_like']  = '%' . $trimmed . '%';
            } else {
                $sql .= ' AND (u.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':name_like'] = '%' . $trimmed . '%';
                $params[':roll_like'] = '%' . $trimmed . '%';
            }
        }

        $sql .= ' ORDER BY p.program_name ASC, sem.semester_number ASC, sec.section_name ASC, ' . $this->rollOrderBy();
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
