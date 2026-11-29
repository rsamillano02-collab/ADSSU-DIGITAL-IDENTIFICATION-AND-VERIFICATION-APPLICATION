-- ============================================================================
-- ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
-- Agusan del Sur State University (ADSSU)
-- Official Database Schema and Seed Data for phpMyAdmin
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `adssu_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `adssu_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Table: system_settings
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `system_title` VARCHAR(150) NOT NULL DEFAULT 'ADSSU Digital Identification and Verification Application',
  `system_acronym` VARCHAR(30) NOT NULL DEFAULT 'ADSSU-DIVA',
  `university_name` VARCHAR(200) NOT NULL DEFAULT 'Agusan del Sur State University',
  `university_tagline` VARCHAR(255) DEFAULT 'A Premier State University in Caraga Region',
  `campus_main` VARCHAR(150) DEFAULT 'San Teodoro, Bunawan, Agusan del Sur',
  `contact_email` VARCHAR(100) DEFAULT 'info@adssu.edu.ph',
  `contact_phone` VARCHAR(50) DEFAULT '(+63) 912-345-6789 / (085) 839-2450',
  `academic_year` VARCHAR(20) DEFAULT '2024-2025',
  `current_semester` VARCHAR(30) DEFAULT '1st Semester',
  `president_name` VARCHAR(120) DEFAULT 'Dr. Joy C. Capistrano',
  `president_title` VARCHAR(100) DEFAULT 'University President',
  `president_signature` VARCHAR(255) DEFAULT 'president_sig.png',
  `university_seal` VARCHAR(255) DEFAULT 'adssu_seal.png',
  `id_validity_years` INT DEFAULT 4,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`id`, `system_title`, `system_acronym`, `university_name`, `university_tagline`, `campus_main`, `contact_email`, `contact_phone`, `academic_year`, `current_semester`, `president_name`, `president_title`, `president_signature`, `university_seal`, `id_validity_years`) VALUES
(1, 'ADSSU Digital Identification & Verification Application', 'ADSSU-DIVA', 'Agusan del Sur State University', 'Cultivating Excellence, Transforming Lives, Sustaining Communities', 'San Teodoro, Bunawan, Agusan del Sur, Philippines 8506', 'registrar@adssu.edu.ph', '+63 948 123 4567 | (085) 839-2450', '2024-2025', '1st Semester', 'Dr. Joy C. Capistrano', 'University President', 'president_sig.png', 'adssu_seal.png', 4);

-- ----------------------------------------------------------------------------
-- Table: departments_colleges (The 5 Official Colleges of ADSSU Main Campus)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `departments_colleges`;
CREATE TABLE `departments_colleges` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `departments_colleges` (`id`, `code`, `name`, `description`) VALUES
(1, 'CA', 'College of Agriculture', 'Providing excellence in agriculture, animal science, crop science, and sustainable agro-food technologies.'),
(2, 'CCIS', 'College of Computing and Information Sciences', 'Center of development for computing systems, information technology, and digital innovation.'),
(3, 'CEIT', 'College of Engineering and Industrial Technology', 'Pioneering modern engineering, agricultural biosystems, civil works, electronics, and technical industries.'),
(4, 'CTE', 'College of Teacher Education', 'Center of excellence for transformative, values-oriented professional educators and teachers.'),
(5, 'CAS', 'College of Arts and Sciences', 'Fostering foundational sciences, applied mathematics, biology, environmental sciences, and humanities.');

-- ----------------------------------------------------------------------------
-- Table: courses_programs (Official Academic Offerings of ADSSU)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `courses_programs`;
CREATE TABLE `courses_programs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `college_id` INT NOT NULL,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `major` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`college_id`) REFERENCES `departments_colleges`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courses_programs` (`id`, `college_id`, `code`, `name`, `major`) VALUES
-- 1. College of Agriculture (CA)
(1, 1, 'BSA', 'Bachelor of Science in Agriculture', 'Crop Science / Animal Science Majors'),
(2, 1, 'BSAF', 'Bachelor of Science in Agroforestry', 'Agroforestry Systems'),
(3, 1, 'BS Agrib', 'Bachelor of Science in Agribusiness', 'Agri-Enterprise Management'),
(4, 1, 'DIFT', 'Diploma in Inland Fishery Technology', 'Fishery Technology'),

-- 2. College of Computing and Information Sciences (CCIS) - Exactly 2 courses: IT and IS
(5, 2, 'BSIT', 'Bachelor of Science in Information Technology', 'Network & Web Systems'),
(6, 2, 'BSIS', 'Bachelor of Science in Information Systems', 'Enterprise Information Systems'),

-- 3. College of Engineering and Industrial Technology (CEIT)
(7, 3, 'BSECE', 'Bachelor of Science in Electronics Engineering', 'Telecommunications & Electronics'),
(8, 3, 'BSABE', 'Bachelor of Science in Agricultural and Biosystems Engineering', 'Biosystems & Farm Mechanization'),
(9, 3, 'BSCE', 'Bachelor of Science in Civil Engineering', 'Structural & Infrastructure Engineering'),
(10, 3, 'BIT', 'Bachelor of Industrial Technology', 'Industrial Technical Specializations'),

-- 4. College of Teacher Education (CTE)
(11, 4, 'BEEd', 'Bachelor of Elementary Education', 'General Elementary Education'),
(12, 4, 'BSEd', 'Bachelor of Secondary Education', 'English, Mathematics, Science, Social Studies'),
(13, 4, 'BTLEd', 'Bachelor of Technology and Livelihood Education', 'Home Economics & Industrial Arts'),
(14, 4, 'ABEL', 'Bachelor of Arts in English Language', 'Applied English Linguistics'),

-- 5. College of Arts and Sciences (CAS)
(15, 5, 'BS Bio', 'Bachelor of Science in Biology', 'Biological Sciences'),
(16, 5, 'BSAM', 'Bachelor of Science in Applied Mathematics', 'Applied Mathematical Computing'),
(17, 5, 'BSES', 'Bachelor of Science in Environmental Science', 'Environmental Management & Conservation');

-- ----------------------------------------------------------------------------
-- Table: users (System Accounts: Admin, Staff, Security Guard)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('admin', 'staff', 'security', 'student', 'faculty') NOT NULL DEFAULT 'student',
  `related_id` VARCHAR(50) DEFAULT NULL COMMENT 'Stores student_id or employee_id if linked',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `profile_image` VARCHAR(255) DEFAULT 'default_avatar.png',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System Staff & Guard Credentials
-- Passwords: admin -> admin123 | guard -> guard123 | registrar -> registrar123 (or staff123)
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `related_id`, `status`, `profile_image`, `created_at`) VALUES
(1, 'admin', '$2y$12$qvGBYIjjwmFDMlToZ3Ko8Oae20WMgT4Tr/kc0E.tZnD7VPimYB6J6', 'Engr. Mark Joshua Gomez', 'admin@adssu.edu.ph', 'admin', NULL, 'active', 'admin_avatar.png', NOW()),
(2, 'guard', '$2y$12$Z87JSkLg7ps5SFfsQKUfIulPjPPkTW7ADwPQP8bR8lMgDT6JmELc6', 'Officer Roberto Martinez', 'security.main@adssu.edu.ph', 'security', NULL, 'active', 'guard_avatar.png', NOW()),
(3, 'registrar', '$2y$12$SCi1c7yc03GY2gkvx4Bgw.3/JWH3p41nLP5gBHBzVkst.caprmDsW', 'Prof. Helen D. Alcantara', 'registrar@adssu.edu.ph', 'staff', NULL, 'active', 'staff_avatar.png', NOW());

-- ----------------------------------------------------------------------------
-- Table: students (Clean Slate - User registers bona fide ADSSU students)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(60) NOT NULL,
  `middle_name` VARCHAR(60) DEFAULT NULL,
  `last_name` VARCHAR(60) NOT NULL,
  `suffix` VARCHAR(15) DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `birthdate` DATE NOT NULL,
  `blood_type` VARCHAR(5) DEFAULT 'O+',
  `contact_no` VARCHAR(25) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Must be an @adssu.edu.ph institutional email',
  `google_avatar_url` TEXT NULL COMMENT 'Google Workspace Profile Picture URL',
  `home_address` TEXT NOT NULL,
  `campus` VARCHAR(80) NOT NULL DEFAULT 'Bunawan Main Campus',
  `college_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  `year_level` VARCHAR(20) NOT NULL DEFAULT '1st Year',
  `academic_year_admitted` VARCHAR(20) DEFAULT '2024-2025',
  `emergency_contact_person` VARCHAR(100) NOT NULL,
  `emergency_contact_no` VARCHAR(25) NOT NULL,
  `emergency_relationship` VARCHAR(50) DEFAULT 'Parent / Guardian',
  `emergency_address` TEXT NULL,
  `release_date` DATE NULL,
  `photo` VARCHAR(255) DEFAULT 'default_avatar.png',
  `signature_image` VARCHAR(255) DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL UNIQUE,
  `barcode` VARCHAR(30) NOT NULL UNIQUE,
  `status` ENUM('Active', 'Inactive', 'Graduated', 'Suspended', 'Transferred', 'Pending') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`college_id`) REFERENCES `departments_colleges`(`id`),
  FOREIGN KEY (`course_id`) REFERENCES `courses_programs`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: faculty_staff (Clean Slate - User registers bona fide ADSSU staff)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `faculty_staff`;
CREATE TABLE `faculty_staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_id` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(60) NOT NULL,
  `middle_name` VARCHAR(60) DEFAULT NULL,
  `last_name` VARCHAR(60) NOT NULL,
  `suffix` VARCHAR(15) DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
  `birthdate` DATE NOT NULL,
  `blood_type` VARCHAR(5) DEFAULT 'O+',
  `contact_no` VARCHAR(25) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Must be an @adssu.edu.ph institutional email',
  `google_avatar_url` TEXT NULL,
  `role_type` ENUM('Faculty', 'Staff') NOT NULL DEFAULT 'Faculty',
  `department` VARCHAR(100) NOT NULL,
  `designation` VARCHAR(100) NOT NULL,
  `employment_type` ENUM('Permanent', 'Contractual', 'Part-Time', 'Designated Admin') NOT NULL DEFAULT 'Permanent',
  `campus` VARCHAR(80) NOT NULL DEFAULT 'Bunawan Main Campus',
  `emergency_contact_person` VARCHAR(100) NOT NULL,
  `emergency_contact_no` VARCHAR(25) NOT NULL,
  `photo` VARCHAR(255) DEFAULT 'default_avatar.png',
  `signature_image` VARCHAR(255) DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL UNIQUE,
  `status` ENUM('Active', 'On Leave', 'Resigned', 'Retired', 'Pending') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: id_cards
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `id_cards`;
CREATE TABLE `id_cards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `card_number` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Visual Serial e.g., ADSSU-2024-001042',
  `member_type` ENUM('student', 'faculty_staff') NOT NULL DEFAULT 'student',
  `member_id` INT NOT NULL COMMENT 'Points to students.id or faculty_staff.id',
  `member_identifier` VARCHAR(30) NOT NULL COMMENT 'student_id or employee_id',
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2024-2025',
  `issue_date` DATE NOT NULL,
  `release_date` DATE NULL,
  `expiry_date` DATE NOT NULL,
  `qr_token` VARCHAR(64) NOT NULL UNIQUE,
  `status` ENUM('Active', 'Expired', 'Lost', 'Revoked', 'Damaged', 'Reissued', 'Pending') NOT NULL DEFAULT 'Pending',
  `printed_count` INT NOT NULL DEFAULT 0,
  `last_printed_at` DATETIME DEFAULT NULL,
  `issued_by` VARCHAR(100) DEFAULT 'Registrar Office',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (`member_identifier`),
  INDEX (`qr_token`),
  INDEX (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: verification_logs
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `verification_logs`;
CREATE TABLE `verification_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `identifier` VARCHAR(50) NOT NULL COMMENT 'student_id or employee_id',
  `holder_name` VARCHAR(150) NOT NULL,
  `member_type` VARCHAR(30) NOT NULL DEFAULT 'Student',
  `verification_mode` ENUM('QR_Camera_Scan', 'Barcode_Scan', 'Manual_Search', 'Public_Portal') NOT NULL DEFAULT 'QR_Camera_Scan',
  `checkpoint` ENUM('Main Gate', 'CEIT Building Gate', 'RIDE Gate (ICT Building)') NOT NULL DEFAULT 'Main Gate',
  `verification_status` ENUM('Valid', 'Invalid', 'Expired', 'Revoked', 'Suspended') NOT NULL,
  `verified_by_user` VARCHAR(100) DEFAULT 'Gate Security Officer',
  `remarks` TEXT NULL,
  `ip_address` VARCHAR(50) DEFAULT NULL,
  `scanned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: id_requests
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `id_requests`;
CREATE TABLE `id_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tracking_number` VARCHAR(30) NOT NULL UNIQUE,
  `applicant_type` ENUM('Student', 'Faculty', 'Staff') NOT NULL DEFAULT 'Student',
  `id_number` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `contact_no` VARCHAR(25) NOT NULL,
  `college_or_dept` VARCHAR(150) NOT NULL,
  `course_or_position` VARCHAR(150) NOT NULL,
  `request_type` ENUM('New ID', 'Renewal', 'Replacement - Lost ID', 'Replacement - Damaged ID', 'Data Correction') NOT NULL,
  `reason` TEXT NOT NULL,
  `photo_file` VARCHAR(255) DEFAULT NULL,
  `proof_document` VARCHAR(255) DEFAULT NULL COMMENT 'COR, Affidavit of Loss, or Old ID image',
  `status` ENUM('Pending', 'Under Review', 'Approved', 'Printing', 'Ready for Pickup', 'Completed', 'Rejected') NOT NULL DEFAULT 'Pending',
  `admin_remarks` TEXT NULL,
  `processed_by` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: activity_logs
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `username` VARCHAR(50) DEFAULT 'System',
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` (`id`, `user_id`, `username`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'admin', 'System Initialized', 'Database initialized with official ADSSU colleges (CA, CCIS, CEIT, CTE, CAS) and 3 campus entrance gates.', '127.0.0.1', NOW());

SET FOREIGN_KEY_CHECKS = 1;
