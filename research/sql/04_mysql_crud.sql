-- Task 5.2: MySQL / MariaDB
CREATE DATABASE ses_crud_demo;
USE ses_crud_demo;
CREATE TABLE students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(10) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name  VARCHAR(50) NOT NULL,
    year_level TINYINT NOT NULL CHECK (year_level BETWEEN 1 AND 5),
    status ENUM('Active','Inactive','Graduated','Dropped') NOT NULL DEFAULT 'Active'
);
INSERT INTO students (student_no, first_name, last_name, year_level)
VALUES ('2025-001', 'Jamie', 'Santos', 1), ('2025-002', 'Casey', 'Rivera', 2), ('2025-003', 'Robin', 'Lee', 1);
SELECT * FROM students;
UPDATE students SET year_level = 2 WHERE student_no = '2025-003';
DELETE FROM students WHERE student_no = '2025-002';
SELECT * FROM students;
