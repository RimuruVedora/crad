-- CRAD Database Schema
-- Created for Student Management System
-- Modules: Prerequisites and Grade Weighting

CREATE DATABASE IF NOT EXISTS crad_sms;
USE crad_sms;

-- Programs table
CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_code VARCHAR(20) NOT NULL UNIQUE,
    program_name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL UNIQUE,
    subject_name VARCHAR(100) NOT NULL,
    program_id INT,
    credits INT DEFAULT 3,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
);

-- Prerequisites table (Module 1)
CREATE TABLE prerequisites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    prerequisite_subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (prerequisite_subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_prerequisite (subject_id, prerequisite_subject_id)
);

-- Grade components table (Module 2) - Subject-specific components
CREATE TABLE grade_components (
    id INT AUTO_INCREMENT PRIMARY KEY,
    component_name VARCHAR(50) NOT NULL,
    description TEXT,
    subject_id INT NULL, -- NULL for default/global components, specific ID for subject-specific
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_component_per_subject (component_name, subject_id)
);

-- Grade weighting configurations (Module 2)
CREATE TABLE grade_weightings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    subject_id INT NOT NULL,
    component_id INT NOT NULL,
    weight_percentage DECIMAL(5,2) NOT NULL CHECK (weight_percentage >= 0 AND weight_percentage <= 100),
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_by VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (component_id) REFERENCES grade_components(id) ON DELETE CASCADE,
    UNIQUE KEY unique_weighting (program_id, subject_id, component_id)
);

-- Insert default programs
INSERT INTO programs (program_code, program_name, description) VALUES
('OJT', 'On-the-Job Training', 'Practical work experience program'),
('PRAC101', 'Practicum 101', 'Basic practicum course');

-- Insert default subjects
INSERT INTO subjects (subject_code, subject_name, program_id) VALUES
('CAPS101', 'Capstone 101', 1),
('ITE101', 'IT Elective 101', 1),
('PRAC101', 'Practicum 101', 2),
('CAP102', 'Capstone 102', 1),
('ITE102', 'IT Elective 102', 1),
('PRAC102', 'Practicum 102', 2);

-- Insert default grade components (templates - subject_id is NULL)
INSERT INTO grade_components (component_name, description, subject_id, is_default) VALUES
('Attendance/Participation', 'Class attendance and participation', NULL, TRUE),
('Quiz/Assignment', 'Quizzes and assignments', NULL, TRUE),
('Project', 'Course projects and practical work', NULL, TRUE),
('Final Exam', 'Final examination', NULL, TRUE),
('Midterm Exam', 'Midterm examination', NULL, TRUE),
('Laboratory', 'Laboratory exercises and reports', NULL, FALSE),
('Presentation', 'Oral presentations', NULL, FALSE);

-- Insert subject-specific grade components for CAPS101 (subject_id = 1)
INSERT INTO grade_components (component_name, description, subject_id, is_default) VALUES
('Attendance/Participation', 'Class attendance and participation for CAPS101', 1, FALSE),
('Quiz/Assignment', 'Quizzes and assignments for CAPS101', 1, FALSE),
('Project', 'Course projects and practical work for CAPS101', 1, FALSE),
('Final Exam', 'Final examination for CAPS101', 1, FALSE);

-- Insert sample prerequisites
INSERT INTO prerequisites (subject_id, prerequisite_subject_id) VALUES
(1, 4), -- CAPS101 requires CAP102
(2, 5), -- ITE101 requires ITE102
(3, 6); -- PRAC101 requires PRAC102

-- Insert sample grade weightings (using subject-specific component IDs 8-11 for CAPS101)
INSERT INTO grade_weightings (program_id, subject_id, component_id, weight_percentage, status) VALUES
(1, 1, 8, 10.00, 'published'), -- CAPS101: Attendance 10% (component_id 8)
(1, 1, 9, 20.00, 'published'), -- CAPS101: Quiz/Assignment 20% (component_id 9)
(1, 1, 10, 30.00, 'published'), -- CAPS101: Project 30% (component_id 10)
(1, 1, 11, 40.00, 'published'); -- CAPS101: Final Exam 40% (component_id 11)

-- Create indexes for better performance
CREATE INDEX idx_subjects_program ON subjects(program_id);
CREATE INDEX idx_prerequisites_subject ON prerequisites(subject_id);
CREATE INDEX idx_prerequisites_prerequisite ON prerequisites(prerequisite_subject_id);
CREATE INDEX idx_grade_components_subject ON grade_components(subject_id);
CREATE INDEX idx_grade_weightings_program_subject ON grade_weightings(program_id, subject_id);
CREATE INDEX idx_grade_weightings_status ON grade_weightings(status);
