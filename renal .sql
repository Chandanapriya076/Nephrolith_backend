-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Jan 10, 2026 at 07:43 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `renal`
--

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `did` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `hospital` varchar(150) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `profileImage` longblob DEFAULT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`did`, `name`, `email`, `specialization`, `hospital`, `phone`, `profileImage`, `gender`, `password`, `created_at`, `updated_at`) VALUES
('D176769614391', 'Test', 'test@gmail.com', 'Radiology', 'SIMAST', '9865321467', NULL, 'Male', '123456', '2026-01-06 10:42:23', '2026-01-10 05:10:31');

-- --------------------------------------------------------

--
-- Table structure for table `history`
--

CREATE TABLE `history` (
  `id` int(11) NOT NULL,
  `doctor` varchar(300) DEFAULT '',
  `stone_count` varchar(11) DEFAULT '',
  `stone_sizes` varchar(300) DEFAULT '',
  `stone_locations` varchar(300) DEFAULT '',
  `image` varchar(255) DEFAULT '',
  `pid` varchar(300) NOT NULL,
  `diagnosis_notes` varchar(300) DEFAULT '',
  `diagnosis_confirmed` varchar(300) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `history`
--

INSERT INTO `history` (`id`, `doctor`, `stone_count`, `stone_sizes`, `stone_locations`, `image`, `pid`, `diagnosis_notes`, `diagnosis_confirmed`) VALUES
(24, 'Dr. Kumar', '4', '14.0mm, 8.38mm, 9.63mm, 7.81mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6960bda4f4210_profile.jpg', 'PID002', 'Done bye bye', '1'),
(25, 'Dr. Kumar', '5', '26.78mm, 43.52mm, 27.39mm, 29.88mm, 25.21mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6960c3a1353f2_profile.jpg', 'PID002', 'Done bye bye', '1'),
(26, 'Dr. Kumar', '4', '14.0mm, 8.38mm, 9.63mm, 7.81mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6960e038909e1_profile.jpg', 'PID002', 'Done bye bye', '1'),
(27, 'Dr. Kumar', '1', '20.19mm', 'Left Kidney', 'upload/profile_6961dec621c23_profile.jpg', 'PID002', 'Done bye bye', '1'),
(28, 'Dr. Kumar', '5', '14.05mm, 22.75mm, 14.25mm, 15.22mm, 12.34mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6961ef07631a7_profile.jpg', 'PID002', 'Done bye bye', '1'),
(29, 'Dr. Kumar', '1', '13.35mm', 'Right Kidney', 'upload/profile_6961ef977277b_profile.jpg', 'PID002', 'Done bye bye', '1'),
(30, 'Dr. Kumar', '5', '14.05mm, 22.75mm, 14.25mm, 15.22mm, 12.34mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6961f3074b4f0_profile.jpg', 'PID002', 'Done bye bye', '1'),
(31, 'Dr. Kumar', '5', '14.05mm, 22.75mm, 14.25mm, 15.22mm, 12.34mm', 'Right Kidney, Right Kidney, Right Kidney, Right Kidney, Right Kidney', 'upload/profile_6961f3e2d946d_profile.jpg', 'PID004', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `internal_id` int(11) NOT NULL,
  `pid` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` varchar(10) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `work` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`internal_id`, `pid`, `name`, `age`, `gender`, `phone`, `email`, `address`, `work`, `password`, `created_at`) VALUES
(5, 'PID002', 'Priya', 23, 'Female', '9063432945', 'p@gmail.com', 'SBI Colony ,1st Line', 'Student', '789456', '2025-11-27 03:58:40'),
(6, 'PID003', 'Samantha', 34, 'Female', '8787878787', 's@gmail.com', 'Fdsfkljdshfdsklfh', 'Assist', '121212', '2025-11-27 23:01:01'),
(7, 'PID004', 'Chandu', 20, 'Female', '9874561230', 'c@gmail.com', 'Edgts', 'Student', '123456', '2025-11-28 04:51:19'),
(9, 'PID006', '1', 1, 'Male', '9987712555', '1@gmail.com', '11', '111', '123456', '2025-12-04 22:44:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`did`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_phone` (`phone`);

--
-- Indexes for table `history`
--
ALTER TABLE `history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`internal_id`),
  ADD UNIQUE KEY `pid` (`pid`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `history`
--
ALTER TABLE `history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `internal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
