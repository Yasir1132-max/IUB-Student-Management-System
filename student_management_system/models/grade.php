<?php
/**
 * Grade Model (SDD 1.2 & 2.1.5)
 * Handles database operations for the grades table.
 */

class Grade
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Retrieve recent grades for a specific student (Student Dashboard).
     */
    public function getRecentByStudentId($studentId, $limit = 5)
    {
        $sql = 'SELECT g.grade_id, g.subject, g.marks,
                       u.full_name AS teacher_name
                FROM grades g
                INNER JOIN teachers t ON g.teacher_id = t.teacher_id
                INNER JOIN users u ON t.user_id = u.user_id
                WHERE g.student_id = :student_id
                ORDER BY g.grade_id DESC
                LIMIT :limit';
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':student_id', (int) $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * FR004: Add a new grade record for a student (links optional section_id and subject_id).
     */
    public function addGrade($studentId, $teacherId, $subjectName, $marks, $sectionId = null, $subjectId = null)
    {
        $duplicateSql = ((int) $subjectId > 0)
            ? 'SELECT grade_id FROM grades WHERE student_id = :student_id AND subject_id = :subject_id LIMIT 1'
            : 'SELECT grade_id FROM grades WHERE student_id = :student_id AND subject_id IS NULL AND subject = :subject LIMIT 1';
        $duplicateStmt = $this->conn->prepare($duplicateSql);
        $duplicateParams = [':student_id' => (int) $studentId];
        if ((int) $subjectId > 0) {
            $duplicateParams[':subject_id'] = (int) $subjectId;
        } else {
            $duplicateParams[':subject'] = $subjectName;
        }
        $duplicateStmt->execute($duplicateParams);
        if ($duplicateStmt->fetchColumn()) {
            return false;
        }

        $sql = 'INSERT INTO grades (student_id, teacher_id, section_id, subject_id, subject, marks)
                VALUES (:student_id, :teacher_id, :section_id, :subject_id, :subject, :marks)';
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':student_id' => (int) $studentId,
            ':teacher_id' => (int) $teacherId,
            ':section_id' => ((int) $sectionId > 0) ? (int) $sectionId : null,
            ':subject_id' => ((int) $subjectId > 0) ? (int) $subjectId : null,
            ':subject'    => $subjectName,
            ':marks'      => (int) $marks,
        ]);
    }

    /**
     * Retrieve distinct subjects from recorded grades (optionally for a single student or teacher's classes).
     */
    public function getDistinctSubjects($studentId = null, $teacherScopeId = 0)
    {
        if ($studentId !== null) {
            $stmt = $this->conn->prepare(
                'SELECT DISTINCT subject FROM grades WHERE student_id = :student_id ORDER BY subject ASC'
            );
            $stmt->execute([':student_id' => (int) $studentId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        if ((int) $teacherScopeId > 0) {
            $sql = 'SELECT DISTINCT sub.subject_name
                    FROM teacher_assignments ta
                    INNER JOIN subjects sub ON ta.subject_id = sub.subject_id
                    WHERE ta.teacher_id = :teacher_id
                    ORDER BY sub.subject_name ASC';
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':teacher_id' => (int) $teacherScopeId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $stmt = $this->conn->query('SELECT DISTINCT subject FROM grades ORDER BY subject ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * SDD 1.4.3: Retrieve grade records scoped to a Teacher's assigned classes and subjects.
     */
    public function getAllGrades(
        $searchQuery = '',
        $subjectFilter = '',
        $teacherScopeId = 0,
        $programId = 0,
        $semesterId = 0,
        $sectionId = 0,
        $subjectId = 0
    ) {
        $sql = 'SELECT DISTINCT g.grade_id, g.student_id, g.section_id, g.subject_id, g.subject, g.marks,
                       s.roll_number, s.class, su.full_name AS student_name,
                       tu.full_name AS teacher_name,
                       p.program_name, sem.semester_name, sec.section_name
                FROM grades g
                INNER JOIN students s ON g.student_id = s.student_id
                INNER JOIN users su ON s.user_id = su.user_id
                INNER JOIN teachers t ON g.teacher_id = t.teacher_id
                INNER JOIN users tu ON t.user_id = tu.user_id
                LEFT JOIN programs p ON s.program_id = p.program_id
                LEFT JOIN semesters sem ON s.semester_id = sem.semester_id
                LEFT JOIN sections sec ON s.section_id = sec.section_id';

        $conditions = [];
        $params     = [];

        if ((int) $teacherScopeId > 0) {
            $sql .= ' INNER JOIN teacher_assignments ta
                          ON s.program_id = ta.program_id
                         AND s.semester_id = ta.semester_id
                         AND s.section_id = ta.section_id';
            $sql .= ' INNER JOIN subjects tasub ON ta.subject_id = tasub.subject_id';
            $conditions[]                = 'ta.teacher_id = :teacher_scope_id';
            $conditions[]                = '(g.subject_id = ta.subject_id OR (g.subject_id IS NULL AND g.subject = tasub.subject_name))';
            $params[':teacher_scope_id'] = (int) $teacherScopeId;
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
        if ((int) $subjectId > 0) {
            $conditions[]          = 'g.subject_id = :subject_id';
            $params[':subject_id'] = (int) $subjectId;
        }

        $trimmed = trim((string) $searchQuery);
        if ($trimmed !== '') {
            $numericId = Student::parseSearchId($trimmed);
            if ($numericId !== null) {
                $conditions[]          = '(g.student_id = :student_id OR su.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':student_id'] = $numericId;
                $params[':name_like']  = '%' . $trimmed . '%';
                $params[':roll_like']  = '%' . $trimmed . '%';
            } else {
                $conditions[]         = '(su.full_name LIKE :name_like OR s.roll_number LIKE :roll_like)';
                $params[':name_like'] = '%' . $trimmed . '%';
                $params[':roll_like'] = '%' . $trimmed . '%';
            }
        }

        $trimmedSubject = trim((string) $subjectFilter);
        if ($trimmedSubject !== '') {
            $conditions[]       = 'g.subject = :subject';
            $params[':subject'] = $trimmedSubject;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= " ORDER BY g.grade_id DESC,
                           CASE WHEN s.roll_number IS NULL OR s.roll_number = '' THEN 1 ELSE 0 END ASC,
                           CAST(s.roll_number AS UNSIGNED) ASC, s.roll_number ASC, su.full_name ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Retrieve a single grade record by primary key (including student academic IDs).
     */
    public function getById($gradeId)
    {
        $sql = 'SELECT g.grade_id, g.student_id, g.teacher_id, g.section_id, g.subject_id, g.subject, g.marks,
                       su.full_name AS student_name, s.roll_number, s.class,
                       s.program_id, s.semester_id, s.section_id AS student_section_id
                FROM grades g
                INNER JOIN students s ON g.student_id = s.student_id
                INNER JOIN users su ON s.user_id = su.user_id
                WHERE g.grade_id = :grade_id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':grade_id' => (int) $gradeId]);
        return $stmt->fetch();
    }

    /**
     * SDD 1.4.3: Update an existing grade record.
     */
    public function updateGrade($gradeId, $studentId, $subjectName, $marks, $teacherId, $sectionId = null, $subjectId = null)
    {
        $sql = 'UPDATE grades
                SET student_id = :student_id,
                    section_id = :section_id,
                    subject_id = :subject_id,
                    subject = :subject,
                    marks = :marks,
                    teacher_id = :teacher_id
                WHERE grade_id = :grade_id';
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':student_id' => (int) $studentId,
            ':section_id' => ((int) $sectionId > 0) ? (int) $sectionId : null,
            ':subject_id' => ((int) $subjectId > 0) ? (int) $subjectId : null,
            ':subject'    => $subjectName,
            ':marks'      => (int) $marks,
            ':teacher_id' => (int) $teacherId,
            ':grade_id'   => (int) $gradeId,
        ]);
    }

    /**
     * Delete a single grade record by primary key.
     */
    public function deleteById($gradeId)
    {
        $sql = 'DELETE FROM grades WHERE grade_id = :grade_id';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':grade_id' => (int) $gradeId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * FR007: Retrieve all or subject-filtered grades for a specific student.
     */
    public function getAllByStudentId($studentId, $subjectFilter = '')
    {
        $sql = 'SELECT g.grade_id, g.subject, g.marks,
                       tu.full_name AS teacher_name
                FROM grades g
                INNER JOIN teachers t ON g.teacher_id = t.teacher_id
                INNER JOIN users tu ON t.user_id = tu.user_id
                WHERE g.student_id = :student_id';

        $params = [':student_id' => (int) $studentId];

        $trimmedSubject = trim((string) $subjectFilter);
        if ($trimmedSubject !== '') {
            $sql .= ' AND g.subject = :subject';
            $params[':subject'] = $trimmedSubject;
        }

        $sql .= ' ORDER BY g.subject ASC, g.grade_id DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Retrieve the student's existing assigned subjects with their latest saved grade, if any. */
    public function getAssignedSubjectsByStudentId($studentId, $subjectFilter = '')
    {
        $sql = 'SELECT sub.subject_id, sub.subject_name, sub.subject_code,
                       sem.semester_id, sem.semester_name, sem.semester_number,
                       ta.teacher_id, tu.full_name AS teacher_name,
                       g.grade_id, g.marks
                FROM students s
                INNER JOIN teacher_assignments ta
                    ON ta.program_id = s.program_id
                   AND ta.semester_id = s.semester_id
                   AND ta.section_id = s.section_id
                INNER JOIN subjects sub ON sub.subject_id = ta.subject_id
                INNER JOIN semesters sem ON sem.semester_id = ta.semester_id
                INNER JOIN teachers t ON t.teacher_id = ta.teacher_id
                INNER JOIN users tu ON tu.user_id = t.user_id
                LEFT JOIN grades g ON g.grade_id = (
                    SELECT MAX(g2.grade_id)
                    FROM grades g2
                    WHERE g2.student_id = s.student_id
                      AND (g2.subject_id = ta.subject_id
                           OR (g2.subject_id IS NULL AND g2.subject = sub.subject_name))
                      AND (g2.section_id IS NULL OR g2.section_id = s.section_id)
                )
                WHERE s.student_id = :student_id';
        $params = [':student_id' => (int) $studentId];

        $trimmedSubject = trim((string) $subjectFilter);
        if ($trimmedSubject !== '') {
            $sql .= ' AND sub.subject_name = :subject_name';
            $params[':subject_name'] = $trimmedSubject;
        }

        $sql .= ' ORDER BY sem.semester_number ASC, sub.subject_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Dashboard statistics: marks average and distribution brackets (optionally scoped to teacher assignments).
     */
    public function getPerformanceOverview($teacherId = 0)
    {
        if ((int) $teacherId > 0) {
            $sql = 'SELECT DISTINCT g.grade_id, g.marks
                    FROM grades g
                    INNER JOIN students s ON g.student_id = s.student_id
                    INNER JOIN teacher_assignments ta
                        ON s.program_id = ta.program_id
                       AND s.semester_id = ta.semester_id
                       AND s.section_id = ta.section_id
                    INNER JOIN subjects tasub ON ta.subject_id = tasub.subject_id
                    WHERE ta.teacher_id = :teacher_id
                      AND (g.subject_id = ta.subject_id OR (g.subject_id IS NULL AND g.subject = tasub.subject_name))';
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':teacher_id' => (int) $teacherId]);
        } else {
            $stmt = $this->conn->query('SELECT grade_id, marks FROM grades');
        }

        $rows = $stmt->fetchAll();
        $overview = [
            'total'         => count($rows),
            'average'       => 0.0,
            'highest'       => 0,
            'lowest'        => 0,
            'excellent'     => 0,
            'good'          => 0,
            'satisfactory'  => 0,
            'needs_support' => 0,
        ];

        if ($overview['total'] === 0) {
            return $overview;
        }

        $sum = 0;
        $min = 100;
        $max = 0;
        foreach ($rows as $row) {
            $m = (int) $row['marks'];
            $sum += $m;
            if ($m > $max) {
                $max = $m;
            }
            if ($m < $min) {
                $min = $m;
            }
            if ($m >= 85) {
                $overview['excellent']++;
            } elseif ($m >= 70) {
                $overview['good']++;
            } elseif ($m >= 50) {
                $overview['satisfactory']++;
            } else {
                $overview['needs_support']++;
            }
        }

        $overview['average'] = round($sum / $overview['total'], 1);
        $overview['highest'] = $max;
        $overview['lowest']  = $min;

        return $overview;
    }

    /**
     * Dashboard recent activity: latest entered grades (optionally scoped to teacher assignments).
     */
    public function getRecentGrades($limit = 5, $teacherId = 0)
    {
        $limit = max(1, (int) $limit);
        if ((int) $teacherId > 0) {
            $sql = 'SELECT DISTINCT g.grade_id, g.subject, g.marks,
                           su.full_name AS student_name, s.roll_number,
                           p.program_name, sem.semester_name, sec.section_name
                    FROM grades g
                    INNER JOIN students s ON g.student_id = s.student_id
                    INNER JOIN users su ON s.user_id = su.user_id
                    INNER JOIN teacher_assignments ta
                        ON s.program_id = ta.program_id
                       AND s.semester_id = ta.semester_id
                       AND s.section_id = ta.section_id
                    INNER JOIN subjects tasub ON ta.subject_id = tasub.subject_id
                    LEFT JOIN programs p ON s.program_id = p.program_id
                    LEFT JOIN semesters sem ON s.semester_id = sem.semester_id
                    LEFT JOIN sections sec ON s.section_id = sec.section_id
                    WHERE ta.teacher_id = :teacher_id
                      AND (g.subject_id = ta.subject_id OR (g.subject_id IS NULL AND g.subject = tasub.subject_name))
                    ORDER BY g.grade_id DESC
                    LIMIT ' . $limit;
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':teacher_id' => (int) $teacherId]);
        } else {
            $sql = 'SELECT g.grade_id, g.subject, g.marks,
                           su.full_name AS student_name, s.roll_number,
                           tu.full_name AS teacher_name
                    FROM grades g
                    INNER JOIN students s ON g.student_id = s.student_id
                    INNER JOIN users su ON s.user_id = su.user_id
                    INNER JOIN teachers t ON g.teacher_id = t.teacher_id
                    INNER JOIN users tu ON t.user_id = tu.user_id
                    ORDER BY g.grade_id DESC
                    LIMIT ' . $limit;
            $stmt = $this->conn->query($sql);
        }

        return $stmt->fetchAll();
    }
}
