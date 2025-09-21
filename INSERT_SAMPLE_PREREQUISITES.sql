-- Insert sample prerequisites to test the N/A functionality
-- Run this in phpMyAdmin to add some sample data

-- First, let's see what subjects we have
-- SELECT * FROM subjects;

-- Insert sample prerequisites (adjust IDs based on your actual subject IDs)
-- These assume the subjects exist with these IDs - check your subjects table first

-- Example: CAPS101 (ID 1) requires CAP102 (ID 4)
INSERT INTO prerequisites (subject_id, prerequisite_subject_id) VALUES
(1, 4); -- CAPS101 requires CAP102

-- Example: ITE101 (ID 2) requires ITE102 (ID 5)  
INSERT INTO prerequisites (subject_id, prerequisite_subject_id) VALUES
(2, 5); -- ITE101 requires ITE102

-- Leave PRAC101 (ID 3) without prerequisites to test N/A display

-- To check what was inserted:
-- SELECT * FROM prerequisites;

-- To see the full prerequisite data as the API returns it:
-- SELECT 
--     s.id as subject_id,
--     s.subject_code,
--     s.subject_name,
--     GROUP_CONCAT(ps.subject_code ORDER BY ps.subject_code SEPARATOR ', ') as prerequisites
-- FROM subjects s
-- LEFT JOIN prerequisites pr ON s.id = pr.subject_id
-- LEFT JOIN subjects ps ON pr.prerequisite_subject_id = ps.id
-- WHERE s.status = 'active'
-- GROUP BY s.id, s.subject_code, s.subject_name
-- ORDER BY s.subject_name;
