-- ============================================================================
-- Academic Structure Migration: Programs, Semesters, Sections, Subjects &
-- Teacher Assignments (Preserves existing users, students, teachers, attendance, grades)
-- ============================================================================

USE student_management_system;

-- 1. Programs Table
CREATE TABLE IF NOT EXISTS programs (
    program_id INT AUTO_INCREMENT PRIMARY KEY,
    program_name VARCHAR(120) NOT NULL,
    program_code VARCHAR(30) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_programs_name UNIQUE (program_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Semesters Table (linked to Programs)
CREATE TABLE IF NOT EXISTS semesters (
    semester_id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    semester_number INT NOT NULL,
    semester_name VARCHAR(50) NOT NULL,
    CONSTRAINT uq_program_semester UNIQUE (program_id, semester_name),
    CONSTRAINT fk_semesters_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_semesters_program_id ON semesters (program_id) USING BTREE;

-- 3. Sections Table (linked to Programs and Semesters)
CREATE TABLE IF NOT EXISTS sections (
    section_id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    semester_id INT NOT NULL,
    section_name VARCHAR(50) NOT NULL,
    CONSTRAINT uq_academic_section UNIQUE (program_id, semester_id, section_name),
    CONSTRAINT fk_sections_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_sections_semester FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_sections_program_id ON sections (program_id) USING BTREE;
CREATE INDEX idx_sections_semester_id ON sections (semester_id) USING BTREE;

-- 4. Subjects Table (linked to Programs and optional Semesters)
CREATE TABLE IF NOT EXISTS subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    semester_id INT NULL,
    subject_code VARCHAR(30) NULL,
    subject_name VARCHAR(120) NOT NULL,
    CONSTRAINT fk_subjects_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_subjects_semester FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_subjects_program_id ON subjects (program_id) USING BTREE;
CREATE INDEX idx_subjects_semester_id ON subjects (semester_id) USING BTREE;

-- 5. Teacher Assignments Table
CREATE TABLE IF NOT EXISTS teacher_assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    program_id INT NOT NULL,
    semester_id INT NOT NULL,
    section_id INT NOT NULL,
    subject_id INT NOT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_class_subject_assignment UNIQUE (program_id, semester_id, section_id, subject_id),
    CONSTRAINT fk_ta_teacher FOREIGN KEY (teacher_id)
        REFERENCES teachers (teacher_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_ta_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_ta_semester FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_ta_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_ta_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_ta_teacher_id ON teacher_assignments (teacher_id) USING BTREE;
CREATE INDEX idx_ta_program_id ON teacher_assignments (program_id) USING BTREE;
CREATE INDEX idx_ta_semester_id ON teacher_assignments (semester_id) USING BTREE;
CREATE INDEX idx_ta_section_id ON teacher_assignments (section_id) USING BTREE;
CREATE INDEX idx_ta_subject_id ON teacher_assignments (subject_id) USING BTREE;

-- 6. Safely extend students table with nullable academic FKs & roll_number
ALTER TABLE students
    ADD COLUMN program_id INT NULL AFTER user_id,
    ADD COLUMN semester_id INT NULL AFTER program_id,
    ADD COLUMN section_id INT NULL AFTER semester_id,
    ADD COLUMN roll_number VARCHAR(50) NULL AFTER section_id,
    ADD CONSTRAINT uq_class_roll_number UNIQUE (program_id, semester_id, section_id, roll_number),
    ADD CONSTRAINT fk_students_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT fk_students_semester FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT fk_students_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id) ON DELETE RESTRICT ON UPDATE CASCADE;

CREATE INDEX idx_students_program_id ON students (program_id) USING BTREE;
CREATE INDEX idx_students_semester_id ON students (semester_id) USING BTREE;
CREATE INDEX idx_students_section_id ON students (section_id) USING BTREE;

-- 7. Safely extend attendance table with optional section_id and subject_id
ALTER TABLE attendance
    ADD COLUMN section_id INT NULL AFTER teacher_id,
    ADD COLUMN subject_id INT NULL AFTER section_id,
    ADD CONSTRAINT fk_attendance_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_attendance_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id) ON DELETE SET NULL ON UPDATE CASCADE;

CREATE INDEX idx_attendance_section_id ON attendance (section_id) USING BTREE;
CREATE INDEX idx_attendance_subject_id ON attendance (subject_id) USING BTREE;

-- 8. Safely extend grades table with optional section_id and subject_id
ALTER TABLE grades
    ADD COLUMN section_id INT NULL AFTER teacher_id,
    ADD COLUMN subject_id INT NULL AFTER section_id,
    ADD CONSTRAINT fk_grades_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_grades_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id) ON DELETE SET NULL ON UPDATE CASCADE;

CREATE INDEX idx_grades_section_id ON grades (section_id) USING BTREE;
CREATE INDEX idx_grades_subject_id ON grades (subject_id) USING BTREE;
