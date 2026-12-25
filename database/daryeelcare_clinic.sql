-- =====================================================================
-- DaryeelCare Clinic Management System — database
-- Database: daryeelcare_clinic
--
-- How to import:
--   phpMyAdmin > Import > choose this file > Go
--   (the file creates the database by itself, so you do not have to)
--
-- All people, phone numbers and medical records below are FICTIONAL test data.
-- Every test account uses the password:  Daryeel@2026
-- Appointment dates are calculated from the day you import (CURDATE()),
-- so "today" in the doctor pages always has appointments to show.
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+03:00";

CREATE DATABASE IF NOT EXISTS `daryeelcare_clinic`
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `daryeelcare_clinic`;

-- Importing again starts from a clean database
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `lab_results`, `visits`, `appointments`, `doctor_schedules`, `patients`, `doctors`, `departments`, `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users — everyone who can log in (admin, doctor, patient)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(100) NOT NULL,
  `phone`         VARCHAR(20)  NOT NULL,
  `email`         VARCHAR(100) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','doctor','patient') NOT NULL DEFAULT 'patient',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  KEY `role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. departments — clinic sections
-- ---------------------------------------------------------------------
CREATE TABLE `departments` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. doctors — extra details of a user whose role is doctor
-- ---------------------------------------------------------------------
CREATE TABLE `doctors` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`        INT(11)      NOT NULL,
  `department_id`  INT(11)      NOT NULL,
  `specialization` VARCHAR(100) DEFAULT NULL,
  `room`           VARCHAR(20)  DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `doctors_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `doctors_department_fk` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. doctor_schedules — the working hours of a doctor, one row per day
--    day_of_week: 1 = Monday ... 7 = Sunday (same as PHP date('N'))
-- ---------------------------------------------------------------------
CREATE TABLE `doctor_schedules` (
  `id`           INT(11)    NOT NULL AUTO_INCREMENT,
  `doctor_id`    INT(11)    NOT NULL,
  `day_of_week`  TINYINT(4) NOT NULL,
  `start_time`   TIME       NOT NULL,
  `end_time`     TIME       NOT NULL,
  `slot_minutes` TINYINT(4) NOT NULL DEFAULT 20,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctor_day` (`doctor_id`, `day_of_week`),
  CONSTRAINT `schedules_doctor_fk` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schedules_day_check` CHECK (`day_of_week` BETWEEN 1 AND 7),
  CONSTRAINT `schedules_time_check` CHECK (`start_time` < `end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. patients — extra details of a user whose role is patient
-- ---------------------------------------------------------------------
CREATE TABLE `patients` (
  `id`                INT(11)     NOT NULL AUTO_INCREMENT,
  `user_id`           INT(11)     NOT NULL,
  `gender`            ENUM('male','female') NOT NULL,
  `date_of_birth`     DATE        DEFAULT NULL,
  `blood_group`       VARCHAR(5)  DEFAULT NULL,
  `address`           VARCHAR(150) DEFAULT NULL,
  `emergency_contact` VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `patients_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. appointments
--    pending  -> approved -> completed   (normal path)
--    pending  -> rejected                (admin or doctor says no)
--    pending/approved -> cancelled       (patient or admin cancels)
--    approved -> no_show                 (patient did not come)
--
--    slot_active is 1 while the time is taken and NULL when the time is free again
--    (cancelled or rejected). The UNIQUE key then stops two active bookings of the
--    same doctor at the same date and time, because MySQL allows many NULLs.
-- ---------------------------------------------------------------------
CREATE TABLE `appointments` (
  `id`               INT(11)      NOT NULL AUTO_INCREMENT,
  `patient_id`       INT(11)      NOT NULL,
  `doctor_id`        INT(11)      NOT NULL,
  `appointment_date` DATE         NOT NULL,
  `appointment_time` TIME         NOT NULL,
  `reason`           VARCHAR(255) DEFAULT NULL,
  `status`           ENUM('pending','approved','rejected','cancelled','completed','no_show') NOT NULL DEFAULT 'pending',
  `status_note`      VARCHAR(255) DEFAULT NULL,
  `slot_active`      TINYINT(1)   DEFAULT 1,
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctor_slot` (`doctor_id`, `appointment_date`, `appointment_time`, `slot_active`),
  KEY `patient_id` (`patient_id`),
  KEY `date_status` (`appointment_date`, `status`),
  CONSTRAINT `appointments_patient_fk` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `appointments_doctor_fk` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. visits — what the doctor recorded for one appointment
-- ---------------------------------------------------------------------
CREATE TABLE `visits` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `appointment_id` INT(11)      NOT NULL,
  `diagnosis`      VARCHAR(255) NOT NULL,
  `prescription`   TEXT         DEFAULT NULL,
  `notes`          TEXT         DEFAULT NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_id` (`appointment_id`),
  CONSTRAINT `visits_appointment_fk` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. lab_results — tests ordered during a visit and their results
-- ---------------------------------------------------------------------
CREATE TABLE `lab_results` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `visit_id`   INT(11)      NOT NULL,
  `test_name`  VARCHAR(100) NOT NULL,
  `status`     ENUM('pending','completed') NOT NULL DEFAULT 'pending',
  `result`     VARCHAR(255) DEFAULT NULL,
  `file_path`  VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `result_at`  DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visit_id` (`visit_id`),
  KEY `status` (`status`),
  CONSTRAINT `lab_results_visit_fk` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- SAMPLE DATA (fictional)
-- =====================================================================

-- Password of every account below: Daryeel@2026
INSERT INTO `users` (`id`, `full_name`, `phone`, `email`, `password_hash`, `role`) VALUES
(1,  'Clinic Administrator', '0610000001', 'admin@daryeelcare.test',  '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'admin'),
(2,  'Dr. Ahmed Nur',        '0610000002', 'ahmed@daryeelcare.test',  '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'doctor'),
(3,  'Dr. Sahra Omar',       '0610000003', 'sahra@daryeelcare.test',  '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'doctor'),
(4,  'Dr. Yasmin Farah',     '0610000004', 'yasmin@daryeelcare.test', '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'doctor'),
(5,  'Dr. Bashir Ali',       '0610000005', 'bashir@daryeelcare.test', '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'doctor'),
(6,  'Faadumo Hassan',       '0610000006', NULL,                      '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'patient'),
(7,  'Mahad Abdi',           '0610000007', NULL,                      '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'patient'),
(8,  'Ifrah Yusuf',          '0610000008', NULL,                      '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'patient'),
(9,  'Liban Warsame',        '0610000009', NULL,                      '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'patient'),
(10, 'Nasra Ahmed',          '0610000010', NULL,                      '$2y$10$QODx1EUyc/kJWHn59YpkpOsMWFA6z4YZv2vOip.n2XEoAI/QJTzTe', 'patient');

INSERT INTO `departments` (`id`, `name`, `description`) VALUES
(1, 'General Medicine', 'Common illnesses, check-ups and first treatment'),
(2, 'Paediatrics',      'Medical care for babies and children'),
(3, 'Maternity',        'Pregnancy check-ups and care for mothers'),
(4, 'Dental Care',      'Tooth pain, cleaning and fillings');

INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `room`) VALUES
(1, 2, 1, 'General practitioner', 'Room 1'),
(2, 3, 2, 'Children''s doctor',   'Room 2'),
(3, 4, 3, 'Midwife and obstetrics', 'Room 3'),
(4, 5, 4, 'Dentist',              'Room 4');

-- Dr. Ahmed and Dr. Sahra work every day (so demo data always works);
-- the others work Saturday to Thursday (Friday off).
INSERT INTO `doctor_schedules` (`doctor_id`, `day_of_week`, `start_time`, `end_time`, `slot_minutes`) VALUES
(1, 1, '08:00', '16:00', 20), (1, 2, '08:00', '16:00', 20), (1, 3, '08:00', '16:00', 20), (1, 4, '08:00', '16:00', 20),
(1, 5, '08:00', '16:00', 20), (1, 6, '08:00', '16:00', 20), (1, 7, '08:00', '16:00', 20),
(2, 1, '08:00', '14:00', 30), (2, 2, '08:00', '14:00', 30), (2, 3, '08:00', '14:00', 30), (2, 4, '08:00', '14:00', 30),
(2, 5, '08:00', '14:00', 30), (2, 6, '08:00', '14:00', 30), (2, 7, '08:00', '14:00', 30),
(3, 1, '09:00', '13:00', 30), (3, 2, '09:00', '13:00', 30), (3, 3, '09:00', '13:00', 30), (3, 4, '09:00', '13:00', 30),
(3, 6, '09:00', '13:00', 30), (3, 7, '09:00', '13:00', 30),
(4, 1, '08:00', '12:00', 30), (4, 2, '08:00', '12:00', 30), (4, 3, '08:00', '12:00', 30), (4, 4, '08:00', '12:00', 30),
(4, 6, '08:00', '12:00', 30), (4, 7, '08:00', '12:00', 30);

INSERT INTO `patients` (`id`, `user_id`, `gender`, `date_of_birth`, `blood_group`, `address`, `emergency_contact`) VALUES
(1, 6,  'female', '1995-04-12', 'O+', 'Hodan District, Mogadishu', '0611111106'),
(2, 7,  'male',   '1988-09-30', 'A+', 'Waberi District, Mogadishu', '0611111107'),
(3, 8,  'female', '2001-01-21', 'B+', 'Hamar Weyne, Mogadishu',     NULL),
(4, 9,  'male',   '2016-06-05', 'O-', 'Wadajir District, Mogadishu', '0611111109'),
(5, 10, 'female', '1992-11-17', 'AB+', 'Yaqshid District, Mogadishu', NULL);

INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `reason`, `status`, `status_note`, `slot_active`, `created_at`) VALUES
-- past
(1,  1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:00', 'Fever and headache',     'completed', NULL, 1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2,  4, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00', 'Cough for one week',     'completed', NULL, 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3,  3, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:20', 'Stomach pain',           'no_show',   NULL, 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4,  5, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:30', 'Pregnancy check-up',     'cancelled', 'I am travelling that day', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(5,  2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '11:00', 'High blood pressure follow-up', 'completed', NULL, 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
-- today
(6,  1, 1, CURDATE(), '08:00', 'Follow-up after malaria', 'approved', NULL, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7,  2, 1, CURDATE(), '08:20', 'Back pain',               'approved', NULL, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8,  3, 1, CURDATE(), '08:40', 'Skin rash',               'pending',  NULL, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(9,  4, 2, CURDATE(), '09:00', 'Vaccination',             'approved', NULL, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- future
(10, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00', 'Blood test review', 'pending',  NULL, 1, NOW()),
(11, 5, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00', 'Child check-up',    'approved', NULL, 1, NOW()),
(12, 2, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00', 'Headache',          'rejected', 'Please book with the dentist for tooth pain', NULL, NOW());

INSERT INTO `visits` (`id`, `appointment_id`, `diagnosis`, `prescription`, `notes`, `created_at`) VALUES
(1, 1, 'Malaria (uncomplicated)', 'Artemether-lumefantrine, 3 days\nParacetamol 500 mg when needed', 'Drink plenty of water. Come back if the fever continues.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 2, 'Upper respiratory infection', 'Amoxicillin syrup, 5 days', 'Child is active and eating well.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 5, 'Hypertension, controlled', 'Continue amlodipine 5 mg daily', 'Blood pressure 130/85. Reduce salt.', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO `lab_results` (`visit_id`, `test_name`, `status`, `result`, `created_at`, `result_at`) VALUES
(1, 'Malaria RDT',             'completed', 'Positive (P. falciparum)', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 'Complete Blood Count',    'completed', 'Haemoglobin 11.2 g/dL, other values normal', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 'Chest X-ray',             'pending',   NULL, DATE_SUB(NOW(), INTERVAL 5 DAY), NULL),
(3, 'Kidney function (creatinine)', 'pending', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);
