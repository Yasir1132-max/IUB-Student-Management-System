-- ============================================================================
-- Student Management System (SMS) - Complete Database Schema
-- Includes Core SDD Entities and Normalized Academic Structure
-- ============================================================================

CREATE DATABASE IF NOT EXISTS student_management_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE student_management_system;

-- ----------------------------------------------------------------------------
-- 1. Users Table (SDD 2.1.1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Teacher', 'Student') NOT NULL,
    phone CHAR(11) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_phone_length CHECK (CHAR_LENGTH(phone) = 11)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Programs Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS programs (
    program_id INT AUTO_INCREMENT PRIMARY KEY,
    program_name VARCHAR(120) NOT NULL,
    program_code VARCHAR(30) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_programs_name UNIQUE (program_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Semesters Table (linked to Programs)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 4. Sections Table (linked to Programs and Semesters)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 5. Subjects Table (linked to Programs and optional Semesters)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 6. Students Table (SDD 2.1.2 + Academic Class & Roll Number)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    program_id INT NULL,
    semester_id INT NULL,
    section_id INT NULL,
    roll_number VARCHAR(50) NULL,
    class VARCHAR(50) NOT NULL,
    enrollment_date DATE NOT NULL,
    CONSTRAINT uq_students_user UNIQUE (user_id),
    CONSTRAINT uq_class_roll_number UNIQUE (program_id, semester_id, section_id, roll_number),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_students_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_students_semester FOREIGN KEY (semester_id)
        REFERENCES semesters (semester_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_students_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_students_user_id ON students (user_id) USING BTREE;
CREATE INDEX idx_students_program_id ON students (program_id) USING BTREE;
CREATE INDEX idx_students_semester_id ON students (semester_id) USING BTREE;
CREATE INDEX idx_students_section_id ON students (section_id) USING BTREE;

-- ----------------------------------------------------------------------------
-- 7. Teachers Table (SDD 2.1.3)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    department VARCHAR(120) NOT NULL DEFAULT '',
    joining_date DATE NOT NULL,
    CONSTRAINT uq_teachers_user UNIQUE (user_id),
    CONSTRAINT fk_teachers_user FOREIGN KEY (user_id)
        REFERENCES users (user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_teachers_user_id ON teachers (user_id) USING BTREE;

-- ----------------------------------------------------------------------------
-- 8. Teacher Assignments Table
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 9. Attendance Table (SDD 2.1.4)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT NOT NULL,
    section_id INT NULL,
    subject_id INT NULL,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    CONSTRAINT fk_attendance_student FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_attendance_teacher FOREIGN KEY (teacher_id)
        REFERENCES teachers (teacher_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_attendance_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_attendance_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_attendance_student_id ON attendance (student_id) USING BTREE;
CREATE INDEX idx_attendance_teacher_id ON attendance (teacher_id) USING BTREE;
CREATE INDEX idx_attendance_section_id ON attendance (section_id) USING BTREE;
CREATE INDEX idx_attendance_subject_id ON attendance (subject_id) USING BTREE;
CREATE UNIQUE INDEX uq_attendance_student_section_subject_date
    ON attendance (student_id, section_id, subject_id, date);

-- ----------------------------------------------------------------------------
-- 10. Grades Table (SDD 2.1.5)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT NOT NULL,
    section_id INT NULL,
    subject_id INT NULL,
    subject VARCHAR(100) NOT NULL,
    marks INT NOT NULL,
    CONSTRAINT chk_grades_marks CHECK (marks >= 0 AND marks <= 100),
    CONSTRAINT fk_grades_student FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_grades_teacher FOREIGN KEY (teacher_id)
        REFERENCES teachers (teacher_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_grades_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_grades_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_grades_student_id ON grades (student_id) USING BTREE;
CREATE INDEX idx_grades_teacher_id ON grades (teacher_id) USING BTREE;
CREATE INDEX idx_grades_section_id ON grades (section_id) USING BTREE;
CREATE INDEX idx_grades_subject_id ON grades (subject_id) USING BTREE;
