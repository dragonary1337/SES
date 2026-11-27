-- Run while connected as viewer01 (guest role): reading works, writing is refused.
USE ses_research_db;
SELECT CURRENT_USER(), CURRENT_ROLE();
SELECT student_no, first_name, last_name, status FROM students;
INSERT INTO students (student_no, first_name, last_name, year_level) VALUES ('2025-099', 'Test', 'Guest', 1);
DELETE FROM payments;
