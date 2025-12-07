-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 07, 2025 at 06:26 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `carepoint`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

CREATE TABLE `appointment` (
  `id` int NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `patient_id` int NOT NULL,
  `time_slot_id` int NOT NULL,
  `service_id` int NOT NULL,
  `doctor_id` int NOT NULL,
  `cancellation_reason` longtext COLLATE utf8mb4_unicode_ci,
  `delay_minutes` int DEFAULT NULL,
  `delay_reason` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointment`
--

INSERT INTO `appointment` (`id`, `status`, `patient_id`, `time_slot_id`, `service_id`, `doctor_id`, `cancellation_reason`, `delay_minutes`, `delay_reason`) VALUES
(2, 'cancelled', 1, 3, 1, 1, 'Cancelled by patient', 60, 'Emergency - I have an emergency surgery ');

-- --------------------------------------------------------

--
-- Table structure for table `availability`
--

CREATE TABLE `availability` (
  `id` int NOT NULL,
  `day_of_week` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `doctor_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `availability`
--

INSERT INTO `availability` (`id`, `day_of_week`, `start_time`, `end_time`, `doctor_id`) VALUES
(1, 'Monday', '09:00:00', '17:00:00', 1),
(2, 'Tuesday', '09:00:00', '12:00:00', 1),
(3, 'Wednesday', '09:00:00', '15:00:00', 1),
(4, 'Monday', '09:00:00', '16:00:00', 1),
(5, 'Tuesday', '09:00:00', '16:00:00', 1),
(6, 'Wednesday', '09:00:00', '16:00:00', 1),
(7, 'Thursday', '09:00:00', '16:00:00', 1),
(8, 'Friday', '09:00:00', '16:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `doctor`
--

CREATE TABLE `doctor` (
  `id` int NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor`
--

INSERT INTO `doctor` (`id`, `description`, `user_id`) VALUES
(1, 'aezaezaezazeeaazeezaezaaezeaz', 1);

-- --------------------------------------------------------

--
-- Table structure for table `doctrine_migration_versions`
--

CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `doctrine_migration_versions`
--

INSERT INTO `doctrine_migration_versions` (`version`, `executed_at`, `execution_time`) VALUES
('DoctrineMigrations\\Version20251120204042', '2025-12-07 14:09:58', 962),
('DoctrineMigrations\\Version20251207144659', '2025-12-07 14:47:03', 29),
('DoctrineMigrations\\Version20251207151000AddSubSpecialties', '2025-12-07 17:43:13', 9),
('DoctrineMigrations\\Version20251207AddMedicalSpecialties', '2025-12-07 14:09:59', 123);

-- --------------------------------------------------------

--
-- Table structure for table `messenger_messages`
--

CREATE TABLE `messenger_messages` (
  `id` bigint NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `headers` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `available_at` datetime NOT NULL,
  `delivered_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

CREATE TABLE `patient` (
  `id` int NOT NULL,
  `age` int NOT NULL,
  `gender` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patient`
--

INSERT INTO `patient` (`id`, `age`, `gender`, `user_id`) VALUES
(1, 22, 'male', 2);

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `id` int NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` double NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`id`, `name`, `price`, `description`) VALUES
(1, 'General Consultation', 50, 'Standard consultation with doctor'),
(2, 'Follow-up Consultation', 35, 'Follow-up visit for ongoing treatment'),
(3, 'Diagnostic Test', 75, 'Medical diagnostic tests and evaluation'),
(4, 'Treatment Session', 100, 'Medical treatment and therapy session'),
(5, 'Emergency Visit', 150, 'Emergency medical consultation and treatment'),
(6, 'Health Screening', 80, 'Comprehensive health screening and checkup'),
(7, 'Medication Review', 45, 'Medication consultation and review'),
(8, 'Lab Work', 60, 'Laboratory tests and analysis');

-- --------------------------------------------------------

--
-- Table structure for table `speciality`
--

CREATE TABLE `speciality` (
  `id` int NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `speciality`
--

INSERT INTO `speciality` (`id`, `name`, `description`) VALUES
(1, 'Cardiology', NULL),
(2, 'Dermatology', NULL),
(3, 'Orthopedics', NULL),
(4, 'Neurology', NULL),
(5, 'Psychiatry', NULL),
(6, 'Oncology', NULL),
(7, 'Urology', NULL),
(8, 'Gynecology', NULL),
(9, 'Pediatrics', NULL),
(10, 'Gastroenterology', NULL),
(11, 'Pulmonology', NULL),
(12, 'Nephrology', NULL),
(13, 'Rheumatology', NULL),
(14, 'Endocrinology', NULL),
(15, 'Ophthalmology', NULL),
(16, 'Otolaryngology', NULL),
(17, 'Dentistry', NULL),
(18, 'Anesthesiology', NULL),
(19, 'Radiology', NULL),
(20, 'Pathology', NULL),
(21, 'Immunology', NULL),
(22, 'Infectiology', NULL),
(23, 'Hematology', NULL),
(24, 'General Surgery', NULL),
(25, 'Thoracic Surgery', NULL),
(26, 'Vascular Surgery', NULL),
(27, 'Neurosurgery', NULL),
(28, 'Cardiac Surgery', NULL),
(29, 'Plastic Surgery', NULL),
(30, 'Orthopedic Surgery', NULL),
(31, 'Trauma Surgery', NULL),
(32, 'Pediatric Surgery', NULL),
(33, 'Urology Surgery', NULL),
(34, 'Gynecological Surgery', NULL),
(35, 'Internal Medicine', NULL),
(36, 'Family Medicine', NULL),
(37, 'Emergency Medicine', NULL),
(38, 'Physical Medicine and Rehabilitation', NULL),
(39, 'Sports Medicine', NULL),
(40, 'Occupational Medicine', NULL),
(41, 'Nuclear Medicine', NULL),
(42, 'Psychiatry and Mental Health', NULL),
(43, 'Addiction Medicine', NULL),
(44, 'Palliative Care', NULL),
(45, 'Geriatrics', NULL),
(46, 'Neonatology', NULL),
(47, 'Pediatric Cardiology', NULL),
(48, 'Pediatric Neurology', NULL),
(49, 'Pediatric Oncology', NULL),
(50, 'Pediatric Gastroenterology', NULL),
(51, 'Pediatric Orthopedics', NULL),
(52, 'Interventional Cardiology', NULL),
(53, 'Cardiac Electrophysiology', NULL),
(54, 'Heart Failure and Transplant', NULL),
(55, 'Vascular Neurology (Stroke)', NULL),
(56, 'Movement Disorders Neurology', NULL),
(57, 'Epilepsy and Seizure Disorders', NULL),
(58, 'Neurocritical Care', NULL),
(59, 'Sleep Medicine', NULL),
(60, 'Pain Medicine', NULL),
(61, 'Pediatric Endocrinology', NULL),
(62, 'Pediatric Nephrology', NULL),
(63, 'Pediatric Pulmonology', NULL),
(64, 'Maternal-Fetal Medicine', NULL),
(65, 'Reproductive Endocrinology and Infertility', NULL),
(66, 'Hepatology', NULL),
(67, 'Infectious Disease', NULL),
(68, 'Critical Care Medicine', NULL),
(69, 'Hospital Medicine', NULL),
(70, 'Geriatric Psychiatry', NULL),
(71, 'Child and Adolescent Psychiatry', NULL),
(72, 'Hand Surgery', NULL),
(73, 'Spine Surgery', NULL),
(74, 'Foot and Ankle Surgery', NULL),
(75, 'Bariatric Surgery', NULL),
(76, 'Interventional Radiology', NULL),
(77, 'Dermatologic Surgery (Mohs)', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `speciality_doctor`
--

CREATE TABLE `speciality_doctor` (
  `speciality_id` int NOT NULL,
  `doctor_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `speciality_doctor`
--

INSERT INTO `speciality_doctor` (`speciality_id`, `doctor_id`) VALUES
(1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `time_slot`
--

CREATE TABLE `time_slot` (
  `id` int NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `is_booked` tinyint(1) NOT NULL,
  `availability_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `time_slot`
--

INSERT INTO `time_slot` (`id`, `start_time`, `end_time`, `is_booked`, `availability_id`) VALUES
(1, '2025-12-08 09:00:00', '2025-12-08 09:30:00', 0, 1),
(2, '2025-12-08 09:30:00', '2025-12-08 10:00:00', 0, 1),
(3, '2025-12-08 10:00:00', '2025-12-08 10:30:00', 0, 1),
(4, '2025-12-08 10:30:00', '2025-12-08 11:00:00', 0, 1),
(5, '2025-12-08 11:00:00', '2025-12-08 11:30:00', 0, 1),
(6, '2025-12-08 11:30:00', '2025-12-08 12:00:00', 0, 1),
(7, '2025-12-08 12:00:00', '2025-12-08 12:30:00', 0, 1),
(8, '2025-12-08 12:30:00', '2025-12-08 13:00:00', 0, 1),
(9, '2025-12-08 13:00:00', '2025-12-08 13:30:00', 0, 1),
(10, '2025-12-08 13:30:00', '2025-12-08 14:00:00', 0, 1),
(11, '2025-12-08 14:00:00', '2025-12-08 14:30:00', 0, 1),
(12, '2025-12-08 14:30:00', '2025-12-08 15:00:00', 0, 1),
(13, '2025-12-08 15:00:00', '2025-12-08 15:30:00', 0, 1),
(14, '2025-12-08 15:30:00', '2025-12-08 16:00:00', 0, 1),
(15, '2025-12-08 16:00:00', '2025-12-08 16:30:00', 0, 1),
(16, '2025-12-08 16:30:00', '2025-12-08 17:00:00', 0, 1),
(17, '2025-12-15 09:00:00', '2025-12-15 09:30:00', 0, 1),
(18, '2025-12-15 09:30:00', '2025-12-15 10:00:00', 0, 1),
(20, '2025-12-15 10:30:00', '2025-12-15 11:00:00', 0, 1),
(21, '2025-12-15 11:00:00', '2025-12-15 11:30:00', 0, 1),
(22, '2025-12-15 11:30:00', '2025-12-15 12:00:00', 0, 1),
(23, '2025-12-15 12:00:00', '2025-12-15 12:30:00', 0, 1),
(24, '2025-12-15 12:30:00', '2025-12-15 13:00:00', 0, 1),
(25, '2025-12-15 13:00:00', '2025-12-15 13:30:00', 0, 1),
(26, '2025-12-15 13:30:00', '2025-12-15 14:00:00', 0, 1),
(27, '2025-12-15 14:00:00', '2025-12-15 14:30:00', 0, 1),
(28, '2025-12-15 14:30:00', '2025-12-15 15:00:00', 0, 1),
(29, '2025-12-15 15:00:00', '2025-12-15 15:30:00', 0, 1),
(30, '2025-12-15 15:30:00', '2025-12-15 16:00:00', 0, 1),
(31, '2025-12-15 16:00:00', '2025-12-15 16:30:00', 0, 1),
(32, '2025-12-15 16:30:00', '2025-12-15 17:00:00', 0, 1),
(33, '2025-12-22 09:00:00', '2025-12-22 09:30:00', 0, 1),
(34, '2025-12-22 09:30:00', '2025-12-22 10:00:00', 0, 1),
(35, '2025-12-22 10:00:00', '2025-12-22 10:30:00', 0, 1),
(36, '2025-12-22 10:30:00', '2025-12-22 11:00:00', 0, 1),
(37, '2025-12-22 11:00:00', '2025-12-22 11:30:00', 0, 1),
(38, '2025-12-22 11:30:00', '2025-12-22 12:00:00', 0, 1),
(39, '2025-12-22 12:00:00', '2025-12-22 12:30:00', 0, 1),
(40, '2025-12-22 12:30:00', '2025-12-22 13:00:00', 0, 1),
(41, '2025-12-22 13:00:00', '2025-12-22 13:30:00', 0, 1),
(42, '2025-12-22 13:30:00', '2025-12-22 14:00:00', 0, 1),
(43, '2025-12-22 14:00:00', '2025-12-22 14:30:00', 0, 1),
(44, '2025-12-22 14:30:00', '2025-12-22 15:00:00', 0, 1),
(45, '2025-12-22 15:00:00', '2025-12-22 15:30:00', 0, 1),
(46, '2025-12-22 15:30:00', '2025-12-22 16:00:00', 0, 1),
(47, '2025-12-22 16:00:00', '2025-12-22 16:30:00', 0, 1),
(48, '2025-12-22 16:30:00', '2025-12-22 17:00:00', 0, 1),
(49, '2025-12-29 09:00:00', '2025-12-29 09:30:00', 0, 1),
(50, '2025-12-29 09:30:00', '2025-12-29 10:00:00', 0, 1),
(51, '2025-12-29 10:00:00', '2025-12-29 10:30:00', 0, 1),
(52, '2025-12-29 10:30:00', '2025-12-29 11:00:00', 0, 1),
(53, '2025-12-29 11:00:00', '2025-12-29 11:30:00', 0, 1),
(54, '2025-12-29 11:30:00', '2025-12-29 12:00:00', 0, 1),
(55, '2025-12-29 12:00:00', '2025-12-29 12:30:00', 0, 1),
(56, '2025-12-29 12:30:00', '2025-12-29 13:00:00', 0, 1),
(57, '2025-12-29 13:00:00', '2025-12-29 13:30:00', 0, 1),
(58, '2025-12-29 13:30:00', '2025-12-29 14:00:00', 0, 1),
(59, '2025-12-29 14:00:00', '2025-12-29 14:30:00', 0, 1),
(60, '2025-12-29 14:30:00', '2025-12-29 15:00:00', 0, 1),
(61, '2025-12-29 15:00:00', '2025-12-29 15:30:00', 0, 1),
(62, '2025-12-29 15:30:00', '2025-12-29 16:00:00', 0, 1),
(63, '2025-12-29 16:00:00', '2025-12-29 16:30:00', 0, 1),
(64, '2025-12-29 16:30:00', '2025-12-29 17:00:00', 0, 1),
(65, '2026-01-05 09:00:00', '2026-01-05 09:30:00', 0, 1),
(66, '2026-01-05 09:30:00', '2026-01-05 10:00:00', 0, 1),
(67, '2026-01-05 10:00:00', '2026-01-05 10:30:00', 0, 1),
(68, '2026-01-05 10:30:00', '2026-01-05 11:00:00', 0, 1),
(69, '2026-01-05 11:00:00', '2026-01-05 11:30:00', 0, 1),
(70, '2026-01-05 11:30:00', '2026-01-05 12:00:00', 0, 1),
(71, '2026-01-05 12:00:00', '2026-01-05 12:30:00', 0, 1),
(72, '2026-01-05 12:30:00', '2026-01-05 13:00:00', 0, 1),
(73, '2026-01-05 13:00:00', '2026-01-05 13:30:00', 0, 1),
(74, '2026-01-05 13:30:00', '2026-01-05 14:00:00', 0, 1),
(75, '2026-01-05 14:00:00', '2026-01-05 14:30:00', 0, 1),
(76, '2026-01-05 14:30:00', '2026-01-05 15:00:00', 0, 1),
(77, '2026-01-05 15:00:00', '2026-01-05 15:30:00', 0, 1),
(78, '2026-01-05 15:30:00', '2026-01-05 16:00:00', 0, 1),
(79, '2026-01-05 16:00:00', '2026-01-05 16:30:00', 0, 1),
(80, '2026-01-05 16:30:00', '2026-01-05 17:00:00', 0, 1),
(81, '2025-12-09 09:00:00', '2025-12-09 09:30:00', 0, 2),
(82, '2025-12-09 09:30:00', '2025-12-09 10:00:00', 0, 2),
(83, '2025-12-09 10:00:00', '2025-12-09 10:30:00', 0, 2),
(84, '2025-12-09 10:30:00', '2025-12-09 11:00:00', 0, 2),
(85, '2025-12-09 11:00:00', '2025-12-09 11:30:00', 0, 2),
(86, '2025-12-09 11:30:00', '2025-12-09 12:00:00', 0, 2),
(87, '2025-12-16 09:00:00', '2025-12-16 09:30:00', 0, 2),
(88, '2025-12-16 09:30:00', '2025-12-16 10:00:00', 0, 2),
(89, '2025-12-16 10:00:00', '2025-12-16 10:30:00', 0, 2),
(90, '2025-12-16 10:30:00', '2025-12-16 11:00:00', 0, 2),
(91, '2025-12-16 11:00:00', '2025-12-16 11:30:00', 0, 2),
(92, '2025-12-16 11:30:00', '2025-12-16 12:00:00', 0, 2),
(93, '2025-12-23 09:00:00', '2025-12-23 09:30:00', 0, 2),
(94, '2025-12-23 09:30:00', '2025-12-23 10:00:00', 0, 2),
(95, '2025-12-23 10:00:00', '2025-12-23 10:30:00', 0, 2),
(96, '2025-12-23 10:30:00', '2025-12-23 11:00:00', 0, 2),
(97, '2025-12-23 11:00:00', '2025-12-23 11:30:00', 0, 2),
(98, '2025-12-23 11:30:00', '2025-12-23 12:00:00', 0, 2),
(99, '2025-12-30 09:00:00', '2025-12-30 09:30:00', 0, 2),
(100, '2025-12-30 09:30:00', '2025-12-30 10:00:00', 0, 2),
(101, '2025-12-30 10:00:00', '2025-12-30 10:30:00', 0, 2),
(102, '2025-12-30 10:30:00', '2025-12-30 11:00:00', 0, 2),
(103, '2025-12-30 11:00:00', '2025-12-30 11:30:00', 0, 2),
(104, '2025-12-30 11:30:00', '2025-12-30 12:00:00', 0, 2),
(105, '2025-12-10 09:00:00', '2025-12-10 09:30:00', 0, 3),
(106, '2025-12-10 09:30:00', '2025-12-10 10:00:00', 0, 3),
(107, '2025-12-10 10:00:00', '2025-12-10 10:30:00', 0, 3),
(108, '2025-12-10 10:30:00', '2025-12-10 11:00:00', 0, 3),
(109, '2025-12-10 11:00:00', '2025-12-10 11:30:00', 0, 3),
(110, '2025-12-10 11:30:00', '2025-12-10 12:00:00', 0, 3),
(111, '2025-12-10 12:00:00', '2025-12-10 12:30:00', 0, 3),
(112, '2025-12-10 12:30:00', '2025-12-10 13:00:00', 0, 3),
(113, '2025-12-10 13:00:00', '2025-12-10 13:30:00', 0, 3),
(114, '2025-12-10 13:30:00', '2025-12-10 14:00:00', 0, 3),
(115, '2025-12-10 14:00:00', '2025-12-10 14:30:00', 0, 3),
(116, '2025-12-10 14:30:00', '2025-12-10 15:00:00', 0, 3),
(117, '2025-12-17 09:00:00', '2025-12-17 09:30:00', 0, 3),
(118, '2025-12-17 09:30:00', '2025-12-17 10:00:00', 0, 3),
(119, '2025-12-17 10:00:00', '2025-12-17 10:30:00', 0, 3),
(120, '2025-12-17 10:30:00', '2025-12-17 11:00:00', 0, 3),
(121, '2025-12-17 11:00:00', '2025-12-17 11:30:00', 0, 3),
(122, '2025-12-17 11:30:00', '2025-12-17 12:00:00', 0, 3),
(123, '2025-12-17 12:00:00', '2025-12-17 12:30:00', 0, 3),
(124, '2025-12-17 12:30:00', '2025-12-17 13:00:00', 0, 3),
(125, '2025-12-17 13:00:00', '2025-12-17 13:30:00', 0, 3),
(126, '2025-12-17 13:30:00', '2025-12-17 14:00:00', 0, 3),
(127, '2025-12-17 14:00:00', '2025-12-17 14:30:00', 0, 3),
(128, '2025-12-17 14:30:00', '2025-12-17 15:00:00', 0, 3),
(129, '2025-12-24 09:00:00', '2025-12-24 09:30:00', 0, 3),
(130, '2025-12-24 09:30:00', '2025-12-24 10:00:00', 0, 3),
(131, '2025-12-24 10:00:00', '2025-12-24 10:30:00', 0, 3),
(132, '2025-12-24 10:30:00', '2025-12-24 11:00:00', 0, 3),
(133, '2025-12-24 11:00:00', '2025-12-24 11:30:00', 0, 3),
(134, '2025-12-24 11:30:00', '2025-12-24 12:00:00', 0, 3),
(135, '2025-12-24 12:00:00', '2025-12-24 12:30:00', 0, 3),
(136, '2025-12-24 12:30:00', '2025-12-24 13:00:00', 0, 3),
(137, '2025-12-24 13:00:00', '2025-12-24 13:30:00', 0, 3),
(138, '2025-12-24 13:30:00', '2025-12-24 14:00:00', 0, 3),
(139, '2025-12-24 14:00:00', '2025-12-24 14:30:00', 0, 3),
(140, '2025-12-24 14:30:00', '2025-12-24 15:00:00', 0, 3),
(141, '2025-12-31 09:00:00', '2025-12-31 09:30:00', 0, 3),
(142, '2025-12-31 09:30:00', '2025-12-31 10:00:00', 0, 3),
(143, '2025-12-31 10:00:00', '2025-12-31 10:30:00', 0, 3),
(144, '2025-12-31 10:30:00', '2025-12-31 11:00:00', 0, 3),
(145, '2025-12-31 11:00:00', '2025-12-31 11:30:00', 0, 3),
(146, '2025-12-31 11:30:00', '2025-12-31 12:00:00', 0, 3),
(147, '2025-12-31 12:00:00', '2025-12-31 12:30:00', 0, 3),
(148, '2025-12-31 12:30:00', '2025-12-31 13:00:00', 0, 3),
(149, '2025-12-31 13:00:00', '2025-12-31 13:30:00', 0, 3),
(150, '2025-12-31 13:30:00', '2025-12-31 14:00:00', 0, 3),
(151, '2025-12-31 14:00:00', '2025-12-31 14:30:00', 0, 3),
(152, '2025-12-31 14:30:00', '2025-12-31 15:00:00', 0, 3),
(153, '2025-12-12 09:00:00', '2025-12-12 09:30:00', 0, 8),
(154, '2025-12-12 09:30:00', '2025-12-12 10:00:00', 0, 8),
(155, '2025-12-12 10:00:00', '2025-12-12 10:30:00', 0, 8),
(156, '2025-12-12 10:30:00', '2025-12-12 11:00:00', 0, 8),
(157, '2025-12-12 11:00:00', '2025-12-12 11:30:00', 0, 8),
(158, '2025-12-12 11:30:00', '2025-12-12 12:00:00', 0, 8),
(159, '2025-12-12 12:00:00', '2025-12-12 12:30:00', 0, 8),
(160, '2025-12-12 12:30:00', '2025-12-12 13:00:00', 0, 8),
(161, '2025-12-12 13:00:00', '2025-12-12 13:30:00', 0, 8),
(162, '2025-12-12 13:30:00', '2025-12-12 14:00:00', 0, 8),
(163, '2025-12-12 14:00:00', '2025-12-12 14:30:00', 0, 8),
(164, '2025-12-12 14:30:00', '2025-12-12 15:00:00', 0, 8),
(165, '2025-12-12 15:00:00', '2025-12-12 15:30:00', 0, 8),
(166, '2025-12-12 15:30:00', '2025-12-12 16:00:00', 0, 8),
(167, '2025-12-19 09:00:00', '2025-12-19 09:30:00', 0, 8),
(168, '2025-12-19 09:30:00', '2025-12-19 10:00:00', 0, 8),
(169, '2025-12-19 10:00:00', '2025-12-19 10:30:00', 0, 8),
(170, '2025-12-19 10:30:00', '2025-12-19 11:00:00', 0, 8),
(171, '2025-12-19 11:00:00', '2025-12-19 11:30:00', 0, 8),
(172, '2025-12-19 11:30:00', '2025-12-19 12:00:00', 0, 8),
(173, '2025-12-19 12:00:00', '2025-12-19 12:30:00', 0, 8),
(174, '2025-12-19 12:30:00', '2025-12-19 13:00:00', 0, 8),
(175, '2025-12-19 13:00:00', '2025-12-19 13:30:00', 0, 8),
(176, '2025-12-19 13:30:00', '2025-12-19 14:00:00', 0, 8),
(177, '2025-12-19 14:00:00', '2025-12-19 14:30:00', 0, 8),
(178, '2025-12-19 14:30:00', '2025-12-19 15:00:00', 0, 8),
(179, '2025-12-19 15:00:00', '2025-12-19 15:30:00', 0, 8),
(180, '2025-12-19 15:30:00', '2025-12-19 16:00:00', 0, 8),
(181, '2025-12-26 09:00:00', '2025-12-26 09:30:00', 0, 8),
(182, '2025-12-26 09:30:00', '2025-12-26 10:00:00', 0, 8),
(183, '2025-12-26 10:00:00', '2025-12-26 10:30:00', 0, 8),
(184, '2025-12-26 10:30:00', '2025-12-26 11:00:00', 0, 8),
(185, '2025-12-26 11:00:00', '2025-12-26 11:30:00', 0, 8),
(186, '2025-12-26 11:30:00', '2025-12-26 12:00:00', 0, 8),
(187, '2025-12-26 12:00:00', '2025-12-26 12:30:00', 0, 8),
(188, '2025-12-26 12:30:00', '2025-12-26 13:00:00', 0, 8),
(189, '2025-12-26 13:00:00', '2025-12-26 13:30:00', 0, 8),
(190, '2025-12-26 13:30:00', '2025-12-26 14:00:00', 0, 8),
(191, '2025-12-26 14:00:00', '2025-12-26 14:30:00', 0, 8),
(192, '2025-12-26 14:30:00', '2025-12-26 15:00:00', 0, 8),
(193, '2025-12-26 15:00:00', '2025-12-26 15:30:00', 0, 8),
(194, '2025-12-26 15:30:00', '2025-12-26 16:00:00', 0, 8),
(195, '2026-01-02 09:00:00', '2026-01-02 09:30:00', 0, 8),
(196, '2026-01-02 09:30:00', '2026-01-02 10:00:00', 0, 8),
(197, '2026-01-02 10:00:00', '2026-01-02 10:30:00', 0, 8),
(198, '2026-01-02 10:30:00', '2026-01-02 11:00:00', 0, 8),
(199, '2026-01-02 11:00:00', '2026-01-02 11:30:00', 0, 8),
(200, '2026-01-02 11:30:00', '2026-01-02 12:00:00', 0, 8),
(201, '2026-01-02 12:00:00', '2026-01-02 12:30:00', 0, 8),
(202, '2026-01-02 12:30:00', '2026-01-02 13:00:00', 0, 8),
(203, '2026-01-02 13:00:00', '2026-01-02 13:30:00', 0, 8),
(204, '2026-01-02 13:30:00', '2026-01-02 14:00:00', 0, 8),
(205, '2026-01-02 14:00:00', '2026-01-02 14:30:00', 0, 8),
(206, '2026-01-02 14:30:00', '2026-01-02 15:00:00', 0, 8),
(207, '2026-01-02 15:00:00', '2026-01-02 15:30:00', 0, 8),
(208, '2026-01-02 15:30:00', '2026-01-02 16:00:00', 0, 8);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int NOT NULL,
  `email` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `roles` json NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `email`, `roles`, `password`, `first_name`, `last_name`, `created_at`) VALUES
(1, 'firasbenhmida@gmail.com', '[\"ROLE_DOCTOR\"]', '$2y$13$pCMHwYHU4/lCSgZhEs2hDu.5o8agcfmnQtfplsZQTu7nbPZUThvta', 'firas', 'benhmida', '2025-12-07 14:16:03'),
(2, 'firasbenhmida1@gmail.com', '[\"ROLE_PATIENT\"]', '$2y$13$4pQbkpOml5jupZGyGWylkuKfeIMjQGo3X71MEcTj8jclLKuulrkp2', 'firas', 'benhmida', '2025-12-07 14:21:50');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_FE38F844D62B0FA` (`time_slot_id`),
  ADD KEY `IDX_FE38F8446B899279` (`patient_id`),
  ADD KEY `IDX_FE38F844ED5CA9E6` (`service_id`),
  ADD KEY `IDX_FE38F84487F4FB17` (`doctor_id`);

--
-- Indexes for table `availability`
--
ALTER TABLE `availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_3FB7A2BF87F4FB17` (`doctor_id`);

--
-- Indexes for table `doctor`
--
ALTER TABLE `doctor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_1FC0F36AA76ED395` (`user_id`);

--
-- Indexes for table `doctrine_migration_versions`
--
ALTER TABLE `doctrine_migration_versions`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_75EA56E0FB7336F0` (`queue_name`),
  ADD KEY `IDX_75EA56E0E3BD61CE` (`available_at`),
  ADD KEY `IDX_75EA56E016BA31DB` (`delivered_at`);

--
-- Indexes for table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_1ADAD7EBA76ED395` (`user_id`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `speciality`
--
ALTER TABLE `speciality`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `speciality_doctor`
--
ALTER TABLE `speciality_doctor`
  ADD PRIMARY KEY (`speciality_id`,`doctor_id`),
  ADD KEY `IDX_88C08EA83B5A08D7` (`speciality_id`),
  ADD KEY `IDX_88C08EA887F4FB17` (`doctor_id`);

--
-- Indexes for table `time_slot`
--
ALTER TABLE `time_slot`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_1B3294A61778466` (`availability_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointment`
--
ALTER TABLE `appointment`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `availability`
--
ALTER TABLE `availability`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `doctor`
--
ALTER TABLE `doctor`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `patient`
--
ALTER TABLE `patient`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `speciality`
--
ALTER TABLE `speciality`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `time_slot`
--
ALTER TABLE `time_slot`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=209;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointment`
--
ALTER TABLE `appointment`
  ADD CONSTRAINT `FK_FE38F8446B899279` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`id`),
  ADD CONSTRAINT `FK_FE38F84487F4FB17` FOREIGN KEY (`doctor_id`) REFERENCES `doctor` (`id`),
  ADD CONSTRAINT `FK_FE38F844D62B0FA` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slot` (`id`),
  ADD CONSTRAINT `FK_FE38F844ED5CA9E6` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`);

--
-- Constraints for table `availability`
--
ALTER TABLE `availability`
  ADD CONSTRAINT `FK_3FB7A2BF87F4FB17` FOREIGN KEY (`doctor_id`) REFERENCES `doctor` (`id`);

--
-- Constraints for table `doctor`
--
ALTER TABLE `doctor`
  ADD CONSTRAINT `FK_1FC0F36AA76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`);

--
-- Constraints for table `patient`
--
ALTER TABLE `patient`
  ADD CONSTRAINT `FK_1ADAD7EBA76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`);

--
-- Constraints for table `speciality_doctor`
--
ALTER TABLE `speciality_doctor`
  ADD CONSTRAINT `FK_88C08EA83B5A08D7` FOREIGN KEY (`speciality_id`) REFERENCES `speciality` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_88C08EA887F4FB17` FOREIGN KEY (`doctor_id`) REFERENCES `doctor` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `time_slot`
--
ALTER TABLE `time_slot`
  ADD CONSTRAINT `FK_1B3294A61778466` FOREIGN KEY (`availability_id`) REFERENCES `availability` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
