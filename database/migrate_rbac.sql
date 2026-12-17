-- ============================================================================
-- Non-Destructive RBAC & Examination Module Migration Script (MySQL 8.0+)
-- Preserves all existing Students, Admissions, FeePayments, Leaves, Profiles
-- ============================================================================

USE `college_management_portal`;

-- 1. Create Admins table
CREATE TABLE IF NOT EXISTS `Admins` (
    `admin_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `role_title` VARCHAR(80) NOT NULL DEFAULT 'System Administrator',
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admin_id`),
    UNIQUE KEY `uk_admins_username` (`username`),
    UNIQUE KEY `uk_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed predefined administrator (Password: Admin@123)
INSERT IGNORE INTO `Admins` (`username`, `full_name`, `email`, `role_title`, `password_hash`, `is_active`)
VALUES (
    'admin',
    'Dr. Raghavendra Kulkarni',
    'admin@jyothyit.ac.in',
    'Chief ERP Administrator',
    '$2y$10$HbGDCQfqd6dlVWuY.G0SaOnWc3ANovERoK4bdTpnBO4P3ffrwZ8zO',
    1
);

-- 2. Create FeeStructures table
CREATE TABLE IF NOT EXISTS `FeeStructures` (
    `structure_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_id` INT UNSIGNED NOT NULL,
    `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
    `tuition_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `exam_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `lab_library_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`structure_id`),
    UNIQUE KEY `uk_feestructure_course_year` (`course_id`, `academic_year`),
    CONSTRAINT `fk_feestructures_course`
        FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Populate FeeStructures from existing Courses without losing custom Course fees
INSERT IGNORE INTO `FeeStructures` (`course_id`, `academic_year`, `tuition_fee`, `exam_fee`, `lab_library_fee`, `total_fee`)
SELECT
    `course_id`,
    '2026-27',
    ROUND(`total_fee` * 0.80, 2),
    ROUND(`total_fee` * 0.08, 2),
    `total_fee` - ROUND(`total_fee` * 0.80, 2) - ROUND(`total_fee` * 0.08, 2),
    `total_fee`
FROM `Courses`;

-- 3. Create FeeAdjustments table
CREATE TABLE IF NOT EXISTS `FeeAdjustments` (
    `adjustment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `adjustment_type` ENUM('Scholarship / Waiver', 'Additional Fee / Fine', 'Discount') NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`adjustment_id`),
    KEY `idx_feeadj_student` (`student_id`),
    CONSTRAINT `fk_feeadj_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_feeadj_admin`
        FOREIGN KEY (`created_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Create Examinations table
CREATE TABLE IF NOT EXISTS `Examinations` (
    `exam_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `exam_code` VARCHAR(30) NOT NULL,
    `exam_title` VARCHAR(150) NOT NULL,
    `course_id` INT UNSIGNED NOT NULL,
    `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `subject_name` VARCHAR(120) NOT NULL,
    `exam_date` DATE NULL DEFAULT NULL,
    `exam_time` VARCHAR(40) NULL DEFAULT NULL,
    `venue` VARCHAR(100) NULL DEFAULT NULL,
    `max_marks` INT UNSIGNED NOT NULL DEFAULT 100,
    `passing_marks` INT UNSIGNED NOT NULL DEFAULT 40,
    `status` ENUM('Not Scheduled', 'Scheduled', 'Ongoing', 'Completed', 'Results Pending', 'Results Published') NOT NULL DEFAULT 'Not Scheduled',
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`exam_id`),
    UNIQUE KEY `uk_exams_code` (`exam_code`),
    KEY `idx_exams_course_sem` (`course_id`, `semester`),
    KEY `idx_exams_status` (`status`),
    CONSTRAINT `fk_exams_course`
        FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_exams_admin`
        FOREIGN KEY (`created_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Create ExaminationResults table
CREATE TABLE IF NOT EXISTS `ExaminationResults` (
    `result_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `exam_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `marks_obtained` DECIMAL(6, 2) NOT NULL,
    `grade` VARCHAR(10) NOT NULL,
    `result_status` ENUM('Pass', 'Fail', 'Absent') NOT NULL DEFAULT 'Pass',
    `is_published` TINYINT(1) NOT NULL DEFAULT 0,
    `remarks` VARCHAR(255) NULL DEFAULT NULL,
    `published_at` DATETIME NULL DEFAULT NULL,
    `updated_by` INT UNSIGNED NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`result_id`),
    UNIQUE KEY `uk_exam_student` (`exam_id`, `student_id`),
    KEY `idx_examres_student` (`student_id`),
    CONSTRAINT `fk_examres_exam`
        FOREIGN KEY (`exam_id`) REFERENCES `Examinations` (`exam_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_examres_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_examres_admin`
        FOREIGN KEY (`updated_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Safe column additions for existing tables using helper procedure
DROP PROCEDURE IF EXISTS `jit_migrate_rbac`;
DELIMITER $$
CREATE PROCEDURE `jit_migrate_rbac`()
BEGIN
    -- Students extensions
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Students' AND COLUMN_NAME = 'course_id') THEN
        ALTER TABLE `Students` ADD COLUMN `course_id` INT UNSIGNED NULL DEFAULT NULL AFTER `password_hash`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Students' AND COLUMN_NAME = 'semester') THEN
        ALTER TABLE `Students` ADD COLUMN `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `course_id`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Students' AND COLUMN_NAME = 'is_active') THEN
        ALTER TABLE `Students` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `semester`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Students' AND COLUMN_NAME = 'last_login') THEN
        ALTER TABLE `Students` ADD COLUMN `last_login` DATETIME NULL DEFAULT NULL AFTER `is_active`;
    END IF;

    -- Backfill Students.course_id from StudentProfiles / Admissions
    UPDATE `Students` s
    LEFT JOIN `StudentProfiles` sp ON sp.student_id = s.student_id
    LEFT JOIN `Admissions` a ON a.student_id = s.student_id
    SET s.course_id = COALESCE(s.course_id, sp.course_id, a.course_id)
    WHERE s.course_id IS NULL;

    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Students' AND CONSTRAINT_NAME = 'fk_students_course') THEN
        ALTER TABLE `Students` ADD CONSTRAINT `fk_students_course` FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`) ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    -- StudentProfiles.semester
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'StudentProfiles' AND COLUMN_NAME = 'semester') THEN
        ALTER TABLE `StudentProfiles` ADD COLUMN `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `study_mode`;
    END IF;

    -- Admissions: allow NULL student_id (for pending public applications) + applicant fields + admin review fields
    ALTER TABLE `Admissions` MODIFY COLUMN `student_id` INT UNSIGNED NULL DEFAULT NULL;

    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'applicant_name') THEN
        ALTER TABLE `Admissions` ADD COLUMN `applicant_name` VARCHAR(120) NOT NULL DEFAULT '' AFTER `application_number`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'applicant_email') THEN
        ALTER TABLE `Admissions` ADD COLUMN `applicant_email` VARCHAR(150) NOT NULL DEFAULT '' AFTER `applicant_name`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'applicant_mobile') THEN
        ALTER TABLE `Admissions` ADD COLUMN `applicant_mobile` VARCHAR(15) NOT NULL DEFAULT '' AFTER `applicant_email`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'admin_remarks') THEN
        ALTER TABLE `Admissions` ADD COLUMN `admin_remarks` TEXT NULL AFTER `admission_status`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'reviewed_by') THEN
        ALTER TABLE `Admissions` ADD COLUMN `reviewed_by` INT UNSIGNED NULL DEFAULT NULL AFTER `admin_remarks`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND COLUMN_NAME = 'reviewed_at') THEN
        ALTER TABLE `Admissions` ADD COLUMN `reviewed_at` DATETIME NULL DEFAULT NULL AFTER `reviewed_by`;
    END IF;

    -- Backfill applicant fields for existing Admissions rows
    UPDATE `Admissions` a
    INNER JOIN `Students` s ON s.student_id = a.student_id
    SET
        a.applicant_name = IF(a.applicant_name = '', s.student_name, a.applicant_name),
        a.applicant_email = IF(a.applicant_email = '', s.email, a.applicant_email),
        a.applicant_mobile = IF(a.applicant_mobile = '', s.mobile, a.applicant_mobile);

    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Admissions' AND CONSTRAINT_NAME = 'fk_admissions_admin') THEN
        ALTER TABLE `Admissions` ADD CONSTRAINT `fk_admissions_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `Admins` (`admin_id`) ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    -- FeePayments verification fields
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'FeePayments' AND COLUMN_NAME = 'verification_status') THEN
        ALTER TABLE `FeePayments` ADD COLUMN `verification_status` ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending' AFTER `payment_status`;
        -- Preserve previously recorded payments as Verified
        UPDATE `FeePayments` SET `verification_status` = 'Verified' WHERE `payment_status` = 'Success';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'FeePayments' AND COLUMN_NAME = 'verified_by') THEN
        ALTER TABLE `FeePayments` ADD COLUMN `verified_by` INT UNSIGNED NULL DEFAULT NULL AFTER `verification_status`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'FeePayments' AND COLUMN_NAME = 'verified_at') THEN
        ALTER TABLE `FeePayments` ADD COLUMN `verified_at` DATETIME NULL DEFAULT NULL AFTER `verified_by`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'FeePayments' AND COLUMN_NAME = 'admin_note') THEN
        ALTER TABLE `FeePayments` ADD COLUMN `admin_note` VARCHAR(255) NULL DEFAULT NULL AFTER `verified_at`;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'FeePayments' AND CONSTRAINT_NAME = 'fk_feepayments_admin') THEN
        ALTER TABLE `FeePayments` ADD CONSTRAINT `fk_feepayments_admin` FOREIGN KEY (`verified_by`) REFERENCES `Admins` (`admin_id`) ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    -- LeaveApplications admin review fields
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'LeaveApplications' AND COLUMN_NAME = 'admin_remarks') THEN
        ALTER TABLE `LeaveApplications` ADD COLUMN `admin_remarks` TEXT NULL AFTER `status`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'LeaveApplications' AND COLUMN_NAME = 'reviewed_by') THEN
        ALTER TABLE `LeaveApplications` ADD COLUMN `reviewed_by` INT UNSIGNED NULL DEFAULT NULL AFTER `admin_remarks`;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'LeaveApplications' AND COLUMN_NAME = 'reviewed_at') THEN
        ALTER TABLE `LeaveApplications` ADD COLUMN `reviewed_at` DATETIME NULL DEFAULT NULL AFTER `reviewed_by`;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'LeaveApplications' AND CONSTRAINT_NAME = 'fk_leave_admin') THEN
        ALTER TABLE `LeaveApplications` ADD CONSTRAINT `fk_leave_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `Admins` (`admin_id`) ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END$$
DELIMITER ;

CALL `jit_migrate_rbac`();
DROP PROCEDURE IF EXISTS `jit_migrate_rbac`;

-- Seed initial Examinations & Results if empty
INSERT IGNORE INTO `Examinations` (`exam_code`, `exam_title`, `course_id`, `semester`, `subject_name`, `exam_date`, `exam_time`, `venue`, `max_marks`, `passing_marks`, `status`, `created_by`) VALUES
('EXJIT26CS101', 'Semester 1 End-Term Examination', 1, 1, 'Programming in C & Data Structures', '2026-12-10', '09:30 AM - 12:30 PM', 'Main Academic Block - Hall A', 100, 40, 'Results Published', 1),
('EXJIT26CS102', 'Semester 1 End-Term Examination', 1, 1, 'Engineering Mathematics I', '2026-12-22', '09:30 AM - 12:30 PM', 'Main Academic Block - Hall B', 100, 40, 'Scheduled', 1),
('EXJIT26AI101', 'Semester 1 End-Term Examination', 6, 1, 'Foundations of Artificial Intelligence', '2026-12-12', '02:00 PM - 05:00 PM', 'AI Research Wing - Lab 2', 100, 40, 'Results Pending', 1);

INSERT IGNORE INTO `ExaminationResults` (`exam_id`, `student_id`, `marks_obtained`, `grade`, `result_status`, `is_published`, `remarks`, `published_at`, `updated_by`)
SELECT e.exam_id, 1, 88.00, 'A+', 'Pass', 1, 'Distinction', NOW(), 1
FROM `Examinations` e WHERE e.exam_code = 'EXJIT26CS101';

INSERT IGNORE INTO `ExaminationResults` (`exam_id`, `student_id`, `marks_obtained`, `grade`, `result_status`, `is_published`, `remarks`, `published_at`, `updated_by`)
SELECT e.exam_id, 2, 79.00, 'A', 'Pass', 0, 'Awaiting moderation', NULL, 1
FROM `Examinations` e WHERE e.exam_code = 'EXJIT26AI101';
