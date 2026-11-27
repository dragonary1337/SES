-- Task 2.2 (steps 1-6): database, sample tables, roles, users, GRANT, SHOW GRANTS, REVOKE
-- Run as an administrative account (e.g., root) on MySQL 8.0 or later.
CREATE DATABASE ses_research_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ses_research_db;
CREATE TABLE students (
    student_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(10) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name  VARCHAR(50) NOT NULL,
    year_level TINYINT UNSIGNED NOT NULL,
    status ENUM('Active','Inactive','Graduated','Dropped') NOT NULL DEFAULT 'Active',
    CONSTRAINT chk_students_year CHECK (year_level BETWEEN 1 AND 5)
) ENGINE=InnoDB;
CREATE TABLE enrollments (
    enrollment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    section_code VARCHAR(10) NOT NULL,
    status ENUM('Enrolled','Dropped','Completed') NOT NULL DEFAULT 'Enrolled',
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id) REFERENCES students (student_id)
) ENGINE=InnoDB;
CREATE TABLE payments (
    payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_datetime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_payments_amount CHECK (amount > 0),
    CONSTRAINT fk_payments_student FOREIGN KEY (student_id) REFERENCES students (student_id)
) ENGINE=InnoDB;
INSERT INTO students (student_no, first_name, last_name, year_level)
VALUES ('2025-001', 'Jamie', 'Santos', 1), ('2025-002', 'Casey', 'Rivera', 2), ('2025-003', 'Robin', 'Lee', 1);
SHOW TABLES;
CREATE ROLE 'ses_admin', 'ses_staff', 'ses_guest';
CREATE USER 'dba_admin'@'localhost' IDENTIFIED BY 'Adm1n#Demo2026';
CREATE USER 'registrar01'@'localhost' IDENTIFIED BY 'Staff#Demo2026';
CREATE USER 'viewer01'@'localhost' IDENTIFIED BY 'View#Demo2026';
GRANT ALL PRIVILEGES ON ses_research_db.* TO 'ses_admin';
GRANT SELECT, INSERT, UPDATE, DELETE ON ses_research_db.students TO 'ses_staff';
GRANT SELECT, INSERT, UPDATE, DELETE ON ses_research_db.enrollments TO 'ses_staff';
GRANT SELECT, INSERT ON ses_research_db.payments TO 'ses_staff';
GRANT SELECT ON ses_research_db.* TO 'ses_guest';
GRANT 'ses_admin' TO 'dba_admin'@'localhost';
GRANT 'ses_staff' TO 'registrar01'@'localhost';
GRANT 'ses_guest' TO 'viewer01'@'localhost';
SET DEFAULT ROLE ALL TO 'dba_admin'@'localhost', 'registrar01'@'localhost', 'viewer01'@'localhost';
SHOW GRANTS FOR 'ses_staff';
SHOW GRANTS FOR 'registrar01'@'localhost' USING 'ses_staff';
SHOW GRANTS FOR 'viewer01'@'localhost' USING 'ses_guest';
REVOKE DELETE ON ses_research_db.enrollments FROM 'ses_staff';
SHOW GRANTS FOR 'ses_staff';
