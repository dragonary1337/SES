<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->dropMysqlObjects();

            foreach ($this->mysqlFunctions() as $statement) {
                DB::unprepared($statement);
            }

            foreach ($this->mysqlProcedures() as $statement) {
                DB::unprepared($statement);
            }

            foreach ($this->mysqlTriggers() as $statement) {
                DB::unprepared($statement);
            }
        }

        $this->addIndex('students', ['status', 'date_registered'], 'idx_students_status_registered');
        $this->addIndex('sections', ['school_year', 'semester', 'section_code'], 'idx_sections_term');
        $this->addIndex('enrollments', ['student_id', 'status'], 'idx_enrollments_student_status');
        $this->addIndex('enrollments', ['section_id', 'status'], 'idx_enrollments_section_status');
        $this->addIndex('payments', ['student_id', 'school_year', 'semester'], 'idx_payments_student_term');
        $this->addIndex('users', ['role', 'status'], 'idx_users_role_status');
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->dropMysqlObjects();
        }

        $this->dropIndex('students', 'idx_students_status_registered');
        $this->dropIndex('sections', 'idx_sections_term');
        $this->dropIndex('enrollments', 'idx_enrollments_student_status');
        $this->dropIndex('enrollments', 'idx_enrollments_section_status');
        $this->dropIndex('payments', 'idx_payments_student_term');
        $this->dropIndex('users', 'idx_users_role_status');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndex(string $tableName, array $columns, string $indexName): void
    {
        if ($this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }

    private function dropIndex(string $tableName, string $indexName): void
    {
        if (! $this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return DB::selectOne("SHOW INDEX FROM `{$tableName}` WHERE Key_name = ?", [$indexName]) !== null;
        }

        if ($driver === 'sqlite') {
            return DB::selectOne(
                'SELECT 1 FROM sqlite_master WHERE type = ? AND tbl_name = ? AND name = ?',
                ['index', $tableName, $indexName],
            ) !== null;
        }

        return false;
    }

    private function dropMysqlObjects(): void
    {
        foreach ([
            'trg_payments_before_delete',
            'trg_payments_before_update',
            'trg_payments_before_insert',
            'trg_sections_before_update',
            'trg_enrollments_before_update',
            'trg_enrollments_before_insert',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }

        foreach (['sp_record_payment', 'sp_drop_enrollment', 'sp_enroll_student'] as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$procedure}");
        }

        foreach (['fn_total_units', 'fn_total_paid', 'fn_available_slots'] as $function) {
            DB::unprepared("DROP FUNCTION IF EXISTS {$function}");
        }
    }

    /**
     * @return list<string>
     */
    private function mysqlFunctions(): array
    {
        return [
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
        ];
    }

    /**
     * @return list<string>
     */
    private function mysqlProcedures(): array
    {
        return [
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
        ];
    }

    /**
     * @return list<string>
     */
    private function mysqlTriggers(): array
    {
        return [
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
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
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_payments_before_update
            BEFORE UPDATE ON payments
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment records are append-only.';
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_payments_before_delete
            BEFORE DELETE ON payments
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment records are append-only.';
            END
            SQL,
        ];
    }
};
