-- University of Saint Freya - Student Enrollment System
-- Schema, transactional routines, integrity triggers, indexes, and demo data
-- aligned with the Laravel migrations.
-- DBMS: MySQL 8 / MariaDB 10.11
--
-- Run against a new database. This script does not drop existing databases
-- or tables. Laravel migrations remain the application's schema source.

CREATE DATABASE IF NOT EXISTS student_enrollment_system_copy_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE student_enrollment_system_copy_db;

-- Nine core SES business tables plus the users account table and Laravel framework-support tables (18 tables total).
-- SES has no login or registration screen: the account switcher selects an Active user.
-- role 'Admin' manages school data and accounts; role 'Staff' manages school data (students, academic setup,
-- enrollments, payments) but not accounts; role 'User' can only view school data.

CREATE TABLE departments (
    department_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_code VARCHAR(10) NOT NULL UNIQUE,
    department_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE programs (
    program_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    program_code VARCHAR(10) NOT NULL UNIQUE,
    program_name VARCHAR(100) NOT NULL UNIQUE,
    department_id BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_programs_department FOREIGN KEY (department_id)
        REFERENCES departments (department_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subjects (
    subject_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(10) NOT NULL UNIQUE,
    subject_name VARCHAR(100) NOT NULL,
    units DECIMAL(2,1) NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    CONSTRAINT chk_subjects_units CHECK (units > 0),
    CONSTRAINT fk_subjects_department FOREIGN KEY (department_id)
        REFERENCES departments (department_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE instructors (
    instructor_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NULL UNIQUE,
    department_id BIGINT UNSIGNED NULL,
    CONSTRAINT fk_instructors_department FOREIGN KEY (department_id)
        REFERENCES departments (department_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE students (
    student_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(10) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) NULL,
    last_name VARCHAR(50) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NULL,
    email VARCHAR(100) NULL UNIQUE,
    contact_no VARCHAR(20) NULL,
    program_id BIGINT UNSIGNED NULL,
    year_level TINYINT UNSIGNED NOT NULL,
    status ENUM('Active', 'Inactive', 'Graduated', 'Dropped') NOT NULL DEFAULT 'Active',
    date_registered TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_students_year CHECK (year_level BETWEEN 1 AND 5),
    CONSTRAINT fk_students_program FOREIGN KEY (program_id)
        REFERENCES programs (program_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_students_status_registered (status, date_registered)
) ENGINE=InnoDB;

CREATE TABLE sections (
    section_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_code VARCHAR(10) NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    instructor_id BIGINT UNSIGNED NULL,
    school_year VARCHAR(9) NOT NULL,
    semester ENUM('1st', '2nd', 'Summer') NOT NULL,
    schedule_day VARCHAR(10) NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    room VARCHAR(10) NULL,
    max_capacity INT UNSIGNED NOT NULL DEFAULT 40,
    CONSTRAINT uq_sections_term UNIQUE (section_code, school_year, semester),
    CONSTRAINT chk_sections_capacity CHECK (max_capacity > 0),
    CONSTRAINT chk_sections_time CHECK (
        start_time IS NULL OR end_time IS NULL OR end_time > start_time
    ),
    CONSTRAINT fk_sections_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (subject_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_sections_instructor FOREIGN KEY (instructor_id)
        REFERENCES instructors (instructor_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_sections_term (school_year, semester, section_code)
) ENGINE=InnoDB;

CREATE TABLE payment_methods (
    payment_method_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    method_name VARCHAR(50) NOT NULL UNIQUE,
    method_available BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NULL,
    last_name VARCHAR(50) NULL,
    role ENUM('Admin', 'Staff', 'User') NOT NULL DEFAULT 'User',
    status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    last_login TIMESTAMP NULL,
    two_factor_secret TEXT NULL,
    two_factor_recovery_codes TEXT NULL,
    two_factor_confirmed_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    INDEX sessions_user_id_index (user_id),
    INDEX sessions_last_activity_index (last_activity)
) ENGINE=InnoDB;

CREATE TABLE cache (
    `key` VARCHAR(255) NOT NULL PRIMARY KEY,
    value MEDIUMTEXT NOT NULL,
    expiration BIGINT NOT NULL,
    INDEX cache_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE cache_locks (
    `key` VARCHAR(255) NOT NULL PRIMARY KEY,
    owner VARCHAR(255) NOT NULL,
    expiration BIGINT NOT NULL,
    INDEX cache_locks_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    INDEX jobs_queue_index (queue)
) ENGINE=InnoDB;

CREATE TABLE job_batches (
    id VARCHAR(255) NOT NULL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL
) ENGINE=InnoDB;

CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection VARCHAR(255) NOT NULL,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX failed_jobs_connection_queue_failed_at_index (connection, queue, failed_at)
) ENGINE=InnoDB;

CREATE TABLE passkeys (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    credential_id VARCHAR(255) NOT NULL UNIQUE,
    credential JSON NOT NULL,
    last_used_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT fk_passkeys_user FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    INDEX passkeys_user_id_index (user_id)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
    enrollment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    section_id BIGINT UNSIGNED NOT NULL,
    enrollment_datetime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Enrolled', 'Dropped', 'Completed') NOT NULL DEFAULT 'Enrolled',
    processed_by BIGINT UNSIGNED NULL,
    CONSTRAINT uq_enrollments UNIQUE (student_id, section_id),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_enrollments_section FOREIGN KEY (section_id)
        REFERENCES sections (section_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_enrollments_user FOREIGN KEY (processed_by)
        REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_enrollments_student_status (student_id, status),
    INDEX idx_enrollments_section_status (section_id, status)
) ENGINE=InnoDB;

CREATE TABLE payments (
    payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    school_year VARCHAR(9) NOT NULL,
    semester ENUM('1st', '2nd', 'Summer') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method_id BIGINT UNSIGNED NOT NULL,
    payment_datetime TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    recorded_by BIGINT UNSIGNED NULL,
    CONSTRAINT chk_payments_amount CHECK (amount > 0),
    CONSTRAINT fk_payments_student FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_method FOREIGN KEY (payment_method_id)
        REFERENCES payment_methods (payment_method_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_user FOREIGN KEY (recorded_by)
        REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_payments_student_term (student_id, school_year, semester)
) ENGINE=InnoDB;

-- MySQL/MariaDB stored functions, transactional procedures, and integrity triggers.
-- DELIMITER is interpreted by the MySQL command-line client and Workbench.
DELIMITER $$

CREATE FUNCTION fn_available_slots(p_section_id BIGINT UNSIGNED)
RETURNS INT
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_available_slots INT DEFAULT 0;

    SELECT COALESCE(MAX(sec.max_capacity), 0) - COUNT(e.enrollment_id)
    INTO v_available_slots
    FROM sections sec
    LEFT JOIN enrollments e
        ON e.section_id = sec.section_id AND e.status = 'Enrolled'
    WHERE sec.section_id = p_section_id;

    RETURN GREATEST(v_available_slots, 0);
END$$

CREATE FUNCTION fn_total_paid(
    p_student_id BIGINT UNSIGNED,
    p_school_year VARCHAR(9),
    p_semester VARCHAR(10)
)
RETURNS DECIMAL(12, 2)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12, 2) DEFAULT 0;

    SELECT COALESCE(SUM(amount), 0)
    INTO v_total
    FROM payments
    WHERE student_id = p_student_id
      AND school_year = p_school_year
      AND semester = p_semester;

    RETURN v_total;
END$$

CREATE FUNCTION fn_total_units(
    p_student_id BIGINT UNSIGNED,
    p_school_year VARCHAR(9),
    p_semester VARCHAR(10)
)
RETURNS DECIMAL(7, 1)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(7, 1) DEFAULT 0;

    SELECT COALESCE(SUM(sub.units), 0)
    INTO v_total
    FROM enrollments e
    JOIN sections sec ON sec.section_id = e.section_id
    JOIN subjects sub ON sub.subject_id = sec.subject_id
    WHERE e.student_id = p_student_id
      AND e.status = 'Enrolled'
      AND sec.school_year = p_school_year
      AND sec.semester = p_semester;

    RETURN v_total;
END$$

CREATE PROCEDURE sp_enroll_student(
    IN p_student_id BIGINT UNSIGNED,
    IN p_section_id BIGINT UNSIGNED,
    IN p_processed_by BIGINT UNSIGNED
)
BEGIN
    DECLARE v_student_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_capacity INT DEFAULT NULL;
    DECLARE v_existing_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_existing_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_enrolled_count INT DEFAULT 0;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_existing_id = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status INTO v_student_status
    FROM students
    WHERE student_id = p_student_id
    FOR UPDATE;

    IF v_student_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Student does not exist.';
    END IF;

    IF v_student_status <> 'Active' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active students may enroll.';
    END IF;

    SELECT max_capacity INTO v_capacity
    FROM sections
    WHERE section_id = p_section_id
    FOR UPDATE;

    IF v_capacity IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Section does not exist.';
    END IF;

    SELECT enrollment_id, status
    INTO v_existing_id, v_existing_status
    FROM enrollments
    WHERE student_id = p_student_id AND section_id = p_section_id
    FOR UPDATE;

    IF v_existing_status = 'Enrolled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Student is already enrolled in this section.';
    END IF;

    SELECT COUNT(*) INTO v_enrolled_count
    FROM enrollments
    WHERE section_id = p_section_id AND status = 'Enrolled';

    IF v_enrolled_count >= v_capacity THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected section is full.';
    END IF;

    IF v_existing_id IS NULL THEN
        INSERT INTO enrollments (student_id, section_id, status, processed_by)
        VALUES (p_student_id, p_section_id, 'Enrolled', p_processed_by);
    ELSE
        UPDATE enrollments
        SET status = 'Enrolled',
            enrollment_datetime = CURRENT_TIMESTAMP,
            processed_by = p_processed_by
        WHERE enrollment_id = v_existing_id;
    END IF;

    COMMIT;
END$$

CREATE PROCEDURE sp_drop_enrollment(
    IN p_enrollment_id BIGINT UNSIGNED,
    IN p_processed_by BIGINT UNSIGNED
)
BEGIN
    DECLARE v_status VARCHAR(20) DEFAULT NULL;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_status = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status INTO v_status
    FROM enrollments
    WHERE enrollment_id = p_enrollment_id
    FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enrollment does not exist.';
    END IF;

    IF v_status <> 'Enrolled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only an active enrollment can be dropped.';
    END IF;

    UPDATE enrollments
    SET status = 'Dropped', processed_by = p_processed_by
    WHERE enrollment_id = p_enrollment_id;

    COMMIT;
END$$

CREATE PROCEDURE sp_record_payment(
    IN p_student_id BIGINT UNSIGNED,
    IN p_school_year VARCHAR(9),
    IN p_semester VARCHAR(10),
    IN p_amount DECIMAL(10, 2),
    IN p_payment_method_id BIGINT UNSIGNED,
    IN p_recorded_by BIGINT UNSIGNED
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    INSERT INTO payments (
        student_id, school_year, semester, amount, payment_method_id, recorded_by
    )
    VALUES (
        p_student_id, p_school_year, p_semester, p_amount, p_payment_method_id, p_recorded_by
    );

    COMMIT;
END$$

CREATE TRIGGER trg_enrollments_before_insert
BEFORE INSERT ON enrollments
FOR EACH ROW
BEGIN
    DECLARE v_capacity INT DEFAULT NULL;
    DECLARE v_enrolled_count INT DEFAULT 0;

    IF NEW.status = 'Enrolled' THEN
        IF NOT EXISTS (
            SELECT 1 FROM students
            WHERE student_id = NEW.student_id AND status = 'Active'
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active students may enroll.';
        END IF;

        SELECT max_capacity INTO v_capacity
        FROM sections
        WHERE section_id = NEW.section_id
        FOR UPDATE;

        SELECT COUNT(*) INTO v_enrolled_count
        FROM enrollments
        WHERE section_id = NEW.section_id AND status = 'Enrolled';

        IF v_capacity IS NULL OR v_enrolled_count >= v_capacity THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected section is full or unavailable.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_enrollments_before_update
BEFORE UPDATE ON enrollments
FOR EACH ROW
BEGIN
    DECLARE v_capacity INT DEFAULT NULL;
    DECLARE v_enrolled_count INT DEFAULT 0;

    IF NEW.status = 'Enrolled'
        AND (OLD.status <> 'Enrolled' OR OLD.section_id <> NEW.section_id) THEN
        IF NOT EXISTS (
            SELECT 1 FROM students
            WHERE student_id = NEW.student_id AND status = 'Active'
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only active students may enroll.';
        END IF;

        SELECT max_capacity INTO v_capacity
        FROM sections
        WHERE section_id = NEW.section_id
        FOR UPDATE;

        SELECT COUNT(*) INTO v_enrolled_count
        FROM enrollments
        WHERE section_id = NEW.section_id
          AND status = 'Enrolled'
          AND enrollment_id <> OLD.enrollment_id;

        IF v_capacity IS NULL OR v_enrolled_count >= v_capacity THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected section is full or unavailable.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_sections_before_update
BEFORE UPDATE ON sections
FOR EACH ROW
BEGIN
    DECLARE v_enrolled_count INT DEFAULT 0;

    SELECT COUNT(*) INTO v_enrolled_count
    FROM enrollments
    WHERE section_id = OLD.section_id AND status = 'Enrolled';

    IF NEW.max_capacity < v_enrolled_count THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Capacity cannot be lower than current enrollment.';
    END IF;
END$$

CREATE TRIGGER trg_payments_before_insert
BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
    IF NEW.amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount must be positive.';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM students
        WHERE student_id = NEW.student_id AND status = 'Active'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payments require an active student.';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM payment_methods
        WHERE payment_method_id = NEW.payment_method_id AND method_available = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The payment method is unavailable.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM enrollments e
        JOIN sections sec ON sec.section_id = e.section_id
        WHERE e.student_id = NEW.student_id
          AND e.status = 'Enrolled'
          AND sec.school_year = NEW.school_year
          AND sec.semester = NEW.semester
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment requires an active enrollment for the selected term.';
    END IF;
END$$

CREATE TRIGGER trg_payments_before_update
BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment records are append-only.';
END$$

CREATE TRIGGER trg_payments_before_delete
BEFORE DELETE ON payments
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment records are append-only.';
END$$

DELIMITER ;

-- Default switchable accounts from database/seeders/SesUserSeeder.php and
-- demo records from database/seeders/SesDemoSeeder.php.
-- The password column is required by the Laravel users table but is never used to sign in;
-- the value is a bcrypt hash of a random, unpublished string.

START TRANSACTION;

INSERT INTO users
    (name, username, email, password, first_name, last_name, role, status, created_at, updated_at)
VALUES ('System Administrator', 'admin', 'admin@ses.example.test',
        '$2y$12$iQ28EvVPfWvL9TB/djFwauKCHF5HzU0F72npxydV4St/isS5Gj9rq',
        'System', 'Administrator', 'Admin', 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
       ('Registrar Staff', 'staff', 'staff@ses.example.test',
        '$2y$12$iQ28EvVPfWvL9TB/djFwauKCHF5HzU0F72npxydV4St/isS5Gj9rq',
        'Registrar', 'Staff', 'Staff', 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
       ('School Viewer', 'viewer', 'viewer@ses.example.test',
        '$2y$12$iQ28EvVPfWvL9TB/djFwauKCHF5HzU0F72npxydV4St/isS5Gj9rq',
        'School', 'Viewer', 'User', 'Active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO departments (department_code, department_name)
VALUES ('CCS', 'College of Computer Studies'),
       ('CBA', 'College of Business Administration'),
       ('CAHS', 'College of Allied Health Sciences'),
       ('CEA', 'College of Engineering and Architecture');

INSERT INTO programs (program_code, program_name, department_id)
VALUES ('BSIT', 'Bachelor of Science in Information Technology', 1),
       ('BSCS', 'Bachelor of Science in Computer Science', 1),
       ('BSBA', 'Bachelor of Science in Business Administration', 2),
       ('BSN', 'Bachelor of Science in Nursing', 3),
       ('BSCE', 'Bachelor of Science in Civil Engineering', 4),
       ('BSIS', 'Bachelor of Science in Information Systems', 1);

INSERT INTO subjects (subject_code, subject_name, units, department_id)
VALUES ('IT101', 'Introduction to Information Technology', 3.0, 1),
       ('CS102', 'Programming Fundamentals', 3.0, 1),
       ('BA101', 'Principles of Management', 3.0, 2),
       ('NUR101', 'Fundamentals of Nursing', 3.0, 3),
       ('CE101', 'Engineering Mechanics', 3.0, 4),
       ('IT202', 'Database Management Systems', 3.0, 1),
       ('CS201', 'Data Structures and Algorithms', 3.0, 1),
       ('BA202', 'Business Finance', 3.0, 2),
       ('NUR102', 'Health Assessment', 3.0, 3),
       ('CE202', 'Construction Materials', 3.0, 4);

INSERT INTO instructors (first_name, last_name, email, department_id)
VALUES ('Alex', 'Instructor', 'alex.instructor@example.test', 1),
       ('Taylor', 'Reyes', 'taylor.reyes@example.test', 1),
       ('Morgan', 'Cruz', 'morgan.cruz@example.test', 2),
       ('Avery', 'Garcia', 'avery.garcia@example.test', 3),
       ('Jordan', 'Mendoza', 'jordan.mendoza@example.test', 4),
       ('Sam', 'Dela Cruz', 'sam.delacruz@example.test', 1),
       ('Pat', 'Lim', 'pat.lim@example.test', 1),
       ('Riley', 'Torres', 'riley.torres@example.test', 2),
       ('Casey', 'Bautista', 'casey.bautista@example.test', 3),
       ('Dana', 'Flores', 'dana.flores@example.test', 4);

INSERT INTO payment_methods (method_name, method_available)
VALUES ('Cash', TRUE),
       ('Bank transfer', TRUE),
       ('Credit card', TRUE),
       ('Debit card', TRUE),
       ('Mobile wallet', TRUE);

INSERT INTO students
    (student_no, first_name, last_name, gender, email, contact_no,
     program_id, year_level, status)
VALUES ('2025-001', 'Jamie', 'Santos', 'Female', 'jamie.santos@example.test',
        '09171234567', 1, 1, 'Active'),
       ('2025-002', 'Casey', 'Rivera', 'Male', 'casey.rivera@example.test',
        '09181234567', 2, 2, 'Active'),
       ('2025-003', 'Robin', 'Lee', 'Other', 'robin.lee@example.test',
        '09191234567', 3, 1, 'Active'),
       ('2025-004', 'Ari', 'Navarro', 'Female', 'ari.navarro@example.test',
        '09201234567', 4, 2, 'Active'),
       ('2025-005', 'Noah', 'Villanueva', 'Male', 'noah.villanueva@example.test',
        '09211234567', 5, 3, 'Active'),
       ('2025-006', 'Sky', 'Ramos', 'Female', 'sky.ramos@example.test',
        '09221234567', 6, 2, 'Active'),
       ('2025-007', 'Luca', 'Aquino', 'Male', 'luca.aquino@example.test',
        '09231234567', 1, 3, 'Active'),
       ('2025-008', 'Mika', 'Castillo', 'Female', 'mika.castillo@example.test',
        '09241234567', 2, 1, 'Active'),
       ('2025-009', 'Eden', 'Domingo', 'Other', 'eden.domingo@example.test',
        '09251234567', 3, 2, 'Active'),
       ('2025-010', 'Kai', 'Fernandez', 'Male', 'kai.fernandez@example.test',
        '09261234567', 4, 1, 'Active'),
       ('2025-011', 'Isla', 'Gonzales', 'Female', 'isla.gonzales@example.test',
        '09271234567', 5, 2, 'Active'),
       ('2025-012', 'Ren', 'Hernandez', 'Other', 'ren.hernandez@example.test',
        '09281234567', 6, 1, 'Active');

INSERT INTO sections
    (section_code, subject_id, instructor_id, school_year, semester,
     schedule_day, start_time, end_time, room, max_capacity)
VALUES ('IT101-A', 1, 1, '2025-2026', '1st',
        'MWF', '08:00:00', '09:00:00', 'LAB-1', 40),
       ('CS102-A', 2, 2, '2025-2026', '1st',
        'TTh', '09:00:00', '10:30:00', 'LAB-2', 35),
       ('BA101-A', 3, 3, '2025-2026', '1st',
        'MW', '10:00:00', '11:30:00', 'ROOM-3', 30),
       ('NUR101-A', 4, 4, '2025-2026', '1st',
        'TTh', '11:00:00', '12:30:00', 'ROOM-4', 30),
       ('CE101-A', 5, 5, '2025-2026', '1st',
        'MWF', '13:00:00', '14:00:00', 'ROOM-5', 35),
       ('IT202-A', 6, 6, '2025-2026', '1st',
        'TTh', '13:00:00', '14:30:00', 'LAB-3', 40),
       ('CS201-A', 7, 7, '2025-2026', '1st',
        'MW', '14:00:00', '15:30:00', 'LAB-4', 35),
       ('BA202-A', 8, 8, '2025-2026', '1st',
        'TTh', '15:00:00', '16:30:00', 'ROOM-6', 30),
       ('NUR102-A', 9, 9, '2025-2026', '1st',
        'MWF', '09:00:00', '10:00:00', 'ROOM-7', 30),
       ('CE202-A', 10, 10, '2025-2026', '1st',
        'MW', '08:00:00', '09:30:00', 'ROOM-8', 35),
       ('IT101-B', 1, 6, '2025-2026', '1st',
        'TTh', '08:00:00', '09:30:00', 'LAB-1', 40),
       ('CS102-B', 2, 7, '2025-2026', '1st',
        'MWF', '10:00:00', '11:00:00', 'LAB-2', 35);

INSERT INTO enrollments (student_id, section_id, status)
VALUES (1, 1, 'Enrolled'),
       (2, 2, 'Enrolled'),
       (3, 3, 'Enrolled'),
       (4, 4, 'Enrolled'),
       (5, 5, 'Enrolled'),
       (6, 6, 'Enrolled'),
       (7, 7, 'Enrolled'),
       (8, 8, 'Enrolled'),
       (9, 9, 'Enrolled'),
       (10, 10, 'Enrolled'),
       (11, 11, 'Enrolled'),
       (12, 12, 'Enrolled'),
       (1, 2, 'Enrolled'),
       (2, 6, 'Enrolled'),
       (3, 8, 'Enrolled'),
       (4, 10, 'Enrolled'),
       (5, 11, 'Enrolled'),
       (6, 12, 'Enrolled'),
       (7, 1, 'Enrolled'),
       (8, 3, 'Enrolled');

INSERT INTO payments
    (student_id, school_year, semester, amount, payment_method_id)
VALUES (1, '2025-2026', '1st', 1500.00, 1),
       (2, '2025-2026', '1st', 2200.00, 2),
       (3, '2025-2026', '1st', 800.00, 3),
       (4, '2025-2026', '1st', 1750.00, 4),
       (5, '2025-2026', '1st', 2500.00, 5),
       (6, '2025-2026', '1st', 1600.00, 1),
       (7, '2025-2026', '1st', 2100.00, 2),
       (8, '2025-2026', '1st', 900.00, 3),
       (9, '2025-2026', '1st', 1350.00, 4),
       (10, '2025-2026', '1st', 1850.00, 5),
       (11, '2025-2026', '1st', 2300.00, 1),
       (12, '2025-2026', '1st', 1200.00, 2);

COMMIT;

-- Reporting views from the Laravel migration

CREATE VIEW v_student_details AS
SELECT s.student_id, s.student_no,
       CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) AS full_name,
       s.gender, s.email, s.contact_no, s.year_level, s.status,
       p.program_code, p.program_name, d.department_code
FROM students s
LEFT JOIN programs p ON p.program_id = s.program_id
LEFT JOIN departments d ON d.department_id = p.department_id;

CREATE VIEW v_section_availability AS
SELECT sec.section_id, sec.section_code, sub.subject_code, sub.subject_name, sub.units,
       CONCAT_WS(' ', i.first_name, i.last_name) AS instructor,
       sec.school_year, sec.semester, sec.schedule_day, sec.start_time, sec.end_time,
       sec.room, sec.max_capacity,
       (SELECT COUNT(*) FROM enrollments e
        WHERE e.section_id = sec.section_id AND e.status = 'Enrolled') AS enrolled_count,
       sec.max_capacity - (SELECT COUNT(*) FROM enrollments e
                           WHERE e.section_id = sec.section_id AND e.status = 'Enrolled') AS available_slots
FROM sections sec
JOIN subjects sub ON sub.subject_id = sec.subject_id
LEFT JOIN instructors i ON i.instructor_id = sec.instructor_id;

CREATE VIEW v_enrollment_details AS
SELECT e.enrollment_id, s.student_no,
       CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) AS student_name,
       sec.section_code, sub.subject_code, sub.subject_name, sec.school_year,
       sec.semester, e.enrollment_datetime, e.status, u.username AS processed_by
FROM enrollments e
JOIN students s ON s.student_id = e.student_id
JOIN sections sec ON sec.section_id = e.section_id
JOIN subjects sub ON sub.subject_id = sec.subject_id
LEFT JOIN users u ON u.id = e.processed_by;

CREATE VIEW v_payment_history AS
SELECT p.payment_id, st.student_no,
       CONCAT_WS(' ', st.first_name, st.middle_name, st.last_name) AS student_name,
       p.school_year, p.semester, p.amount, pm.method_name, p.payment_datetime,
       u.username AS recorded_by
FROM payments p
JOIN students st ON st.student_id = p.student_id
JOIN payment_methods pm ON pm.payment_method_id = p.payment_method_id
LEFT JOIN users u ON u.id = p.recorded_by;

CREATE VIEW v_student_term_summary AS
SELECT st.student_id, st.student_no,
       CONCAT_WS(' ', st.first_name, st.middle_name, st.last_name) AS student_name,
       sec.school_year, sec.semester, COUNT(*) AS subjects_enrolled,
       SUM(sub.units) AS total_units,
       COALESCE((SELECT SUM(pay.amount) FROM payments pay
                 WHERE pay.student_id = st.student_id
                   AND pay.school_year = sec.school_year
                   AND pay.semester = sec.semester), 0) AS total_paid
FROM enrollments e
JOIN students st ON st.student_id = e.student_id
JOIN sections sec ON sec.section_id = e.section_id
JOIN subjects sub ON sub.subject_id = sec.subject_id
WHERE e.status = 'Enrolled'
GROUP BY st.student_id, st.student_no, st.first_name, st.middle_name, st.last_name,
         sec.school_year, sec.semester;

CREATE VIEW v_user_accounts AS
SELECT id AS user_id, username, email, first_name, last_name, role, status,
       last_login, created_at
FROM users;

-- Database roles are created without embedding account names or passwords.
-- A DBA should create named database users separately and grant them the
-- appropriate role; configure that role as the account's default role.
CREATE ROLE IF NOT EXISTS ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.departments TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.programs TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.subjects TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.instructors TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.students TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.sections TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.enrollments TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.payment_methods TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.payments TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_student_details TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_section_availability TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_enrollment_details TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_payment_history TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_student_term_summary TO ses_readonly_role;
GRANT SELECT ON student_enrollment_system_copy_db.v_user_accounts TO ses_readonly_role;

CREATE ROLE IF NOT EXISTS ses_app_role;
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
    ON student_enrollment_system_copy_db.* TO ses_app_role;

CREATE ROLE IF NOT EXISTS ses_migration_role;
GRANT ALL PRIVILEGES ON student_enrollment_system_copy_db.* TO ses_migration_role;

-- Example account provisioning (replace the account and set a unique secret
-- outside this script; never commit populated credentials):
-- CREATE USER 'ses_app_user'@'localhost' IDENTIFIED BY '<generated-secret>';
-- GRANT ses_app_role TO 'ses_app_user'@'localhost';
-- CREATE USER 'ses_migration_user'@'localhost' IDENTIFIED BY '<generated-secret>';
-- GRANT ses_migration_role TO 'ses_migration_user'@'localhost';
