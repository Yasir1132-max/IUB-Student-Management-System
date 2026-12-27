-- Preserve all existing attendance rows while enforcing subject-wise daily uniqueness.
-- Preflight before applying: this must return no rows for non-NULL academic context.
-- SELECT student_id, section_id, subject_id, `date`, COUNT(*) AS row_count
-- FROM attendance
-- WHERE section_id IS NOT NULL AND subject_id IS NOT NULL
-- GROUP BY student_id, section_id, subject_id, `date`
-- HAVING COUNT(*) > 1;

USE student_management_system;

SET @attendance_unique_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'attendance'
      AND index_name = 'uq_attendance_student_section_subject_date'
);

SET @attendance_unique_index_ddl = IF(
    @attendance_unique_index_exists = 0,
    'ALTER TABLE attendance ADD UNIQUE INDEX uq_attendance_student_section_subject_date (student_id, section_id, subject_id, `date`)',
    'SELECT 1'
);

PREPARE attendance_unique_index_statement FROM @attendance_unique_index_ddl;
EXECUTE attendance_unique_index_statement;
DEALLOCATE PREPARE attendance_unique_index_statement;
