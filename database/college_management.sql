-- ============================================================================
-- Integrated College Management and Student Services Portal (Role-Based ERP)
-- Institution: Jyothy Institute of Technology, Bengaluru
-- Database: college_management_portal (MySQL 8.0+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `college_management_portal`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `college_management_portal`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ExaminationResults`;
DROP TABLE IF EXISTS `Examinations`;
DROP TABLE IF EXISTS `FeeAdjustments`;
DROP TABLE IF EXISTS `FeePayments`;
DROP TABLE IF EXISTS `FeeStructures`;
DROP TABLE IF EXISTS `LeaveApplications`;
DROP TABLE IF EXISTS `StudentProfiles`;
DROP TABLE IF EXISTS `Admissions`;
DROP TABLE IF EXISTS `Students`;
DROP TABLE IF EXISTS `Courses`;
DROP TABLE IF EXISTS `Admins`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Admins Table (Role-based administrator accounts; no public signup)
-- ----------------------------------------------------------------------------
CREATE TABLE `Admins` (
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

-- ----------------------------------------------------------------------------
-- 2. Courses Table
-- ----------------------------------------------------------------------------
CREATE TABLE `Courses` (
    `course_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_code` VARCHAR(16) NOT NULL,
    `course_name` VARCHAR(120) NOT NULL,
    `department` VARCHAR(120) NOT NULL,
    `duration_years` TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `total_fee` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`course_id`),
    UNIQUE KEY `uk_courses_code` (`course_code`),
    UNIQUE KEY `uk_courses_name` (`course_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. FeeStructures Table (Configurable course fee breakdown)
-- ----------------------------------------------------------------------------
CREATE TABLE `FeeStructures` (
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

-- ----------------------------------------------------------------------------
-- 4. Students Table (Provisioned by Administrator or on Admission Approval)
-- ----------------------------------------------------------------------------
CREATE TABLE `Students` (
    `student_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `register_number` VARCHAR(30) NOT NULL,
    `student_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `mobile` VARCHAR(15) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `course_id` INT UNSIGNED NULL DEFAULT NULL,
    `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`student_id`),
    UNIQUE KEY `uk_students_register_number` (`register_number`),
    UNIQUE KEY `uk_students_email` (`email`),
    KEY `idx_students_mobile` (`mobile`),
    KEY `idx_students_course` (`course_id`),
    CONSTRAINT `fk_students_course`
        FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Admissions Table (Public applications; student_id assigned upon Admin approval)
-- ----------------------------------------------------------------------------
CREATE TABLE `Admissions` (
    `admission_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NULL DEFAULT NULL,
    `course_id` INT UNSIGNED NOT NULL,
    `application_number` VARCHAR(30) NOT NULL,
    `applicant_name` VARCHAR(120) NOT NULL,
    `applicant_email` VARCHAR(150) NOT NULL,
    `applicant_mobile` VARCHAR(15) NOT NULL,
    `dob` DATE NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `address` TEXT NOT NULL,
    `qualifying_exam` VARCHAR(100) NOT NULL,
    `percentage_cgpa` DECIMAL(5, 2) NOT NULL,
    `score_type` ENUM('Percentage', 'CGPA') NOT NULL DEFAULT 'Percentage',
    `course` VARCHAR(120) NOT NULL,
    `study_mode` ENUM('Regular', 'Online', 'Hybrid') NOT NULL DEFAULT 'Regular',
    `admission_status` ENUM('Pending', 'Under Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    `admin_remarks` TEXT NULL,
    `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at` DATETIME NULL DEFAULT NULL,
    `application_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admission_id`),
    UNIQUE KEY `uk_admissions_application_number` (`application_number`),
    KEY `idx_admissions_student` (`student_id`),
    KEY `idx_admissions_course` (`course_id`),
    KEY `idx_admissions_status` (`admission_status`),
    KEY `idx_admissions_email` (`applicant_email`),
    CONSTRAINT `fk_admissions_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_admissions_course`
        FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_admissions_admin`
        FOREIGN KEY (`reviewed_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. StudentProfiles Table
-- ----------------------------------------------------------------------------
CREATE TABLE `StudentProfiles` (
    `profile_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `course_id` INT UNSIGNED NOT NULL,
    `dob` DATE NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `address` TEXT NOT NULL,
    `course` VARCHAR(120) NOT NULL,
    `qualifying_exam` VARCHAR(100) NOT NULL,
    `percentage_cgpa` DECIMAL(5, 2) NOT NULL,
    `score_type` ENUM('Percentage', 'CGPA') NOT NULL DEFAULT 'Percentage',
    `study_mode` ENUM('Regular', 'Online', 'Hybrid') NOT NULL DEFAULT 'Regular',
    `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`profile_id`),
    UNIQUE KEY `uk_studentprofiles_student` (`student_id`),
    KEY `idx_studentprofiles_course` (`course_id`),
    CONSTRAINT `fk_profiles_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_profiles_course`
        FOREIGN KEY (`course_id`) REFERENCES `Courses` (`course_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. FeePayments Table (Simulated payments + Admin verification workflow)
-- ----------------------------------------------------------------------------
CREATE TABLE `FeePayments` (
    `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `transaction_id` VARCHAR(40) NOT NULL,
    `receipt_number` VARCHAR(40) NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `previous_balance` DECIMAL(10, 2) NOT NULL,
    `remaining_balance` DECIMAL(10, 2) NOT NULL,
    `payment_method` ENUM('UPI', 'Debit Card', 'Credit Card', 'Net Banking', 'Cash') NOT NULL,
    `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `payment_status` ENUM('Success', 'Pending', 'Failed') NOT NULL DEFAULT 'Success',
    `verification_status` ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending',
    `verified_by` INT UNSIGNED NULL DEFAULT NULL,
    `verified_at` DATETIME NULL DEFAULT NULL,
    `admin_note` VARCHAR(255) NULL DEFAULT NULL,
    `remarks` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`payment_id`),
    UNIQUE KEY `uk_feepayments_transaction_id` (`transaction_id`),
    UNIQUE KEY `uk_feepayments_receipt_number` (`receipt_number`),
    KEY `idx_feepayments_student` (`student_id`),
    KEY `idx_feepayments_verification` (`verification_status`),
    CONSTRAINT `fk_feepayments_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_feepayments_admin`
        FOREIGN KEY (`verified_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. FeeAdjustments Table (Admin fee waivers, scholarships, fines)
-- ----------------------------------------------------------------------------
CREATE TABLE `FeeAdjustments` (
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

-- ----------------------------------------------------------------------------
-- 9. LeaveApplications Table
-- ----------------------------------------------------------------------------
CREATE TABLE `LeaveApplications` (
    `leave_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `leave_reference_number` VARCHAR(30) NOT NULL,
    `leave_type` ENUM('Medical Leave', 'Personal Leave', 'Emergency Leave', 'Other') NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `total_days` INT UNSIGNED NOT NULL DEFAULT 1,
    `reason` TEXT NOT NULL,
    `application_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    `admin_remarks` TEXT NULL,
    `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
    `reviewed_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`leave_id`),
    UNIQUE KEY `uk_leave_reference_number` (`leave_reference_number`),
    KEY `idx_leave_student` (`student_id`),
    KEY `idx_leave_status` (`status`),
    CONSTRAINT `fk_leave_student`
        FOREIGN KEY (`student_id`) REFERENCES `Students` (`student_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_leave_admin`
        FOREIGN KEY (`reviewed_by`) REFERENCES `Admins` (`admin_id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Examinations Table
-- ----------------------------------------------------------------------------
CREATE TABLE `Examinations` (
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

-- ----------------------------------------------------------------------------
-- 11. ExaminationResults Table
-- ----------------------------------------------------------------------------
CREATE TABLE `ExaminationResults` (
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

-- ============================================================================
-- Seed Data
-- ============================================================================

-- Predefined Administrator (Username: admin | Email: admin@jyothyit.ac.in | Password: Admin@123)
INSERT INTO `Admins` (`username`, `full_name`, `email`, `role_title`, `password_hash`, `is_active`) VALUES
('admin', 'Dr. Raghavendra Kulkarni', 'admin@jyothyit.ac.in', 'Chief ERP Administrator', '$2y$10$HbGDCQfqd6dlVWuY.G0SaOnWc3ANovERoK4bdTpnBO4P3ffrwZ8zO', 1);

-- Courses
INSERT INTO `Courses` (`course_code`, `course_name`, `department`, `duration_years`, `total_fee`) VALUES
('CSE', 'Computer Science and Engineering', 'Department of Computer Science & Engineering', 4, 125000.00),
('ISE', 'Information Science and Engineering', 'Department of Information Science & Engineering', 4, 120000.00),
('ECE', 'Electronics and Communication Engineering', 'Department of Electronics & Communication', 4, 115000.00),
('ME', 'Mechanical Engineering', 'Department of Mechanical Engineering', 4, 100000.00),
('CE', 'Civil Engineering', 'Department of Civil Engineering', 4, 95000.00),
('AIML', 'Artificial Intelligence and Machine Learning', 'Department of AI & Machine Learning', 4, 135000.00);

-- FeeStructures
INSERT INTO `FeeStructures` (`course_id`, `academic_year`, `tuition_fee`, `exam_fee`, `lab_library_fee`, `total_fee`) VALUES
(1, '2026-27', 100000.00, 10000.00, 15000.00, 125000.00),
(2, '2026-27', 96000.00, 9600.00, 14400.00, 120000.00),
(3, '2026-27', 92000.00, 9200.00, 13800.00, 115000.00),
(4, '2026-27', 80000.00, 8000.00, 12000.00, 100000.00),
(5, '2026-27', 76000.00, 7600.00, 11400.00, 95000.00),
(6, '2026-27', 108000.00, 10800.00, 16200.00, 135000.00);

-- Demo Students (Password: Student@123)
INSERT INTO `Students` (`register_number`, `student_name`, `email`, `mobile`, `password_hash`, `course_id`, `semester`, `is_active`) VALUES
('1JT26CS001', 'Aarav Sharma', 'aarav.sharma@jyothyit.ac.in', '9845012345', '$2y$10$S1P6yLuhREuxQ9FkT/KPS.dx.7NBU3CBWHw0Ykcjlcm2f6zvJuoSG', 1, 1, 1),
('1JT26AI014', 'Ananya Rao', 'ananya.rao@jyothyit.ac.in', '9900112233', '$2y$10$S1P6yLuhREuxQ9FkT/KPS.dx.7NBU3CBWHw0Ykcjlcm2f6zvJuoSG', 6, 1, 1);

-- Admissions (1 Approved + linked, 1 Pending public application waiting for Admin approval)
INSERT INTO `Admissions` (
    `student_id`, `course_id`, `application_number`, `applicant_name`, `applicant_email`, `applicant_mobile`,
    `dob`, `gender`, `address`, `qualifying_exam`, `percentage_cgpa`, `score_type`, `course`, `study_mode`,
    `admission_status`, `admin_remarks`, `reviewed_by`, `reviewed_at`, `application_date`
) VALUES
(
    1, 1, 'JIT2026ADM0001', 'Aarav Sharma', 'aarav.sharma@jyothyit.ac.in', '9845012345',
    '2006-05-14', 'Male', 'No. 42, Kanakapura Road, Tataguni, Bengaluru - 560082',
    '2nd PUC / Class 12 (PCMC)', 92.40, 'Percentage', 'Computer Science and Engineering', 'Regular',
    'Approved', 'Documents verified and seat confirmed.', 1, '2026-07-11 11:00:00', '2026-07-10 10:15:00'
),
(
    NULL, 3, 'JIT2026ADM0002', 'Rohan Deshmukh', 'rohan.deshmukh@example.com', '9845566778',
    '2006-08-19', 'Male', 'No. 77, Indiranagar 2nd Stage, Bengaluru - 560038',
    'CBSE Class 12', 89.20, 'Percentage', 'Electronics and Communication Engineering', 'Regular',
    'Pending', NULL, NULL, NULL, '2026-08-05 11:30:00'
);

-- StudentProfiles
INSERT INTO `StudentProfiles` (
    `student_id`, `course_id`, `dob`, `gender`, `address`,
    `course`, `qualifying_exam`, `percentage_cgpa`, `score_type`, `study_mode`, `semester`
) VALUES
(
    1, 1, '2006-05-14', 'Male', 'No. 42, Kanakapura Road, Tataguni, Bengaluru - 560082',
    'Computer Science and Engineering', '2nd PUC / Class 12 (PCMC)', 92.40, 'Percentage', 'Regular', 1
),
(
    2, 6, '2006-09-22', 'Female', 'No. 18, 4th Cross, Jayanagar 3rd Block, Bengaluru - 560011',
    'Artificial Intelligence and Machine Learning', 'CBSE Class 12', 9.40, 'CGPA', 'Hybrid', 1
);

-- FeePayments
INSERT INTO `FeePayments` (
    `student_id`, `transaction_id`, `receipt_number`, `amount`, `previous_balance`, `remaining_balance`,
    `payment_method`, `payment_date`, `payment_status`, `verification_status`, `verified_by`, `verified_at`, `remarks`
) VALUES
(1, 'TXNJIT202607150001', 'RCPJIT20260001', 65000.00, 125000.00, 60000.00, 'Net Banking', '2026-07-15 11:20:00', 'Success', 'Verified', 1, '2026-07-15 14:00:00', 'First installment tuition fee'),
(1, 'TXNJIT202609010002', 'RCPJIT20260002', 25000.00, 60000.00, 35000.00, 'UPI', '2026-09-01 16:05:00', 'Success', 'Pending', NULL, NULL, 'Second installment tuition fee'),
(2, 'TXNJIT202608100003', 'RCPJIT20260003', 50000.00, 135000.00, 85000.00, 'Debit Card', '2026-08-10 09:45:00', 'Success', 'Verified', 1, '2026-08-10 12:15:00', 'Admission seat confirmation fee');

-- LeaveApplications
INSERT INTO `LeaveApplications` (
    `student_id`, `leave_reference_number`, `leave_type`, `start_date`, `end_date`, `total_days`, `reason`, `application_date`, `status`, `admin_remarks`, `reviewed_by`, `reviewed_at`
) VALUES
(1, 'LVJIT20260001', 'Medical Leave', '2026-09-10', '2026-09-12', 3, 'Viral fever and doctor advised rest for 3 days.', '2026-09-09 08:30:00', 'Approved', 'Medical certificate verified.', 1, '2026-09-09 11:00:00'),
(1, 'LVJIT20260002', 'Personal Leave', '2026-10-18', '2026-10-19', 2, 'Attending sister wedding ceremony in Mysuru.', '2026-10-14 15:10:00', 'Pending', NULL, NULL, NULL),
(1, 'LVJIT20260003', 'Other', '2026-11-05', '2026-11-05', 1, 'Passport verification appointment at Koramangala PSK.', '2026-11-02 12:00:00', 'Rejected', 'Internal assessment scheduled on same date.', 1, '2026-11-03 10:00:00'),
(2, 'LVJIT20260004', 'Emergency Leave', '2026-10-20', '2026-10-21', 2, 'Family medical emergency.', '2026-10-19 19:20:00', 'Pending', NULL, NULL, NULL);

-- Examinations & ExaminationResults
INSERT INTO `Examinations` (`exam_code`, `exam_title`, `course_id`, `semester`, `subject_name`, `exam_date`, `exam_time`, `venue`, `max_marks`, `passing_marks`, `status`, `created_by`) VALUES
('EXJIT26CS101', 'Semester 1 End-Term Examination', 1, 1, 'Programming in C & Data Structures', '2026-12-10', '09:30 AM - 12:30 PM', 'Main Academic Block - Hall A', 100, 40, 'Results Published', 1),
('EXJIT26CS102', 'Semester 1 End-Term Examination', 1, 1, 'Engineering Mathematics I', '2026-12-22', '09:30 AM - 12:30 PM', 'Main Academic Block - Hall B', 100, 40, 'Scheduled', 1),
('EXJIT26AI101', 'Semester 1 End-Term Examination', 6, 1, 'Foundations of Artificial Intelligence', '2026-12-12', '02:00 PM - 05:00 PM', 'AI Research Wing - Lab 2', 100, 40, 'Results Pending', 1);

INSERT INTO `ExaminationResults` (`exam_id`, `student_id`, `marks_obtained`, `grade`, `result_status`, `is_published`, `remarks`, `published_at`, `updated_by`) VALUES
(1, 1, 88.00, 'A+', 'Pass', 1, 'Distinction', '2026-12-15 10:00:00', 1),
(3, 2, 79.00, 'A', 'Pass', 0, 'Awaiting moderation', NULL, 1);
