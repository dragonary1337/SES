-- Task 5.2: Microsoft SQL Server (T-SQL).
-- Run in SSMS, SQL Server Express, or an online SQL Server editor.
CREATE DATABASE ses_crud_demo;
GO
USE ses_crud_demo;
GO
CREATE TABLE students (
    student_id INT IDENTITY(1,1) PRIMARY KEY,
    student_no VARCHAR(10) NOT NULL UNIQUE,
    first_name NVARCHAR(50) NOT NULL,
    last_name  NVARCHAR(50) NOT NULL,
    year_level TINYINT NOT NULL CHECK (year_level BETWEEN 1 AND 5),
    status VARCHAR(10) NOT NULL DEFAULT 'Active'
        CHECK (status IN ('Active', 'Inactive', 'Graduated', 'Dropped'))
);
INSERT INTO students (student_no, first_name, last_name, year_level)
VALUES ('2025-001', N'Jamie', N'Santos', 1), ('2025-002', N'Casey', N'Rivera', 2), ('2025-003', N'Robin', N'Lee', 1);
SELECT * FROM students;
UPDATE students SET year_level = 2 WHERE student_no = '2025-003';
DELETE FROM students WHERE student_no = '2025-002';
SELECT * FROM students;
GO
