<?php
/**
 * Academic Model
 * Manages Programs, Semesters, Sections, Subjects, and Teacher Assignments.
 */

class Academic
{
    /** @var PDO */
    private $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /* ======================================================================
       1. PROGRAMS
       ====================================================================== */

    public function getAllPrograms()
    {
        $sql = 'SELECT p.program_id, p.program_name, p.program_code, p.created_at,
                       (SELECT COUNT(*) FROM semesters sem WHERE sem.program_id = p.program_id) AS semester_count,
                       (SELECT COUNT(*) FROM students s WHERE s.program_id = p.program_id) AS student_count
                FROM programs p
                ORDER BY p.program_name ASC';
        return $this->conn->query($sql)->fetchAll();
    }

    public function getProgramById($programId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM programs WHERE program_id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $programId]);
        return $stmt->fetch();
    }

    public function programNameExists($programName, $excludeId = 0)
    {
        $sql  = 'SELECT 1 FROM programs WHERE LOWER(program_name) = LOWER(:name) AND program_id != :id LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':name' => trim($programName), ':id' => (int) $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Standard 8-semester structure for BS degree programs.
     */
    public function getDefaultSemesters()
    {
        return [
            1 => 'Semester 1',
            2 => 'Semester 2',
            3 => 'Semester 3',
            4 => 'Semester 4',
            5 => 'Semester 5',
            6 => 'Semester 6',
            7 => 'Semester 7',
            8 => 'Semester 8',
        ];
    }

    /**
     * Ensure Semesters 1..8 exist for a program without duplicating or modifying existing rows.
     */
    public function ensureDefaultSemestersForProgram($programId)
    {
        $pid = (int) $programId;
        if ($pid <= 0) {
            return;
        }

        $stmt = $this->conn->prepare('SELECT semester_number, LOWER(semester_name) AS lname FROM semesters WHERE program_id = :pid');
        $stmt->execute([':pid' => $pid]);
        $existing = $stmt->fetchAll();

        $existingNums  = [];
        $existingNames = [];
        foreach ($existing as $row) {
            $existingNums[(int) $row['semester_number']] = true;
            $existingNames[$row['lname']] = true;
        }

        $insertStmt = $this->conn->prepare(
            'INSERT INTO semesters (program_id, semester_number, semester_name) VALUES (:pid, :num, :name)'
        );

        foreach ($this->getDefaultSemesters() as $num => $name) {
            if (isset($existingNums[$num]) || isset($existingNames[strtolower($name)])) {
                continue;
            }
            $insertStmt->execute([
                ':pid'  => $pid,
                ':num'  => $num,
                ':name' => $name,
            ]);
        }
    }

    /**
     * Idempotently ensure default semesters exist for all existing programs.
     */
    public function ensureDefaultSemestersForAllPrograms()
    {
        $programIds = $this->conn->query('SELECT program_id FROM programs')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($programIds as $pid) {
            $this->ensureDefaultSemestersForProgram((int) $pid);
        }
    }

    public function createProgram($programName, $programCode = '')
    {
        $startedTx = !$this->conn->inTransaction();
        try {
            if ($startedTx) {
                $this->conn->beginTransaction();
            }

            $stmt = $this->conn->prepare(
                'INSERT INTO programs (program_name, program_code) VALUES (:name, :code)'
            );
            $stmt->execute([
                ':name' => trim($programName),
                ':code' => ($programCode !== '') ? trim($programCode) : null,
            ]);
            $programId = (int) $this->conn->lastInsertId();

            $this->ensureDefaultSemestersForProgram($programId);

            if ($startedTx) {
                $this->conn->commit();
            }
            return $programId;
        } catch (PDOException $e) {
            if ($startedTx && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function updateProgram($programId, $programName, $programCode = '')
    {
        $stmt = $this->conn->prepare(
            'UPDATE programs SET program_name = :name, program_code = :code WHERE program_id = :id'
        );
        return $stmt->execute([
            ':name' => trim($programName),
            ':code' => ($programCode !== '') ? trim($programCode) : null,
            ':id'   => (int) $programId,
        ]);
    }

    public function getProgramDependencies($programId)
    {
        $sql = 'SELECT
                    (SELECT COUNT(*) FROM sections WHERE program_id = :p1) AS sections,
                    (SELECT COUNT(*) FROM subjects WHERE program_id = :p2) AS subjects,
                    (SELECT COUNT(*) FROM students WHERE program_id = :p3) AS students,
                    (SELECT COUNT(*) FROM teacher_assignments WHERE program_id = :p4) AS assignments';
        $stmt = $this->conn->prepare($sql);
        $id   = (int) $programId;
        $stmt->execute([':p1' => $id, ':p2' => $id, ':p3' => $id, ':p4' => $id]);
        $row = $stmt->fetch();
        return array_map('intval', $row ?: ['sections' => 0, 'subjects' => 0, 'students' => 0, 'assignments' => 0]);
    }

    public function deleteProgram($programId)
    {
        $startedTx = !$this->conn->inTransaction();
        try {
            if ($startedTx) {
                $this->conn->beginTransaction();
            }

            $delSem = $this->conn->prepare('DELETE FROM semesters WHERE program_id = :id');
            $delSem->execute([':id' => (int) $programId]);

            $stmt = $this->conn->prepare('DELETE FROM programs WHERE program_id = :id');
            $stmt->execute([':id' => (int) $programId]);
            $deleted = $stmt->rowCount() > 0;

            if ($startedTx) {
                $this->conn->commit();
            }
            return $deleted;
        } catch (PDOException $e) {
            if ($startedTx && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /* ======================================================================
       2. SEMESTERS
       ====================================================================== */

    public function getAllSemesters($programId = 0)
    {
        $sql = 'SELECT sem.semester_id, sem.program_id, sem.semester_number, sem.semester_name,
                       p.program_name,
                       (SELECT COUNT(*) FROM sections sec WHERE sec.semester_id = sem.semester_id) AS section_count,
                       (SELECT COUNT(*) FROM students s WHERE s.semester_id = sem.semester_id) AS student_count
                FROM semesters sem
                INNER JOIN programs p ON sem.program_id = p.program_id';
        $params = [];
        if ((int) $programId > 0) {
            $sql .= ' WHERE sem.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        $sql .= ' ORDER BY p.program_name ASC, sem.semester_number ASC, sem.semester_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSemestersByProgram($programId)
    {
        $stmt = $this->conn->prepare(
            'SELECT semester_id, semester_number, semester_name
             FROM semesters
             WHERE program_id = :program_id
             ORDER BY semester_number ASC, semester_name ASC'
        );
        $stmt->execute([':program_id' => (int) $programId]);
        return $stmt->fetchAll();
    }

    public function getSemesterById($semesterId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM semesters WHERE semester_id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $semesterId]);
        return $stmt->fetch();
    }

    public function semesterExists($programId, $semesterName, $excludeId = 0)
    {
        $sql  = 'SELECT 1 FROM semesters WHERE program_id = :pid AND LOWER(semester_name) = LOWER(:name) AND semester_id != :id LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':pid' => (int) $programId, ':name' => trim($semesterName), ':id' => (int) $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    public function createSemester($programId, $semesterNumber, $semesterName)
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO semesters (program_id, semester_number, semester_name) VALUES (:pid, :num, :name)'
        );
        $stmt->execute([
            ':pid'  => (int) $programId,
            ':num'  => (int) $semesterNumber,
            ':name' => trim($semesterName),
        ]);
        return (int) $this->conn->lastInsertId();
    }

    public function updateSemester($semesterId, $programId, $semesterNumber, $semesterName)
    {
        $stmt = $this->conn->prepare(
            'UPDATE semesters SET program_id = :pid, semester_number = :num, semester_name = :name WHERE semester_id = :id'
        );
        return $stmt->execute([
            ':pid'  => (int) $programId,
            ':num'  => (int) $semesterNumber,
            ':name' => trim($semesterName),
            ':id'   => (int) $semesterId,
        ]);
    }

    public function getSemesterDependencies($semesterId)
    {
        $sql = 'SELECT
                    (SELECT COUNT(*) FROM sections WHERE semester_id = :s1) AS sections,
                    (SELECT COUNT(*) FROM subjects WHERE semester_id = :s2) AS subjects,
                    (SELECT COUNT(*) FROM students WHERE semester_id = :s3) AS students,
                    (SELECT COUNT(*) FROM teacher_assignments WHERE semester_id = :s4) AS assignments';
        $stmt = $this->conn->prepare($sql);
        $id   = (int) $semesterId;
        $stmt->execute([':s1' => $id, ':s2' => $id, ':s3' => $id, ':s4' => $id]);
        $row = $stmt->fetch();
        return array_map('intval', $row ?: ['sections' => 0, 'subjects' => 0, 'students' => 0, 'assignments' => 0]);
    }

    public function deleteSemester($semesterId)
    {
        $stmt = $this->conn->prepare('DELETE FROM semesters WHERE semester_id = :id');
        $stmt->execute([':id' => (int) $semesterId]);
        return $stmt->rowCount() > 0;
    }

    /* ======================================================================
       3. SECTIONS
       ====================================================================== */

    public function getAllSections($programId = 0, $semesterId = 0)
    {
        $sql = 'SELECT sec.section_id, sec.program_id, sec.semester_id, sec.section_name,
                       p.program_name, sem.semester_name, sem.semester_number,
                       (SELECT COUNT(*) FROM students s WHERE s.section_id = sec.section_id) AS student_count
                FROM sections sec
                INNER JOIN programs p ON sec.program_id = p.program_id
                INNER JOIN semesters sem ON sec.semester_id = sem.semester_id';
        $conditions = [];
        $params     = [];
        if ((int) $programId > 0) {
            $conditions[]          = 'sec.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        if ((int) $semesterId > 0) {
            $conditions[]           = 'sec.semester_id = :semester_id';
            $params[':semester_id'] = (int) $semesterId;
        }
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY p.program_name ASC, sem.semester_number ASC, sec.section_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSectionsByProgramAndSemester($programId, $semesterId)
    {
        $stmt = $this->conn->prepare(
            'SELECT section_id, section_name
             FROM sections
             WHERE program_id = :pid AND semester_id = :sid
             ORDER BY section_name ASC'
        );
        $stmt->execute([':pid' => (int) $programId, ':sid' => (int) $semesterId]);
        return $stmt->fetchAll();
    }

    public function getSectionById($sectionId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM sections WHERE section_id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $sectionId]);
        return $stmt->fetch();
    }

    public function sectionExists($programId, $semesterId, $sectionName, $excludeId = 0)
    {
        $sql = 'SELECT 1 FROM sections
                WHERE program_id = :pid AND semester_id = :sid
                  AND LOWER(section_name) = LOWER(:name) AND section_id != :id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':pid'  => (int) $programId,
            ':sid'  => (int) $semesterId,
            ':name' => trim($sectionName),
            ':id'   => (int) $excludeId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function createSection($programId, $semesterId, $sectionName)
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO sections (program_id, semester_id, section_name) VALUES (:pid, :sid, :name)'
        );
        $stmt->execute([
            ':pid'  => (int) $programId,
            ':sid'  => (int) $semesterId,
            ':name' => trim($sectionName),
        ]);
        return (int) $this->conn->lastInsertId();
    }

    /**
     * Bulk-insert multiple sections for a Program & Semester inside an ACID transaction.
     */
    public function createSectionsBulk($programId, $semesterId, array $sectionNames)
    {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                'INSERT INTO sections (program_id, semester_id, section_name) VALUES (:pid, :sid, :name)'
            );

            $count = 0;
            foreach ($sectionNames as $name) {
                $stmt->execute([
                    ':pid'  => (int) $programId,
                    ':sid'  => (int) $semesterId,
                    ':name' => trim($name),
                ]);
                $count++;
            }

            $this->conn->commit();
            return $count;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function updateSection($sectionId, $programId, $semesterId, $sectionName)
    {
        $stmt = $this->conn->prepare(
            'UPDATE sections SET program_id = :pid, semester_id = :sid, section_name = :name WHERE section_id = :id'
        );
        return $stmt->execute([
            ':pid'  => (int) $programId,
            ':sid'  => (int) $semesterId,
            ':name' => trim($sectionName),
            ':id'   => (int) $sectionId,
        ]);
    }

    public function getSectionDependencies($sectionId)
    {
        $sql = 'SELECT
                    (SELECT COUNT(*) FROM students WHERE section_id = :x1) AS students,
                    (SELECT COUNT(*) FROM teacher_assignments WHERE section_id = :x2) AS assignments';
        $stmt = $this->conn->prepare($sql);
        $id   = (int) $sectionId;
        $stmt->execute([':x1' => $id, ':x2' => $id]);
        $row = $stmt->fetch();
        return array_map('intval', $row ?: ['students' => 0, 'assignments' => 0]);
    }

    public function deleteSection($sectionId)
    {
        $stmt = $this->conn->prepare('DELETE FROM sections WHERE section_id = :id');
        $stmt->execute([':id' => (int) $sectionId]);
        return $stmt->rowCount() > 0;
    }

    /* ======================================================================
       4. SUBJECTS
       ====================================================================== */

    public function getAllSubjects($programId = 0)
    {
        $sql = 'SELECT sub.subject_id, sub.program_id, sub.semester_id, sub.subject_code, sub.subject_name,
                       p.program_name, sem.semester_name, sem.semester_number
                FROM subjects sub
                INNER JOIN programs p ON sub.program_id = p.program_id
                LEFT JOIN semesters sem ON sub.semester_id = sem.semester_id';
        $params = [];
        if ((int) $programId > 0) {
            $sql .= ' WHERE sub.program_id = :program_id';
            $params[':program_id'] = (int) $programId;
        }
        $sql .= ' ORDER BY p.program_name ASC, sem.semester_number ASC, sub.subject_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSubjectsByProgramAndSemester($programId, $semesterId = 0)
    {
        if ((int) $semesterId > 0) {
            $stmt = $this->conn->prepare(
                'SELECT subject_id, subject_code, subject_name, semester_id
                 FROM subjects
                 WHERE program_id = :pid AND (semester_id = :sid OR semester_id IS NULL)
                 ORDER BY subject_name ASC'
            );
            $stmt->execute([':pid' => (int) $programId, ':sid' => (int) $semesterId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->conn->prepare(
            'SELECT subject_id, subject_code, subject_name, semester_id
             FROM subjects
             WHERE program_id = :pid
             ORDER BY subject_name ASC'
        );
        $stmt->execute([':pid' => (int) $programId]);
        return $stmt->fetchAll();
    }

    public function getSubjectById($subjectId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM subjects WHERE subject_id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $subjectId]);
        return $stmt->fetch();
    }

    public function subjectExists($programId, $semesterId, $subjectName, $excludeId = 0)
    {
        if ((int) $semesterId > 0) {
            $sql = 'SELECT 1 FROM subjects
                    WHERE program_id = :pid AND semester_id = :sid
                      AND LOWER(subject_name) = LOWER(:name) AND subject_id != :id
                    LIMIT 1';
            $params = [':pid' => (int) $programId, ':sid' => (int) $semesterId, ':name' => trim($subjectName), ':id' => (int) $excludeId];
        } else {
            $sql = 'SELECT 1 FROM subjects
                    WHERE program_id = :pid AND semester_id IS NULL
                      AND LOWER(subject_name) = LOWER(:name) AND subject_id != :id
                    LIMIT 1';
            $params = [':pid' => (int) $programId, ':name' => trim($subjectName), ':id' => (int) $excludeId];
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function createSubject($programId, $semesterId, $subjectCode, $subjectName)
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO subjects (program_id, semester_id, subject_code, subject_name)
             VALUES (:pid, :sid, :code, :name)'
        );
        $stmt->execute([
            ':pid'  => (int) $programId,
            ':sid'  => ((int) $semesterId > 0) ? (int) $semesterId : null,
            ':code' => ($subjectCode !== '') ? trim($subjectCode) : null,
            ':name' => trim($subjectName),
        ]);
        return (int) $this->conn->lastInsertId();
    }

    /**
     * Bulk-insert multiple subjects for a Program & Semester inside an ACID transaction.
     */
    public function createSubjectsBulk($programId, $semesterId, array $subjects)
    {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                'INSERT INTO subjects (program_id, semester_id, subject_code, subject_name)
                 VALUES (:pid, :sid, :code, :name)'
            );

            $count = 0;
            foreach ($subjects as $item) {
                $code = trim((string) ($item['subject_code'] ?? ''));
                $name = trim((string) ($item['subject_name'] ?? ''));
                $stmt->execute([
                    ':pid'  => (int) $programId,
                    ':sid'  => ((int) $semesterId > 0) ? (int) $semesterId : null,
                    ':code' => ($code !== '') ? $code : null,
                    ':name' => $name,
                ]);
                $count++;
            }

            $this->conn->commit();
            return $count;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function updateSubject($subjectId, $programId, $semesterId, $subjectCode, $subjectName)
    {
        $stmt = $this->conn->prepare(
            'UPDATE subjects
             SET program_id = :pid, semester_id = :sid, subject_code = :code, subject_name = :name
             WHERE subject_id = :id'
        );
        return $stmt->execute([
            ':pid'  => (int) $programId,
            ':sid'  => ((int) $semesterId > 0) ? (int) $semesterId : null,
            ':code' => ($subjectCode !== '') ? trim($subjectCode) : null,
            ':name' => trim($subjectName),
            ':id'   => (int) $subjectId,
        ]);
    }

    public function getSubjectDependencies($subjectId)
    {
        $sql = 'SELECT
                    (SELECT COUNT(*) FROM teacher_assignments WHERE subject_id = :y1) AS assignments,
                    (SELECT COUNT(*) FROM attendance WHERE subject_id = :y2) AS attendance,
                    (SELECT COUNT(*) FROM grades WHERE subject_id = :y3) AS grades';
        $stmt = $this->conn->prepare($sql);
        $id   = (int) $subjectId;
        $stmt->execute([':y1' => $id, ':y2' => $id, ':y3' => $id]);
        $row = $stmt->fetch();
        return array_map('intval', $row ?: ['assignments' => 0, 'attendance' => 0, 'grades' => 0]);
    }

    public function deleteSubject($subjectId)
    {
        $stmt = $this->conn->prepare('DELETE FROM subjects WHERE subject_id = :id');
        $stmt->execute([':id' => (int) $subjectId]);
        return $stmt->rowCount() > 0;
    }

    /* ======================================================================
       5. TEACHER ASSIGNMENTS & AUTHORIZATION HELPERS
       ====================================================================== */

    public function getAssignments(array $filters = [])
    {
        $sql = 'SELECT ta.assignment_id, ta.teacher_id, ta.program_id, ta.semester_id, ta.section_id, ta.subject_id, ta.assigned_at,
                       u.full_name AS teacher_name, u.email AS teacher_email,
                       p.program_name, p.program_code,
                       sem.semester_name, sem.semester_number,
                       sec.section_name,
                       sub.subject_name, sub.subject_code
                FROM teacher_assignments ta
                INNER JOIN teachers t ON ta.teacher_id = t.teacher_id
                INNER JOIN users u ON t.user_id = u.user_id
                INNER JOIN programs p ON ta.program_id = p.program_id
                INNER JOIN semesters sem ON ta.semester_id = sem.semester_id
                INNER JOIN sections sec ON ta.section_id = sec.section_id
                INNER JOIN subjects sub ON ta.subject_id = sub.subject_id';

        $conditions = [];
        $params     = [];

        if (!empty($filters['teacher_id'])) {
            $conditions[]          = 'ta.teacher_id = :teacher_id';
            $params[':teacher_id'] = (int) $filters['teacher_id'];
        }
        if (!empty($filters['program_id'])) {
            $conditions[]          = 'ta.program_id = :program_id';
            $params[':program_id'] = (int) $filters['program_id'];
        }
        if (!empty($filters['semester_id'])) {
            $conditions[]           = 'ta.semester_id = :semester_id';
            $params[':semester_id'] = (int) $filters['semester_id'];
        }
        if (!empty($filters['section_id'])) {
            $conditions[]          = 'ta.section_id = :section_id';
            $params[':section_id'] = (int) $filters['section_id'];
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY u.full_name ASC, p.program_name ASC, sem.semester_number ASC, sec.section_name ASC, sub.subject_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAssignmentById($assignmentId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM teacher_assignments WHERE assignment_id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $assignmentId]);
        return $stmt->fetch();
    }

    public function assignmentExists($programId, $semesterId, $sectionId, $subjectId, $excludeId = 0)
    {
        $sql = 'SELECT 1 FROM teacher_assignments
                WHERE program_id = :pid AND semester_id = :semid
                  AND section_id = :secid AND subject_id = :subid
                  AND assignment_id != :id
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
            ':subid' => (int) $subjectId,
            ':id'    => (int) $excludeId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function createAssignment($teacherId, $programId, $semesterId, $sectionId, $subjectId)
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO teacher_assignments (teacher_id, program_id, semester_id, section_id, subject_id)
             VALUES (:tid, :pid, :semid, :secid, :subid)'
        );
        $stmt->execute([
            ':tid'   => (int) $teacherId,
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
            ':subid' => (int) $subjectId,
        ]);
        return (int) $this->conn->lastInsertId();
    }

    public function updateAssignment($assignmentId, $teacherId, $programId, $semesterId, $sectionId, $subjectId)
    {
        $stmt = $this->conn->prepare(
            'UPDATE teacher_assignments
             SET teacher_id = :tid, program_id = :pid, semester_id = :semid, section_id = :secid, subject_id = :subid
             WHERE assignment_id = :id'
        );
        return $stmt->execute([
            ':tid'   => (int) $teacherId,
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
            ':subid' => (int) $subjectId,
            ':id'    => (int) $assignmentId,
        ]);
    }

    public function deleteAssignment($assignmentId)
    {
        $stmt = $this->conn->prepare('DELETE FROM teacher_assignments WHERE assignment_id = :id');
        $stmt->execute([':id' => (int) $assignmentId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Validate that a Program + Semester + Section (+ optional Subject) hierarchy is valid.
     */
    public function validateAcademicHierarchy($programId, $semesterId, $sectionId, $subjectId = 0)
    {
        $sem = $this->getSemesterById($semesterId);
        if (!$sem || (int) $sem['program_id'] !== (int) $programId) {
            return 'Selected semester does not belong to the selected program.';
        }

        $sec = $this->getSectionById($sectionId);
        if (!$sec || (int) $sec['program_id'] !== (int) $programId || (int) $sec['semester_id'] !== (int) $semesterId) {
            return 'Selected section does not belong to the selected program and semester.';
        }

        if ((int) $subjectId > 0) {
            $sub = $this->getSubjectById($subjectId);
            if (!$sub || (int) $sub['program_id'] !== (int) $programId) {
                return 'Selected subject does not belong to the selected program.';
            }
            if ($sub['semester_id'] !== null && (int) $sub['semester_id'] !== (int) $semesterId) {
                return 'Selected subject is assigned to a different semester.';
            }
        }

        return null;
    }

    /* ======================================================================
       6. TEACHER-SCOPED QUERIES & AUTHORIZATION CHECKS
       ====================================================================== */

    public function getTeacherAssignments($teacherId)
    {
        return $this->getAssignments(['teacher_id' => (int) $teacherId]);
    }

    public function getTeacherAssignedPrograms($teacherId)
    {
        $sql = 'SELECT DISTINCT p.program_id, p.program_name, p.program_code
                FROM teacher_assignments ta
                INNER JOIN programs p ON ta.program_id = p.program_id
                WHERE ta.teacher_id = :tid
                ORDER BY p.program_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':tid' => (int) $teacherId]);
        return $stmt->fetchAll();
    }

    public function getTeacherAssignedSemesters($teacherId, $programId)
    {
        $sql = 'SELECT DISTINCT sem.semester_id, sem.semester_number, sem.semester_name
                FROM teacher_assignments ta
                INNER JOIN semesters sem ON ta.semester_id = sem.semester_id
                WHERE ta.teacher_id = :tid AND ta.program_id = :pid
                ORDER BY sem.semester_number ASC, sem.semester_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':tid' => (int) $teacherId, ':pid' => (int) $programId]);
        return $stmt->fetchAll();
    }

    public function getTeacherAssignedSections($teacherId, $programId, $semesterId)
    {
        $sql = 'SELECT DISTINCT sec.section_id, sec.section_name
                FROM teacher_assignments ta
                INNER JOIN sections sec ON ta.section_id = sec.section_id
                WHERE ta.teacher_id = :tid AND ta.program_id = :pid AND ta.semester_id = :semid
                ORDER BY sec.section_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':tid' => (int) $teacherId, ':pid' => (int) $programId, ':semid' => (int) $semesterId]);
        return $stmt->fetchAll();
    }

    public function getTeacherAssignedSubjects($teacherId, $programId, $semesterId, $sectionId)
    {
        $sql = 'SELECT DISTINCT sub.subject_id, sub.subject_code, sub.subject_name
                FROM teacher_assignments ta
                INNER JOIN subjects sub ON ta.subject_id = sub.subject_id
                WHERE ta.teacher_id = :tid AND ta.program_id = :pid
                  AND ta.semester_id = :semid AND ta.section_id = :secid
                ORDER BY sub.subject_name ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':tid'   => (int) $teacherId,
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Server-side RBAC check: does this teacher hold an assignment for this exact class (+ optional subject)?
     */
    public function teacherHasClassAccess($teacherId, $programId, $semesterId, $sectionId, $subjectId = 0)
    {
        $sql = 'SELECT 1 FROM teacher_assignments
                WHERE teacher_id = :tid AND program_id = :pid
                  AND semester_id = :semid AND section_id = :secid';
        $params = [
            ':tid'   => (int) $teacherId,
            ':pid'   => (int) $programId,
            ':semid' => (int) $semesterId,
            ':secid' => (int) $sectionId,
        ];
        if ((int) $subjectId > 0) {
            $sql .= ' AND subject_id = :subid';
            $params[':subid'] = (int) $subjectId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Server-side RBAC check: does this student belong to any class assigned to this teacher?
     */
    public function teacherCanAccessStudent($teacherId, $studentId)
    {
        $sql = 'SELECT 1
                FROM students s
                INNER JOIN teacher_assignments ta
                    ON s.program_id = ta.program_id
                   AND s.semester_id = ta.semester_id
                   AND s.section_id = ta.section_id
                WHERE ta.teacher_id = :tid AND s.student_id = :sid
                LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':tid' => (int) $teacherId, ':sid' => (int) $studentId]);
        return (bool) $stmt->fetchColumn();
    }

    public function countPrograms()
    {
        return (int) $this->conn->query('SELECT COUNT(*) FROM programs')->fetchColumn();
    }

    public function countSubjects()
    {
        return (int) $this->conn->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    }
}
