<?php
/**
 * Attendance Model (SDD 1.2 & 2.1.4)
 * Handles database operations for the attendance table.
 */

class Attendance
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Get today's attendance records for the Teacher Dashboard (scoped to teacher's assigned classes).
     */
    public function getTodayAttendance($date = null, $teacherId = 0, $sectionId = 0, $subjectId = 0)
    {
        $targetDate = $date ?: date('Y-m-d');
        $sql = 'SELECT DISTINCT a.attendance_id, a.date, a.status,
                       s.student_id, s.roll_number, s.class, u.full_name AS student_name,
                       p.program_name, sem.semester_name, sec.section_name
                FROM attendance a
                INNER JOIN students s ON a.student_id = s.student_id
                INNER JOIN users u ON s.user_id = u.user_id
                LEFT JOIN programs p ON s.program_id = p.program_id
                LEFT JOIN semesters sem ON s.semester_id = sem.semester_id
                LEFT JOIN sections sec ON s.section_id = sec.section_id';

        $params = [':date' => $targetDate];
        if ((int) $teacherId > 0) {
            $sql .= ' INNER JOIN teacher_assignments ta
                          ON ta.program_id = sec.program_id
                         AND ta.semester_id = sec.semester_id
                         AND ta.section_id = a.section_id
                         AND ta.subject_id = a.subject_id
                      WHERE a.date = :date AND ta.teacher_id = :teacher_id';
            $params[':teacher_id'] = (int) $teacherId;
            if ((int) $sectionId > 0) {
                $sql .= ' AND a.section_id = :section_id';
                $params[':section_id'] = (int) $sectionId;
            }
            if ((int) $subjectId > 0) {
                $sql .= ' AND a.subject_id = :subject_id';
                $params[':subject_id'] = (int) $subjectId;
            }
        } else {
            $sql .= ' WHERE a.date = :date';
        }

        $sql .= " ORDER BY CASE WHEN s.roll_number IS NULL OR s.roll_number = '' THEN 1 ELSE 0 END ASC,
                           CAST(s.roll_number AS UNSIGNED) ASC, s.roll_number ASC, u.full_name ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get Present and Absent totals for a specific student (Student Dashboard).
     */
    public function getSummaryByStudentId($studentId)
    {
        $sql = "SELECT
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count
                FROM attendance
                WHERE student_id = :student_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':student_id' => (int) $studentId]);
        $row = $stmt->fetch();

        return [
            'present' => ($row && $row['present_count'] !== null) ? (int) $row['present_count'] : 0,
            'absent'  => ($row && $row['absent_count'] !== null) ? (int) $row['absent_count'] : 0,
        ];
    }

    /**
     * FR003: Save daily attendance for multiple students inside an ACID transaction.
     * Updates only the same student's attendance for this section, subject, and date.
     */
    public function saveDailyAttendance($teacherId, $date, array $studentStatuses, $sectionId, $subjectId)
    {
        try {
            $this->conn->beginTransaction();

            $secVal = (int) $sectionId;
            $subVal = (int) $subjectId;
            if ($secVal <= 0 || $subVal <= 0) {
                throw new InvalidArgumentException('A valid section and subject are required to save attendance.');
            }

            $saveStmt = $this->conn->prepare(
                'INSERT INTO attendance (student_id, teacher_id, section_id, subject_id, date, status)
                 VALUES (:student_id, :teacher_id, :section_id, :subject_id, :date, :status)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), teacher_id = VALUES(teacher_id)'
            );

            foreach ($studentStatuses as $studentId => $status) {
                if (!ctype_digit((string) $studentId) || (int) $studentId <= 0) {
                    continue;
                }
                if (!in_array($status, ['Present', 'Absent'], true)) {
                    continue;
                }

                $saveStmt->execute([
                    ':student_id' => (int) $studentId,
                    ':teacher_id' => (int) $teacherId,
                    ':section_id' => $secVal,
                    ':subject_id' => $subVal,
                    ':date'       => $date,
                    ':status'     => $status,
                ]);
            }

            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * SDD 1.4.2: Retrieve attendance records scoped to Teacher's assigned classes with filters.
     */
    public function getAllAttendance(
        $dateFilter = '',
        $searchQuery = '',
        $dateFrom = '',
        $dateTo = '',
        $statusFilter = '',
        $teacherScopeId = 0,
        $programId = 0,
        $semesterId = 0,
        $sectionId = 0
    ) {
        $sql = 'SELECT DISTINCT a.attendance_id, a.student_id, a.section_id, a.subject_id, a.date, a.status,
                       s.roll_number, s.class, su.full_name AS student_name,
                       tu.full_name AS teacher_name,
                       p.program_id, p.program_name, sem.semester_id, sem.semester_name,
                       sem.semester_number, sec.section_id AS record_section_id,
                       sec.section_name, sub.subject_name, sub.subject_code
                FROM attendance a
                INNER JOIN students s ON a.student_id = s.student_id
                INNER JOIN users su ON s.user_id = su.user_id
                INNER JOIN teachers t ON a.teacher_id = t.teacher_id
                INNER JOIN users tu ON t.user_id = tu.user_id
                LEFT JOIN sections sec ON a.section_id = sec.section_id
                LEFT JOIN programs p ON sec.program_id = p.program_id
                LEFT JOIN semesters sem ON sec.semester_id = sem.semester_id
                LEFT JOIN subjects sub ON a.subject_id = sub.subject_id';

        $conditions = [];
        $params     = [];

        if ((int) $teacherScopeId > 0) {
            $sql .= ' INNER JOIN teacher_assignments ta
                          ON ta.program_id = sec.program_id
                         AND ta.semester_id = sec.semester_id
                         AND ta.section_id = a.section_id
                         AND ta.subject_id = a.subject_id';
            $conditions[]             = 'ta.teacher_id = :teacher_scope_id';
            $params[':teacher_scope_id'] = (int) $teacherScopeId;
        }

        if ((int) $programId > 0) {
            $conditions[]          = 'p.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        if ((int) $semesterId > 0) {
            $conditions[]           = 'sem.semester_id = :semester_id';
            $params[':semester_id'] = (int) $semesterId;
        }
        if ((int) $sectionId > 0) {
            $conditions[]          = 'a.section_id = :section_id';
            $params[':section_id'] = (int) $sectionId;
        }

        if ($dateFilter !== '') {
            $conditions[]    = 'a.date = :date';
            $params[':date'] = $dateFilter;
        }
        if ($dateFrom !== '') {
            $conditions[]         = 'a.date >= :date_from';
            $params[':date_from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $conditions[]       = 'a.date <= :date_to';
            $params[':date_to'] = $dateTo;
        }
        if (in_array($statusFilter, ['Present', 'Absent'], true)) {
            $conditions[]      = 'a.status = :status';
            $params[':status'] = $statusFilter;
        }

        $trimmed = trim((string) $searchQuery);
        if ($trimmed !== '') {
            $numericId = Student::parseSearchId($trimmed);
            if ($numericId !== null) {
                $conditions[]          = '(a.student_id = :student_id OR su.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':student_id'] = $numericId;
                $params[':name_like']  = '%' . $trimmed . '%';
                $params[':roll_like']  = '%' . $trimmed . '%';
            } else {
                $conditions[]         = '(su.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':name_like'] = '%' . $trimmed . '%';
                $params[':roll_like'] = '%' . $trimmed . '%';
            }
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY a.date DESC,
                           CASE WHEN s.roll_number IS NULL OR s.roll_number = '' THEN 1 ELSE 0 END ASC,
                           CAST(s.roll_number AS UNSIGNED) ASC, s.roll_number ASC, su.full_name ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Retrieve a single attendance record by primary key.
     */
    public function getById($attendanceId)
    {
        $sql = 'SELECT a.attendance_id, a.student_id, a.teacher_id, a.section_id, a.subject_id, a.date, a.status,
                       s.roll_number, s.class, s.program_id, s.semester_id, s.section_id AS student_section_id,
                       u.full_name AS student_name
                FROM attendance a
                INNER JOIN students s ON a.student_id = s.student_id
                INNER JOIN users u ON s.user_id = u.user_id
                WHERE a.attendance_id = :attendance_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':attendance_id' => (int) $attendanceId]);
        return $stmt->fetch();
    }

    /** Check access against the attendance record's exact assigned section and subject. */
    public function teacherCanAccessRecord($teacherId, $attendanceId)
    {
        $sql = 'SELECT 1
                FROM attendance a
                INNER JOIN sections sec ON sec.section_id = a.section_id
                INNER JOIN teacher_assignments ta
                    ON ta.program_id = sec.program_id
                   AND ta.semester_id = sec.semester_id
                   AND ta.section_id = a.section_id
                   AND ta.subject_id = a.subject_id
                WHERE ta.teacher_id = :teacher_id
                  AND a.attendance_id = :attendance_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':teacher_id' => (int) $teacherId,
            ':attendance_id' => (int) $attendanceId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * SDD 1.4.2: Update an existing attendance record's status.
     */
    public function updateStatus($attendanceId, $status, $teacherId)
    {
        $sql = 'UPDATE attendance
                SET status = :status, teacher_id = :teacher_id
                WHERE attendance_id = :attendance_id';
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':status'        => $status,
            ':teacher_id'    => (int) $teacherId,
            ':attendance_id' => (int) $attendanceId,
        ]);
    }

    /**
     * Delete a single attendance record by primary key.
     */
    public function deleteById($attendanceId)
    {
        $sql = 'DELETE FROM attendance WHERE attendance_id = :attendance_id';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':attendance_id' => (int) $attendanceId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * FR008: Retrieve complete or filtered attendance history for a specific student.
     */
    public function getHistoryByStudentId($studentId, $dateFrom = '', $dateTo = '', $statusFilter = '')
    {
        $sql = 'SELECT a.attendance_id, a.date, a.status, a.section_id, a.subject_id,
                       p.program_id, p.program_name, sem.semester_id, sem.semester_name, sem.semester_number,
                       sec.section_name, sub.subject_name, sub.subject_code, tu.full_name AS teacher_name
                FROM attendance a
                INNER JOIN teachers t ON a.teacher_id = t.teacher_id
                INNER JOIN users tu ON t.user_id = tu.user_id
                LEFT JOIN sections sec ON a.section_id = sec.section_id
                LEFT JOIN programs p ON sec.program_id = p.program_id
                LEFT JOIN semesters sem ON sec.semester_id = sem.semester_id
                LEFT JOIN subjects sub ON a.subject_id = sub.subject_id
                WHERE a.student_id = :student_id';

        $params = [':student_id' => (int) $studentId];

        if ($dateFrom !== '') {
            $sql .= ' AND a.date >= :date_from';
            $params[':date_from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $sql .= ' AND a.date <= :date_to';
            $params[':date_to'] = $dateTo;
        }
        if (in_array($statusFilter, ['Present', 'Absent'], true)) {
            $sql .= ' AND a.status = :status';
            $params[':status'] = $statusFilter;
        }

        $sql .= ' ORDER BY a.date DESC, a.attendance_id DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Return only the semester currently assigned to this student's academic class. */
    public function getAssignedSemestersByStudentId($studentId)
    {
        $sql = 'SELECT DISTINCT sem.semester_id, sem.semester_name, sem.semester_number,
                       p.program_name, sec.section_name
                FROM students s
                INNER JOIN semesters sem ON sem.semester_id = s.semester_id
                LEFT JOIN programs p ON p.program_id = s.program_id
                LEFT JOIN sections sec
                    ON sec.section_id = s.section_id
                   AND sec.program_id = s.program_id
                   AND sec.semester_id = s.semester_id
                WHERE s.student_id = :student_id';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':student_id' => (int) $studentId]);
        return $stmt->fetchAll();
    }

    /** Return the subjects and teachers assigned to the student's current class. */
    public function getAssignedSubjectTeachersByStudentId($studentId)
    {
        $sql = 'SELECT sem.semester_id, sub.subject_id, sub.subject_name, sub.subject_code, tu.full_name AS teacher_name
                FROM students s
                INNER JOIN teacher_assignments ta
                    ON ta.program_id = s.program_id
                   AND ta.semester_id = s.semester_id
                   AND ta.section_id = s.section_id
                INNER JOIN semesters sem ON sem.semester_id = ta.semester_id
                INNER JOIN subjects sub ON sub.subject_id = ta.subject_id
                INNER JOIN teachers t ON t.teacher_id = ta.teacher_id
                INNER JOIN users tu ON tu.user_id = t.user_id
                WHERE s.student_id = :student_id
                ORDER BY sub.subject_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':student_id' => (int) $studentId]);
        return $stmt->fetchAll();
    }

    /**
     * Dashboard statistics: return overall Present/Absent totals (optionally scoped to a teacher's assigned classes).
     */
    public function getOverallSummary($teacherId = 0)
    {
        if ((int) $teacherId > 0) {
            $sql = 'SELECT a.status, COUNT(DISTINCT a.attendance_id) AS total
                    FROM attendance a
                    INNER JOIN sections sec ON sec.section_id = a.section_id
                    INNER JOIN teacher_assignments ta
                        ON sec.program_id = ta.program_id
                       AND sec.semester_id = ta.semester_id
                       AND ta.section_id = a.section_id
                       AND ta.subject_id = a.subject_id
                    WHERE ta.teacher_id = :teacher_id
                    GROUP BY a.status';
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':teacher_id' => (int) $teacherId]);
        } else {
            $sql  = 'SELECT status, COUNT(*) AS total FROM attendance GROUP BY status';
            $stmt = $this->conn->query($sql);
        }

        $summary = ['present' => 0, 'absent' => 0, 'total' => 0, 'rate' => 0.0];
        foreach ($stmt->fetchAll() as $row) {
            if ($row['status'] === 'Present') {
                $summary['present'] = (int) $row['total'];
            } elseif ($row['status'] === 'Absent') {
                $summary['absent'] = (int) $row['total'];
            }
        }
        $summary['total'] = $summary['present'] + $summary['absent'];
        $summary['rate']  = $summary['total'] > 0
            ? round(($summary['present'] / $summary['total']) * 100, 1)
            : 0.0;

        return $summary;
    }

    /**
     * Dashboard recent activity: latest attendance entries (optionally scoped to a teacher).
     */
    public function getRecentActivity($limit = 5, $teacherId = 0)
    {
        $limit = max(1, (int) $limit);
        if ((int) $teacherId > 0) {
            $sql = 'SELECT DISTINCT a.attendance_id, a.date, a.status,
                           su.full_name AS student_name, s.roll_number,
                           sub.subject_name
                    FROM attendance a
                    INNER JOIN students s ON a.student_id = s.student_id
                    INNER JOIN users su ON s.user_id = su.user_id
                    INNER JOIN sections sec ON sec.section_id = a.section_id
                    INNER JOIN teacher_assignments ta
                        ON sec.program_id = ta.program_id
                       AND sec.semester_id = ta.semester_id
                       AND ta.section_id = a.section_id
                       AND ta.subject_id = a.subject_id
                    LEFT JOIN subjects sub ON a.subject_id = sub.subject_id
                    WHERE ta.teacher_id = :teacher_id
                    ORDER BY a.date DESC, a.attendance_id DESC
                    LIMIT ' . $limit;
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':teacher_id' => (int) $teacherId]);
        } else {
            $sql = 'SELECT a.attendance_id, a.date, a.status,
                           su.full_name AS student_name, s.roll_number,
                           tu.full_name AS teacher_name, sub.subject_name
                    FROM attendance a
                    INNER JOIN students s ON a.student_id = s.student_id
                    INNER JOIN users su ON s.user_id = su.user_id
                    INNER JOIN teachers t ON a.teacher_id = t.teacher_id
                    INNER JOIN users tu ON t.user_id = tu.user_id
                    LEFT JOIN subjects sub ON a.subject_id = sub.subject_id
                    ORDER BY a.date DESC, a.attendance_id DESC
                    LIMIT ' . $limit;
            $stmt = $this->conn->query($sql);
        }

        return $stmt->fetchAll();
    }
}
