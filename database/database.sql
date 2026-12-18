-- ============================================================================
-- Integrated College Management & Student Services Portal
-- MySQL 8.0 / MariaDB 10.4+ Compatible Schema & Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `college_portal`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `college_portal`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `campus_expenses`;
DROP TABLE IF EXISTS `student_scholarships`;
DROP TABLE IF EXISTS `staff_payroll`;
DROP TABLE IF EXISTS `assignment_submissions`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `teacher_subjects`;
DROP TABLE IF EXISTS `management_users`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `library_issues`;
DROP TABLE IF EXISTS `library_books`;
DROP TABLE IF EXISTS `student_results`;
DROP TABLE IF EXISTS `academic_events`;
DROP TABLE IF EXISTS `student_attendance_logs`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `campus_notices`;
DROP TABLE IF EXISTS `student_attendance`;
DROP TABLE IF EXISTS `course_timetable`;
DROP TABLE IF EXISTS `admin_audit_logs`;
DROP TABLE IF EXISTS `admission_documents`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `leave_applications`;
DROP TABLE IF EXISTS `fee_payments`;
DROP TABLE IF EXISTS `admissions`;
DROP TABLE IF EXISTS `student_profiles`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `fee_structures`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `admin_users`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Authentication accounts for students, teachers, management & admin head)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'teacher', 'management', 'admin') NOT NULL DEFAULT 'student',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admin Users
CREATE TABLE `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Portal Administrator',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_user_id` (`user_id`),
  CONSTRAINT `fk_admin_users_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Departments
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Courses
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `duration_years` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `intake_capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`code`),
  KEY `idx_courses_department` (`department_id`),
  CONSTRAINT `fk_courses_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Fee Structures
CREATE TABLE `fee_structures` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `tuition_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `exam_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `library_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `lab_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fee_structures_course` (`course_id`),
  CONSTRAINT `fk_fee_structures_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Students
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `register_no` VARCHAR(30) NULL DEFAULT NULL,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `course_id` INT UNSIGNED NULL DEFAULT NULL,
  `admission_status` ENUM('Not Applied', 'Submitted', 'Under Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Not Applied',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_user` (`user_id`),
  UNIQUE KEY `uq_students_register_no` (`register_no`),
  KEY `idx_students_course` (`course_id`),
  KEY `idx_students_admission_status` (`admission_status`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_students_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Student Profiles (Extended Personal/Contact/Academic Details)
CREATE TABLE `student_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `dob` DATE NULL DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Other', 'Prefer not to say') NULL DEFAULT NULL,
  `mobile` VARCHAR(15) NOT NULL DEFAULT '',
  `guardian_name` VARCHAR(120) NOT NULL DEFAULT '',
  `guardian_mobile` VARCHAR(15) NOT NULL DEFAULT '',
  `address_line` VARCHAR(255) NOT NULL DEFAULT '',
  `city` VARCHAR(100) NOT NULL DEFAULT '',
  `state` VARCHAR(100) NOT NULL DEFAULT '',
  `pin_code` VARCHAR(10) NOT NULL DEFAULT '',
  `previous_school` VARCHAR(180) NOT NULL DEFAULT '',
  `board_university` VARCHAR(120) NOT NULL DEFAULT '',
  `percentage` DECIMAL(5,2) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_profiles_student` (`student_id`),
  CONSTRAINT `fk_student_profiles_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Admissions (One active application per student)
CREATE TABLE `admissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `application_no` VARCHAR(30) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
  `full_name` VARCHAR(160) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other', 'Prefer not to say') NOT NULL,
  `guardian_name` VARCHAR(120) NOT NULL,
  `guardian_mobile` VARCHAR(15) NOT NULL,
  `address_summary` VARCHAR(400) NOT NULL,
  `previous_qualification` VARCHAR(120) NOT NULL,
  `board_university` VARCHAR(120) NOT NULL,
  `percentage` DECIMAL(5,2) NOT NULL,
  `study_mode` ENUM('Full-Time', 'Part-Time', 'Online / Hybrid') NOT NULL DEFAULT 'Full-Time',
  `status` ENUM('Submitted', 'Under Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Submitted',
  `admin_remarks` VARCHAR(500) NULL DEFAULT NULL,
  `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admissions_student` (`student_id`),
  UNIQUE KEY `uq_admissions_application_no` (`application_no`),
  UNIQUE KEY `uq_admissions_email` (`email`),
  KEY `idx_admissions_course` (`course_id`),
  KEY `idx_admissions_status` (`status`),
  CONSTRAINT `fk_admissions_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_admissions_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_admissions_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Fee Payments
CREATE TABLE `fee_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `transaction_id` VARCHAR(40) NOT NULL,
  `receipt_no` VARCHAR(40) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('UPI', 'Debit Card', 'Credit Card', 'Net Banking') NOT NULL,
  `payment_status` ENUM('Successful', 'Pending', 'Failed') NOT NULL DEFAULT 'Successful',
  `balance_after` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `remarks` VARCHAR(255) NULL DEFAULT NULL,
  `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fee_payments_txn` (`transaction_id`),
  UNIQUE KEY `uq_fee_payments_receipt` (`receipt_no`),
  KEY `idx_fee_payments_student_status` (`student_id`, `payment_status`, `paid_at`),
  KEY `idx_fee_payments_course` (`course_id`),
  CONSTRAINT `fk_fee_payments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_fee_payments_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Leave Applications
CREATE TABLE `leave_applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `leave_ref_no` VARCHAR(30) NOT NULL,
  `leave_type` ENUM('Medical', 'Personal', 'Academic', 'Family Emergency') NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_days` SMALLINT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `admin_remarks` VARCHAR(500) NULL DEFAULT NULL,
  `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_leave_ref_no` (`leave_ref_no`),
  KEY `idx_leave_student_status` (`student_id`, `status`, `start_date`),
  CONSTRAINT `fk_leave_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_leave_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Notifications
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `message` VARCHAR(400) NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
  `link_url` VARCHAR(255) NOT NULL DEFAULT '',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Admission Documents (Uploaded marksheets / academic proofs)
CREATE TABLE `admission_documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admission_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `doc_type` VARCHAR(40) NOT NULL DEFAULT 'Marksheet',
  `original_name` VARCHAR(200) NOT NULL,
  `stored_name` VARCHAR(120) NOT NULL,
  `mime_type` VARCHAR(80) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admission_doc_type` (`admission_id`, `doc_type`),
  KEY `idx_adm_docs_student` (`student_id`),
  CONSTRAINT `fk_adm_docs_admission` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_adm_docs_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Admin & Governance Audit Logs
CREATE TABLE `admin_audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `actor_role` VARCHAR(30) NOT NULL DEFAULT 'admin',
  `actor_name` VARCHAR(120) NOT NULL DEFAULT '',
  `action_type` VARCHAR(60) NOT NULL,
  `target_type` VARCHAR(40) NOT NULL,
  `target_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `summary` VARCHAR(255) NOT NULL,
  `details` TEXT NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin_date` (`admin_id`, `created_at`),
  KEY `idx_audit_action` (`action_type`, `created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Course Timetable
CREATE TABLE `course_timetable` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `day_of_week` ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `subject_code` VARCHAR(20) NOT NULL,
  `subject_name` VARCHAR(120) NOT NULL,
  `faculty_name` VARCHAR(100) NOT NULL,
  `room_no` VARCHAR(30) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_timetable_course_day` (`course_id`, `semester`, `day_of_week`, `start_time`),
  CONSTRAINT `fk_timetable_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Student Attendance
CREATE TABLE `student_attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_code` VARCHAR(20) NOT NULL,
  `subject_name` VARCHAR(120) NOT NULL,
  `classes_attended` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `classes_conducted` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_student_subj` (`student_id`, `semester`, `subject_code`),
  KEY `idx_attendance_course` (`course_id`, `semester`),
  CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_admin` FOREIGN KEY (`updated_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Campus Notices & Announcements
CREATE TABLE `campus_notices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `category` ENUM('Academic', 'Exam', 'Event', 'Scholarship', 'Urgent') NOT NULL DEFAULT 'Academic',
  `audience` ENUM('All Students', 'Approved Only') NOT NULL DEFAULT 'All Students',
  `body` TEXT NOT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `published_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notices_pin_date` (`is_pinned`, `created_at`),
  CONSTRAINT `fk_notices_admin` FOREIGN KEY (`published_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Student Helpdesk & Certificate Requests
CREATE TABLE `support_tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `ticket_no` VARCHAR(30) NOT NULL,
  `category` ENUM('Bonafide Certificate', 'Fee & Receipt Query', 'ID Card / Academic', 'Technical Support', 'Other') NOT NULL,
  `priority` ENUM('Normal', 'High') NOT NULL DEFAULT 'Normal',
  `subject` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `status` ENUM('Open', 'In Progress', 'Resolved', 'Closed') NOT NULL DEFAULT 'Open',
  `admin_reply` VARCHAR(600) NULL DEFAULT NULL,
  `handled_by` INT UNSIGNED NULL DEFAULT NULL,
  `resolved_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tickets_no` (`ticket_no`),
  KEY `idx_tickets_student_status` (`student_id`, `status`, `created_at`),
  CONSTRAINT `fk_tickets_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tickets_admin` FOREIGN KEY (`handled_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Day-Wise Student Attendance Logs (Per-session P/A register)
CREATE TABLE `student_attendance_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_code` VARCHAR(20) NOT NULL,
  `class_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `status` ENUM('P', 'A') NOT NULL DEFAULT 'P',
  `topic` VARCHAR(160) NOT NULL DEFAULT 'Regular Lecture',
  `marked_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_att_log_session` (`student_id`, `semester`, `subject_code`, `class_date`, `start_time`),
  KEY `idx_att_log_lookup` (`student_id`, `subject_code`, `class_date`),
  CONSTRAINT `fk_att_log_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_log_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_log_admin` FOREIGN KEY (`marked_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Academic Calendar of Events
CREATE TABLE `academic_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `event_type` ENUM('Academic', 'Exam', 'Holiday', 'Cultural / Tech', 'Deadline') NOT NULL DEFAULT 'Academic',
  `event_date` DATE NOT NULL,
  `end_date` DATE NULL DEFAULT NULL,
  `start_time` TIME NULL DEFAULT NULL,
  `venue` VARCHAR(120) NOT NULL DEFAULT 'Main Campus',
  `description` VARCHAR(500) NOT NULL DEFAULT '',
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_date_type` (`event_date`, `event_type`),
  CONSTRAINT `fk_events_admin` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Student Exam Results & GPA
CREATE TABLE `student_results` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_code` VARCHAR(20) NOT NULL,
  `subject_name` VARCHAR(120) NOT NULL,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `internal_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `external_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `total_marks` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `grade` VARCHAR(4) NOT NULL,
  `grade_point` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `result_status` ENUM('Pass', 'Fail') NOT NULL DEFAULT 'Pass',
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result_student_subj` (`student_id`, `semester`, `subject_code`),
  CONSTRAINT `fk_result_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_result_admin` FOREIGN KEY (`updated_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Campus Library Catalog
CREATE TABLE `library_books` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `isbn` VARCHAR(30) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `author` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `total_copies` SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  `available_copies` SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  `shelf_location` VARCHAR(40) NOT NULL DEFAULT 'SEC-A1',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_books_isbn` (`isbn`),
  KEY `idx_books_cat` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Library Circulation / Issued Books
CREATE TABLE `library_issues` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `issued_at` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `returned_at` DATE NULL DEFAULT NULL,
  `status` ENUM('Issued', 'Returned', 'Overdue') NOT NULL DEFAULT 'Issued',
  `fine_amount` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lib_issue_student` (`student_id`, `status`),
  CONSTRAINT `fk_lib_issue_book` FOREIGN KEY (`book_id`) REFERENCES `library_books` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_lib_issue_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Teachers (Faculty Profiles)
CREATE TABLE `teachers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `employee_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Assistant Professor',
  `qualification` VARCHAR(120) NOT NULL DEFAULT 'M.Tech / Ph.D.',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teachers_user` (`user_id`),
  UNIQUE KEY `uq_teachers_code` (`employee_code`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_teachers_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. Management Users (Executive & Finance Governance)
CREATE TABLE `management_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `employee_code` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Director of Finance & Operations',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mgmt_user` (`user_id`),
  UNIQUE KEY `uq_mgmt_code` (`employee_code`),
  CONSTRAINT `fk_mgmt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. Teacher Subject Allocations
CREATE TABLE `teacher_subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_code` VARCHAR(20) NOT NULL,
  `subject_name` VARCHAR(120) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teacher_subj` (`teacher_id`, `course_id`, `semester`, `subject_code`),
  CONSTRAINT `fk_ts_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ts_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. Faculty Assignments
CREATE TABLE `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_code` VARCHAR(20) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `due_date` DATE NOT NULL,
  `max_marks` SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_course` (`course_id`, `semester`, `due_date`),
  CONSTRAINT `fk_asg_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_asg_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. Student Assignment Submissions
CREATE TABLE `assignment_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `submission_text` TEXT NOT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `marks_awarded` DECIMAL(5,2) NULL DEFAULT NULL,
  `feedback` VARCHAR(400) NULL DEFAULT NULL,
  `graded_by` INT UNSIGNED NULL DEFAULT NULL,
  `graded_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_asg_sub_student` (`assignment_id`, `student_id`),
  CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sub_grader` FOREIGN KEY (`graded_by`) REFERENCES `teachers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. Teacher & Staff Payroll Payouts (Managed by Management)
CREATE TABLE `staff_payroll` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `staff_user_id` INT UNSIGNED NOT NULL,
  `staff_role` ENUM('teacher', 'admin', 'management') NOT NULL DEFAULT 'teacher',
  `employee_code` VARCHAR(30) NOT NULL,
  `staff_name` VARCHAR(120) NOT NULL,
  `department_name` VARCHAR(120) NOT NULL DEFAULT 'General Administration',
  `pay_month` CHAR(7) NOT NULL,
  `base_salary` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `allowances` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `deductions` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `net_payout` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('Bank Transfer', 'NEFT', 'Cheque') NOT NULL DEFAULT 'Bank Transfer',
  `payout_ref` VARCHAR(40) NOT NULL,
  `status` ENUM('Pending', 'Paid') NOT NULL DEFAULT 'Pending',
  `paid_at` DATETIME NULL DEFAULT NULL,
  `remarks` VARCHAR(255) NULL DEFAULT NULL,
  `processed_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payroll_user_month` (`staff_user_id`, `pay_month`),
  UNIQUE KEY `uq_payroll_ref` (`payout_ref`),
  KEY `idx_payroll_month_status` (`pay_month`, `status`),
  CONSTRAINT `fk_payroll_user` FOREIGN KEY (`staff_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payroll_mgmt` FOREIGN KEY (`processed_by`) REFERENCES `management_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. Student Scholarships & Fee Waivers
CREATE TABLE `student_scholarships` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `scheme_name` VARCHAR(160) NOT NULL,
  `waiver_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2026-27',
  `status` ENUM('Approved', 'Revoked') NOT NULL DEFAULT 'Approved',
  `remarks` VARCHAR(300) NULL DEFAULT NULL,
  `approved_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_scholarship_student` (`student_id`, `status`),
  CONSTRAINT `fk_schol_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_schol_mgmt` FOREIGN KEY (`approved_by`) REFERENCES `management_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. Campus Expenses & Department Budgets
CREATE TABLE `campus_expenses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NULL DEFAULT NULL,
  `category` ENUM('Lab Equipment', 'Infrastructure', 'Events & Tech Fest', 'Library Books', 'Utilities', 'Other') NOT NULL DEFAULT 'Other',
  `title` VARCHAR(160) NOT NULL,
  `vendor_name` VARCHAR(120) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expense_date` DATE NOT NULL,
  `approval_status` ENUM('Approved', 'Pending') NOT NULL DEFAULT 'Approved',
  `remarks` VARCHAR(300) NULL DEFAULT NULL,
  `recorded_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expense_date` (`expense_date`, `approval_status`),
  CONSTRAINT `fk_exp_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_exp_mgmt` FOREIGN KEY (`recorded_by`) REFERENCES `management_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data (Password for all demo accounts below: "password")
-- Hash generated via PHP password_hash('password', PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO `departments` (`id`, `code`, `name`) VALUES
(1, 'CSE', 'Computer Science & Engineering'),
(2, 'ECE', 'Electronics & Communication Engineering'),
(3, 'ME',  'Mechanical Engineering'),
(4, 'MGMT', 'School of Management & Computer Applications');

INSERT INTO `courses` (`id`, `department_id`, `code`, `name`, `duration_years`, `intake_capacity`, `is_active`) VALUES
(1, 1, 'BTCSE', 'B.Tech Computer Science & Engineering', 4, 120, 1),
(2, 2, 'BTECE', 'B.Tech Electronics & Communication', 4, 60, 1),
(3, 3, 'BTME',  'B.Tech Mechanical Engineering', 4, 60, 1),
(4, 4, 'BBA',   'Bachelor of Business Administration', 3, 60, 1),
(5, 1, 'MCA',   'Master of Computer Applications', 2, 60, 1);

INSERT INTO `fee_structures` (`course_id`, `tuition_fee`, `exam_fee`, `library_fee`, `lab_fee`, `total_fee`, `academic_year`) VALUES
(1, 105000.00, 6500.00, 4500.00, 9000.00, 125000.00, '2026-27'),
(2, 95000.00,  6500.00, 4500.00, 9000.00, 115000.00, '2026-27'),
(3, 90000.00,  6000.00, 4000.00, 8000.00, 108000.00, '2026-27'),
(4, 68000.00,  5000.00, 4000.00, 3000.00, 80000.00,  '2026-27'),
(5, 82000.00,  6000.00, 4000.00, 8000.00, 100000.00, '2026-27');

-- Admin Head, Student, Teacher & Management Accounts (Default password: "password")
INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `is_active`) VALUES
(1, 'admin@vanguardcollege.edu',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'aarav.sharma@student.edu',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
(3, 'priya.nair@student.edu',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
(4, 'rohan.verma@student.edu',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
(5, 'arvind.rao@vanguardcollege.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 1),
(6, 'kavitha.iyer@vanguardcollege.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','teacher', 1),
(7, 'management@vanguardcollege.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'management', 1);

INSERT INTO `admin_users` (`id`, `user_id`, `full_name`, `designation`) VALUES
(1, 1, 'Dr. Meera Kulkarni', 'Admin Head — Dean of Admissions & Student Affairs');

INSERT INTO `teachers` (`id`, `user_id`, `department_id`, `employee_code`, `full_name`, `designation`, `qualification`) VALUES
(1, 5, 1, 'TCH2026CSE01', 'Prof. Arvind Rao', 'Associate Professor', 'M.Tech (CSE), IISc'),
(2, 6, 1, 'TCH2026CSE02', 'Dr. Kavitha Iyer', 'Professor', 'Ph.D. (Applied Mathematics)');

INSERT INTO `management_users` (`id`, `user_id`, `employee_code`, `full_name`, `designation`) VALUES
(1, 7, 'MGT2026001', 'Mr. Vikramaditya Sen', 'Director of Finance & Institutional Governance');

INSERT INTO `teacher_subjects` (`teacher_id`, `course_id`, `semester`, `subject_code`, `subject_name`) VALUES
(1, 1, 1, 'CS101', 'Programming in C & Data Structures'),
(1, 1, 1, 'CS102', 'Data Structures Lab'),
(2, 1, 1, 'MA101', 'Engineering Mathematics I'),
(2, 1, 1, 'CS103', 'Discrete Mathematics'),
(2, 2, 1, 'MA101', 'Engineering Mathematics I');

INSERT INTO `students` (`id`, `user_id`, `register_no`, `first_name`, `last_name`, `course_id`, `admission_status`) VALUES
(1, 2, 'VIT2026CSE001', 'Aarav', 'Sharma', 1, 'Approved'),
(2, 3, NULL,            'Priya', 'Nair',   2, 'Under Review'),
(3, 4, NULL,            'Rohan', 'Verma',  NULL, 'Not Applied');

INSERT INTO `student_profiles` (`student_id`, `dob`, `gender`, `mobile`, `guardian_name`, `guardian_mobile`, `address_line`, `city`, `state`, `pin_code`, `previous_school`, `board_university`, `percentage`) VALUES
(1, '2006-04-18', 'Male',   '9845012345', 'Rajesh Sharma',  '9845098765', '24 Indiranagar 2nd Stage', 'Bengaluru', 'Karnataka', '560038', 'National Public School', 'CBSE', 92.40),
(2, '2006-09-11', 'Female', '9740112233', 'Suresh Nair',    '9740199887', '18 MG Road, Ravipuram',    'Kochi',     'Kerala',    '682016', 'Chinmaya Vidyalaya',     'ISC',  89.60),
(3, '2007-01-25', 'Male',   '9811223344', 'Alok Verma',     '9811998877', '42 Gomti Nagar',           'Lucknow',   'Uttar Pradesh', '226010', 'City Montessori School', 'ISC', 84.50);

INSERT INTO `admissions` (`student_id`, `course_id`, `application_no`, `academic_year`, `full_name`, `email`, `mobile`, `dob`, `gender`, `guardian_name`, `guardian_mobile`, `address_summary`, `previous_qualification`, `board_university`, `percentage`, `study_mode`, `status`, `admin_remarks`, `reviewed_by`, `reviewed_at`) VALUES
(1, 1, 'APP-2026-00001', '2026-27', 'Aarav Sharma', 'aarav.sharma@student.edu', '9845012345', '2006-04-18', 'Male', 'Rajesh Sharma', '9845098765', '24 Indiranagar 2nd Stage, Bengaluru, Karnataka - 560038', 'Class XII (PCM)', 'CBSE', 92.40, 'Full-Time', 'Approved', 'Merit seat confirmed. Register number assigned.', 1, '2026-08-05 11:30:00'),
(2, 2, 'APP-2026-00002', '2026-27', 'Priya Nair',   'priya.nair@student.edu',   '9740112233', '2006-09-11', 'Female', 'Suresh Nair', '9740199887', '18 MG Road, Ravipuram, Kochi, Kerala - 682016', 'Class XII (PCM)', 'ISC', 89.60, 'Full-Time', 'Under Review', 'Document verification in progress.', 1, '2026-08-12 15:10:00');

INSERT INTO `fee_payments` (`student_id`, `course_id`, `transaction_id`, `receipt_no`, `amount`, `payment_method`, `payment_status`, `balance_after`, `remarks`, `paid_at`) VALUES
(1, 1, 'TXN20260806101522A1B2', 'RCPT-2026-00001', 62500.00, 'Net Banking', 'Successful', 62500.00, 'First installment tuition & admission fee', '2026-08-06 10:15:22'),
(1, 1, 'TXN20260910142010C3D4', 'RCPT-2026-00002', 25000.00, 'UPI',         'Successful', 37500.00, 'Second installment lab & exam fee',      '2026-09-10 14:20:10');

INSERT INTO `leave_applications` (`student_id`, `leave_ref_no`, `leave_type`, `start_date`, `end_date`, `total_days`, `reason`, `status`, `admin_remarks`, `reviewed_by`, `reviewed_at`) VALUES
(1, 'LV-2026-00001', 'Medical',  '2026-10-05', '2026-10-07', 3, 'Recovering from seasonal viral fever as advised by physician.', 'Approved', 'Medical certificate noted. Attendance condoned.', 1, '2026-10-04 17:00:00'),
(1, 'LV-2026-00002', 'Academic', '2026-12-22', '2026-12-24', 3, 'Representing college coding team at regional inter-university hackathon.', 'Pending', NULL, NULL, NULL);

INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `link_url`, `is_read`) VALUES
(2, 'Admission Approved', 'Your admission for B.Tech Computer Science & Engineering is approved. Register No: VIT2026CSE001.', 'success', 'student/status.php', 0),
(2, 'Fee Payment Received', 'Payment of Rs. 25,000.00 (RCPT-2026-00002) has been recorded.', 'info', 'student/fees.php', 1),
(3, 'Application Under Review', 'Your admission application APP-2026-00002 is currently under verification by the admissions office.', 'warning', 'student/status.php', 0);

INSERT INTO `admin_audit_logs` (`admin_id`, `action_type`, `target_type`, `target_id`, `summary`, `details`, `ip_address`, `created_at`) VALUES
(1, 'ADMISSION_STATUS_CHANGE', 'admission', 1, 'Approved admission APP-2026-00001 (Register No: VIT2026CSE001)', '{"status":"Approved","register_no":"VIT2026CSE001"}', '127.0.0.1', '2026-08-05 11:30:00'),
(1, 'ADMISSION_STATUS_CHANGE', 'admission', 2, 'Moved admission APP-2026-00002 to Under Review', '{"status":"Under Review"}', '127.0.0.1', '2026-08-12 15:10:00'),
(1, 'LEAVE_DECISION', 'leave', 1, 'Approved leave LV-2026-00001 for Aarav Sharma', '{"status":"Approved","total_days":3}', '127.0.0.1', '2026-10-04 17:00:00');

INSERT INTO `course_timetable` (`course_id`, `semester`, `day_of_week`, `start_time`, `end_time`, `subject_code`, `subject_name`, `faculty_name`, `room_no`) VALUES
(1, 1, 'Monday',    '09:00:00', '10:00:00', 'CS101', 'Programming in C & Data Structures', 'Prof. Arvind Rao',      'CS-201'),
(1, 1, 'Monday',    '10:15:00', '11:15:00', 'MA101', 'Engineering Mathematics I',          'Dr. Kavitha Iyer',      'LH-104'),
(1, 1, 'Tuesday',   '09:00:00', '11:00:00', 'CS102', 'Data Structures Lab',                'Prof. Arvind Rao',      'LAB-A1'),
(1, 1, 'Wednesday', '11:30:00', '12:30:00', 'CS103', 'Discrete Mathematics',               'Dr. Sanjay Menon',      'CS-202'),
(1, 1, 'Thursday',  '09:00:00', '10:00:00', 'PH101', 'Applied Physics for Computing',      'Dr. Nandini Bose',      'LH-102'),
(1, 1, 'Friday',    '14:00:00', '15:00:00', 'HS101', 'Technical Communication',            'Prof. Ritu Deshmukh',   'LH-108'),
(2, 1, 'Monday',    '09:00:00', '10:00:00', 'EC101', 'Basic Electronics & Circuits',       'Dr. Prakash Hegde',     'EC-101'),
(2, 1, 'Wednesday', '10:15:00', '11:15:00', 'MA101', 'Engineering Mathematics I',          'Dr. Kavitha Iyer',      'LH-104');

INSERT INTO `student_attendance` (`student_id`, `course_id`, `semester`, `subject_code`, `subject_name`, `classes_attended`, `classes_conducted`, `updated_by`) VALUES
(1, 1, 1, 'CS101', 'Programming in C & Data Structures', 34, 38, 1),
(1, 1, 1, 'MA101', 'Engineering Mathematics I',          28, 32, 1),
(1, 1, 1, 'CS102', 'Data Structures Lab',                15, 16, 1),
(1, 1, 1, 'CS103', 'Discrete Mathematics',               20, 28, 1),
(1, 1, 1, 'PH101', 'Applied Physics for Computing',      24, 30, 1);

INSERT INTO `campus_notices` (`title`, `category`, `audience`, `body`, `is_pinned`, `published_by`) VALUES
('Minimum 75% Attendance Mandatory for End-Semester Exams', 'Urgent', 'All Students', 'Students are reminded that a minimum of 75% subject-wise attendance is required to appear for the upcoming semester examinations. Monitor your attendance regularly under Attendance & Class.', 1, 1),
('Merit & Means Scholarship Renewal Window Open', 'Scholarship', 'Approved Only', 'Eligible students with CGPA >= 8.0 or > 85% qualifying score can submit scholarship renewal documents at the Academic Cell before the end of this month.', 1, 1),
('Annual Inter-College Hackathon & Tech Symposium 2026', 'Event', 'All Students', 'Registrations are open for InnovateVIT 2026. Participants representing the college may apply for Academic Leave with team details.', 0, 1),
('Digital Student ID Cards & Online Verification Live', 'Academic', 'Approved Only', 'Approved students can now access their Digital Smart ID Card and download verified Bonafide Certificates directly from the Student Portal.', 0, 1);

INSERT INTO `support_tickets` (`student_id`, `ticket_no`, `category`, `priority`, `subject`, `description`, `status`, `admin_reply`, `handled_by`, `resolved_at`) VALUES
(1, 'TKT-2026-00001', 'Bonafide Certificate', 'Normal', 'Bonafide certificate for internship verification', 'Requesting an official Bonafide enrollment certificate for winter internship onboarding.', 'Resolved', 'Your student enrollment is active. You can download your signed PDF Bonafide Certificate directly from the Digital ID Card page.', 1, '2026-11-15 11:20:00');

INSERT INTO `student_attendance_logs` (`student_id`, `course_id`, `semester`, `subject_code`, `class_date`, `start_time`, `end_time`, `status`, `topic`, `marked_by`) VALUES
(1, 1, 1, 'CS101', '2026-12-01', '09:00:00', '10:00:00', 'P', 'Pointers & Dynamic Memory Allocation', 1),
(1, 1, 1, 'CS101', '2026-12-03', '09:00:00', '10:00:00', 'P', 'Singly & Doubly Linked Lists', 1),
(1, 1, 1, 'CS101', '2026-12-07', '09:00:00', '10:00:00', 'A', 'Stack & Queue Applications', 1),
(1, 1, 1, 'CS101', '2026-12-10', '09:00:00', '10:00:00', 'P', 'Binary Trees & Traversals', 1),
(1, 1, 1, 'CS101', '2026-12-14', '09:00:00', '10:00:00', 'P', 'AVL Tree Rotations & Hashing', 1),
(1, 1, 1, 'MA101', '2026-12-02', '10:15:00', '11:15:00', 'P', 'Eigenvalues & Cayley-Hamilton Theorem', 1),
(1, 1, 1, 'MA101', '2026-12-05', '10:15:00', '11:15:00', 'A', 'Partial Differentiation & Jacobians', 1),
(1, 1, 1, 'MA101', '2026-12-09', '10:15:00', '11:15:00', 'P', 'Multiple Integrals & Applications', 1),
(1, 1, 1, 'MA101', '2026-12-12', '10:15:00', '11:15:00', 'P', 'Vector Calculus & Green Theorem', 1),
(1, 1, 1, 'CS102', '2026-12-01', '14:00:00', '16:00:00', 'P', 'Lab 6: Linked List Implementation', 1),
(1, 1, 1, 'CS102', '2026-12-08', '14:00:00', '16:00:00', 'P', 'Lab 7: Infix to Postfix & Eval', 1),
(1, 1, 1, 'CS102', '2026-12-15', '14:00:00', '16:00:00', 'P', 'Lab 8: BST Operations in C', 1),
(1, 1, 1, 'CS103', '2026-12-02', '11:30:00', '12:30:00', 'A', 'Mathematical Induction & Recurrence', 1),
(1, 1, 1, 'CS103', '2026-12-04', '11:30:00', '12:30:00', 'P', 'Relations, Equivalence & Posets', 1),
(1, 1, 1, 'CS103', '2026-12-09', '11:30:00', '12:30:00', 'A', 'Graph Theory & Planar Graphs', 1),
(1, 1, 1, 'CS103', '2026-12-11', '11:30:00', '12:30:00', 'P', 'Boolean Algebra & Lattices', 1),
(1, 1, 1, 'PH101', '2026-12-03', '09:00:00', '10:00:00', 'P', 'Quantum Mechanics Wave Equations', 1),
(1, 1, 1, 'PH101', '2026-12-06', '09:00:00', '10:00:00', 'P', 'Semiconductor Band Theory', 1),
(1, 1, 1, 'PH101', '2026-12-10', '09:00:00', '10:00:00', 'A', 'Optical Fibers & Laser Principles', 1),
(1, 1, 1, 'PH101', '2026-12-13', '09:00:00', '10:00:00', 'P', 'Superconductivity Overview', 1);

INSERT INTO `academic_events` (`title`, `event_type`, `event_date`, `end_date`, `start_time`, `venue`, `description`, `created_by`) VALUES
('Internal Assessment III (IA-3)', 'Exam', '2026-12-10', '2026-12-12', '09:30:00', 'Academic Block A & B', 'Mandatory third internal assessment for all Semester 1 undergraduate courses.', 1),
('Odd Semester Fee Installment Deadline', 'Deadline', '2026-12-20', NULL, '17:00:00', 'Online Fee Portal', 'Last date to clear remaining tuition & laboratory installments without late fee.', 1),
('InnovateVIT 2026 — 24h Hackathon', 'Cultural / Tech', '2026-12-22', '2026-12-23', '09:00:00', 'Main Auditorium & CS Labs', 'Annual inter-university coding marathon, hardware showcase, and tech talks.', 1),
('Christmas Campus Holiday', 'Holiday', '2026-12-25', NULL, NULL, 'Campus Closed', 'Official institutional holiday. Central Library remains closed.', 1),
('Practical & Lab Viva Examinations', 'Exam', '2026-12-28', '2026-12-30', '09:00:00', 'Department Laboratories', 'External practical assessment for CS102 and PH101 labs.', 1),
('New Year Academic Break', 'Holiday', '2027-01-01', NULL, NULL, 'Campus Closed', 'New Year holiday for students and faculty.', 1),
('End-Semester Theory Examinations Begin', 'Exam', '2027-01-05', '2027-01-18', '09:30:00', 'Exam Hall Complex', 'Minimum 75% attendance required for hall ticket eligibility.', 1),
('Republic Day Parade & Flag Hoisting', 'Holiday', '2027-01-26', NULL, '08:00:00', 'Central Quadrangle', 'Flag hoisting ceremony followed by cultural program.', 1);

INSERT INTO `student_results` (`student_id`, `semester`, `subject_code`, `subject_name`, `credits`, `internal_marks`, `external_marks`, `total_marks`, `grade`, `grade_point`, `result_status`, `updated_by`) VALUES
(1, 1, 'CS101', 'Programming in C & Data Structures', 4, 37.00, 52.00, 89.00, 'A+', 9.00, 'Pass', 1),
(1, 1, 'MA101', 'Engineering Mathematics I',          4, 34.00, 48.00, 82.00, 'A',  8.00, 'Pass', 1),
(1, 1, 'CS102', 'Data Structures Lab',                2, 39.00, 55.00, 94.00, 'O',  10.00, 'Pass', 1),
(1, 1, 'CS103', 'Discrete Mathematics',               3, 31.00, 45.00, 76.00, 'B+', 7.00, 'Pass', 1),
(1, 1, 'PH101', 'Applied Physics for Computing',      3, 35.00, 49.00, 84.00, 'A',  8.00, 'Pass', 1);

INSERT INTO `library_books` (`isbn`, `title`, `author`, `category`, `total_copies`, `available_copies`, `shelf_location`) VALUES
('978-0262046305', 'Introduction to Algorithms (CLRS)', 'Cormen, Leiserson, Rivest', 'Computer Science', 5, 4, 'CS-R1-01'),
('978-0131103627', 'The C Programming Language', 'Brian Kernighan & Dennis Ritchie', 'Computer Science', 6, 6, 'CS-R1-04'),
('978-0073383095', 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 'Mathematics', 4, 3, 'MA-R2-02'),
('978-0134685991', 'Effective Java', 'Joshua Bloch', 'Software Engineering', 3, 3, 'CS-R3-11'),
('978-0132350884', 'Clean Code', 'Robert C. Martin', 'Software Engineering', 4, 4, 'CS-R3-14'),
('978-0198061458', 'Engineering Physics', 'R.K. Gaur & S.L. Gupta', 'Applied Sciences', 5, 5, 'PH-R1-08');

INSERT INTO `library_issues` (`book_id`, `student_id`, `issued_at`, `due_date`, `returned_at`, `status`, `fine_amount`) VALUES
(1, 1, '2026-12-05', '2026-12-26', NULL, 'Issued', 0.00),
(3, 1, '2026-11-10', '2026-11-24', '2026-11-22', 'Returned', 0.00);

INSERT INTO `assignments` (`id`, `teacher_id`, `course_id`, `semester`, `subject_code`, `title`, `description`, `due_date`, `max_marks`) VALUES
(1, 1, 1, 1, 'CS101', 'Balanced BST & AVL Rotations Implementation', 'Implement insertion, deletion, and LL/RR/LR/RL rotations in C and submit your algorithm notes or repository URL.', '2026-12-24', 20),
(2, 2, 1, 1, 'MA101', 'Eigenvalues & Matrix Diagonalization Problem Set', 'Solve problems 1-8 from Module 3 and summarize your final answers and verification steps.', '2026-12-28', 15);

INSERT INTO `assignment_submissions` (`assignment_id`, `student_id`, `submission_text`, `submitted_at`, `marks_awarded`, `feedback`, `graded_by`, `graded_at`) VALUES
(1, 1, 'Implemented AVL tree rotations in C with O(log n) height balance checks and verified all 4 rotation test cases.', '2026-12-16 18:40:00', 19.00, 'Clean pointer handling and accurate complexity analysis.', 1, '2026-12-17 10:15:00');

INSERT INTO `staff_payroll` (`staff_user_id`, `staff_role`, `employee_code`, `staff_name`, `department_name`, `pay_month`, `base_salary`, `allowances`, `deductions`, `net_payout`, `payment_method`, `payout_ref`, `status`, `paid_at`, `remarks`, `processed_by`) VALUES
(5, 'teacher', 'TCH2026CSE01', 'Prof. Arvind Rao',   'Computer Science & Engineering', '2026-11', 78000.00, 12000.00, 6500.00, 83500.00, 'Bank Transfer', 'PAY-202611-001', 'Paid', '2026-11-30 17:15:00', 'November 2026 monthly faculty salary', 1),
(6, 'teacher', 'TCH2026CSE02', 'Dr. Kavitha Iyer',   'Computer Science & Engineering', '2026-11', 92000.00, 15000.00, 8000.00, 99000.00, 'Bank Transfer', 'PAY-202611-002', 'Paid', '2026-11-30 17:16:00', 'November 2026 monthly faculty salary', 1),
(1, 'admin',   'ADM2026001',   'Dr. Meera Kulkarni', 'Administration',                 '2026-11', 95000.00, 16000.00, 8500.00, 102500.00,'NEFT',          'PAY-202611-003', 'Paid', '2026-11-30 17:18:00', 'November 2026 Admin Head remuneration', 1),
(5, 'teacher', 'TCH2026CSE01', 'Prof. Arvind Rao',   'Computer Science & Engineering', '2026-12', 78000.00, 12000.00, 6500.00, 83500.00, 'Bank Transfer', 'PAY-202612-001', 'Paid', '2026-12-15 16:00:00', 'December 2026 salary + lab supervision allowance', 1),
(6, 'teacher', 'TCH2026CSE02', 'Dr. Kavitha Iyer',   'Computer Science & Engineering', '2026-12', 92000.00, 15000.00, 8000.00, 99000.00, 'Bank Transfer', 'PAY-202612-002', 'Pending', NULL, 'Queued for end-of-month disbursement', 1);

INSERT INTO `student_scholarships` (`student_id`, `scheme_name`, `waiver_amount`, `academic_year`, `status`, `remarks`, `approved_by`) VALUES
(2, 'Women in STEM Merit Scholarship', 15000.00, '2026-27', 'Approved', '89.6% ISC merit grant approved by Management Finance Committee.', 1);

INSERT INTO `campus_expenses` (`department_id`, `category`, `title`, `vendor_name`, `amount`, `expense_date`, `approval_status`, `remarks`, `recorded_by`) VALUES
(1, 'Lab Equipment', '10 High-Performance Linux Workstations for CS Lab', 'Apex Systems Bengaluru', 420000.00, '2026-10-18', 'Approved', 'CapEx upgrade for Data Structures & AI labs', 1),
(NULL, 'Library Books', 'IEEE Xplore & Print Textbooks Annual Procurement', 'Pearson & IEEE India', 145000.00, '2026-11-05', 'Approved', 'Central Library 2026-27 acquisition', 1),
(1, 'Events & Tech Fest', 'InnovateVIT 2026 Hackathon Prize & Logistics Grant', 'Campus Student Council', 65000.00, '2026-12-10', 'Approved', 'Approved annual technical symposium budget', 1);
