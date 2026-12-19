-- Add Department to existing teacher profiles.
-- Run once for databases created before this field was introduced.
USE student_management_system;

ALTER TABLE teachers
    ADD COLUMN department VARCHAR(120) NOT NULL DEFAULT '' AFTER subject;
