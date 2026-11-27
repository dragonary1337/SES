-- Session A (dba_admin). Start this first, then start Session B about one second later.
USE ses_research_db;
LOCK TABLES students READ;
SELECT COUNT(*) AS students_visible FROM students;
INSERT INTO students (student_no, first_name, last_name, year_level) VALUES ('2025-004', 'Ari', 'Navarro', 2);
SELECT SLEEP(6) AS holding_shared_read_lock;
UNLOCK TABLES;
LOCK TABLES payments WRITE;
INSERT INTO payments (student_id, amount) VALUES (1, 1500.00);
SELECT SLEEP(8) AS holding_exclusive_write_lock;
UNLOCK TABLES;
