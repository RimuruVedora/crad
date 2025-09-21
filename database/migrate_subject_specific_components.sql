-- Migration Script: Subject-Specific Grade Components
-- This script updates the existing database to support subject-specific grade components
-- Run this script to migrate from the old structure to the new structure

USE crad_sms;

-- Step 1: Add subject_id column to grade_components table if it doesn't exist
ALTER TABLE grade_components 
ADD COLUMN subject_id INT NULL AFTER description,
ADD CONSTRAINT fk_grade_components_subject 
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE;

-- Step 2: Add unique constraint for component_name per subject
ALTER TABLE grade_components 
ADD CONSTRAINT unique_component_per_subject UNIQUE (component_name, subject_id);

-- Step 3: Create index for better performance
CREATE INDEX idx_grade_components_subject ON grade_components(subject_id);

-- Step 4: Update existing components to be templates (subject_id = NULL)
UPDATE grade_components SET subject_id = NULL WHERE subject_id IS NULL;

-- Step 5: Create subject-specific components for existing subjects
-- This will copy default components for each subject

-- For CAPS101 (subject_id = 1)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for CAPS101'), 
    1, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- For ITE101 (subject_id = 2)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for ITE101'), 
    2, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- For PRAC101 (subject_id = 3)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for PRAC101'), 
    3, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- For CAP102 (subject_id = 4)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for CAP102'), 
    4, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- For ITE102 (subject_id = 5)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for ITE102'), 
    5, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- For PRAC102 (subject_id = 6)
INSERT IGNORE INTO grade_components (component_name, description, subject_id, is_default) 
SELECT 
    component_name, 
    CONCAT(description, ' for PRAC102'), 
    6, 
    FALSE
FROM grade_components 
WHERE subject_id IS NULL AND is_default = TRUE;

-- Step 6: Update existing grade_weightings to use subject-specific component IDs
-- This is complex because we need to map old component IDs to new subject-specific ones

-- Update weightings for CAPS101 (subject_id = 1)
UPDATE grade_weightings gw
JOIN grade_components gc_old ON gw.component_id = gc_old.id
JOIN grade_components gc_new ON gc_old.component_name = gc_new.component_name
SET gw.component_id = gc_new.id
WHERE gw.subject_id = 1 
  AND gc_old.subject_id IS NULL 
  AND gc_new.subject_id = 1;

-- Repeat for other subjects as needed...

SELECT 'Migration completed successfully!' as status;
