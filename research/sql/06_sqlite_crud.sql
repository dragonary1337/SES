-- Task 5.2: SQLite. Run with the sqlite3 command line (sqlite3 ses_crud_demo.db) or DB Browser for SQLite.
CREATE TABLE students (
    student_id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_no TEXT NOT NULL UNIQUE,
    first_name TEXT NOT NULL,
    last_name  TEXT NOT NULL,
    year_level INTEGER NOT NULL CHECK (year_level BETWEEN 1 AND 5),
    status TEXT NOT NULL DEFAULT 'Active' CHECK (status IN ('Active', 'Inactive', 'Graduated', 'Dropped'))
);
INSERT INTO students (student_no, first_name, last_name, year_level)
VALUES ('2025-001', 'Jamie', 'Santos', 1), ('2025-002', 'Casey', 'Rivera', 2), ('2025-003', 'Robin', 'Lee', 1);
SELECT * FROM students;
UPDATE students SET year_level = 2 WHERE student_no = '2025-003';
DELETE FROM students WHERE student_no = '2025-002';
SELECT * FROM students;
