-- Session B (registrar01). Waits at most 3 seconds for a table lock.
USE ses_research_db;
SET SESSION lock_wait_timeout = 3;
SELECT COUNT(*) AS read_during_shared_lock FROM students;
INSERT INTO students (student_no, first_name, last_name, year_level) VALUES ('2025-005', 'Noah', 'Villanueva', 3);
SELECT SLEEP(4) AS wait_for_session_a;
SELECT COUNT(*) AS read_during_exclusive_lock FROM payments;
SELECT SLEEP(4) AS wait_for_unlock;
SELECT payment_id, student_id, amount FROM payments;
