-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 03, 2026 at 08:39 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4
--
-- @author Ewurakua Amoah (Users status columns, Admin_History, Login_Attempts)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `msaada`
--
CREATE DATABASE IF NOT EXISTS `msaada` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `msaada`;

-- --------------------------------------------------------

--
-- Table structure for table `Applications`
--

DROP TABLE IF EXISTS `Applications`;
CREATE TABLE `Applications` (
  `application_id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `volunteer_id` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `status` enum('accepted','pending','rejected') DEFAULT NULL,
  `experience` text NOT NULL,
  `phone` varchar(15) NOT NULL,
  `availability` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `NGO_Profiles`
--

DROP TABLE IF EXISTS `NGO_Profiles`;
CREATE TABLE `NGO_Profiles` (
  `user_id` int(11) NOT NULL,
  `org_name` varchar(100) NOT NULL,
  `mission` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `focus_area` varchar(100) DEFAULT NULL,
  `company_size` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `Opportunities`
--

DROP TABLE IF EXISTS `Opportunities`;
CREATE TABLE `Opportunities` (
  `id` int(11) NOT NULL,
  `ngo_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `applicants` int(100) NOT NULL,
  `new` int(100) NOT NULL,
  `posted` date NOT NULL,
  `commitment` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `opportunities_dets`
--

DROP TABLE IF EXISTS `opportunities_dets`;
CREATE TABLE `opportunities_dets` (
  `venue` varchar(1000) NOT NULL,
  `id` int(11) NOT NULL,
  `hours` text NOT NULL,
  `needed` int(11) NOT NULL,
  `deadline` text NOT NULL,
  `overview` text NOT NULL,
  `duties` longtext NOT NULL,
  `needs` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `Opportunity_Skills`
--

DROP TABLE IF EXISTS `Opportunity_Skills`;
CREATE TABLE `Opportunity_Skills` (
  `opportunity_id` int(11) NOT NULL,
  `skill` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `Admin_History`
-- One row per admin decision (status, Verified badge).
-- The site makes this table itself if it is missing.
--

CREATE TABLE IF NOT EXISTS `Admin_History` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `change_text` varchar(255) NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `Login_Attempts`
-- One row per wrong password. Used to lock log in.
-- The site makes this table itself if it is missing.
--

CREATE TABLE IF NOT EXISTS `Login_Attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `attempt_key` char(64) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `attempt_key` (`attempt_key`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `Users`
--

DROP TABLE IF EXISTS `Users`;
CREATE TABLE `Users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` int(11) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'allowed',
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `Volunteer_Profiles`
--

DROP TABLE IF EXISTS `Volunteer_Profiles`;
CREATE TABLE `Volunteer_Profiles` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `bio` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `email` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `Volunteer_Skills`
--

DROP TABLE IF EXISTS `Volunteer_Skills`;
CREATE TABLE `Volunteer_Skills` (
  `user_id` int(11) NOT NULL,
  `skill` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Applications`
--
ALTER TABLE `Applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `opportunity_id` (`opportunity_id`),
  ADD KEY `volunteer_id` (`volunteer_id`);

--
-- Indexes for table `NGO_Profiles`
--
ALTER TABLE `NGO_Profiles`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `Opportunities`
--
ALTER TABLE `Opportunities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ngo_id` (`ngo_id`);

--
-- Indexes for table `opportunities_dets`
--
ALTER TABLE `opportunities_dets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `Opportunity_Skills`
--
ALTER TABLE `Opportunity_Skills`
  ADD PRIMARY KEY (`opportunity_id`,`skill`);

--
-- Indexes for table `Users`
--
ALTER TABLE `Users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `Volunteer_Profiles`
--
ALTER TABLE `Volunteer_Profiles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `Volunteer_Skills`
--
ALTER TABLE `Volunteer_Skills`
  ADD PRIMARY KEY (`user_id`,`skill`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Applications`
--
ALTER TABLE `Applications`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Opportunities`
--
ALTER TABLE `Opportunities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Users`
--
ALTER TABLE `Users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Applications`
--
ALTER TABLE `Applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`opportunity_id`) REFERENCES `Opportunities` (`id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`volunteer_id`) REFERENCES `Volunteer_Profiles` (`id`);

--
-- Constraints for table `NGO_Profiles`
--
ALTER TABLE `NGO_Profiles`
  ADD CONSTRAINT `ngo_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`user_id`);

--
-- Constraints for table `Opportunities`
--
ALTER TABLE `Opportunities`
  ADD CONSTRAINT `opportunities_ibfk_1` FOREIGN KEY (`ngo_id`) REFERENCES `NGO_Profiles` (`user_id`);

--
-- Constraints for table `opportunities_dets`
--
ALTER TABLE `opportunities_dets`
  ADD CONSTRAINT `opportunities_dets_ibfk_1` FOREIGN KEY (`id`) REFERENCES `Opportunities` (`id`);

--
-- Constraints for table `Opportunity_Skills`
--
ALTER TABLE `Opportunity_Skills`
  ADD CONSTRAINT `opportunity_skills_ibfk_1` FOREIGN KEY (`opportunity_id`) REFERENCES `Opportunities` (`id`);

--
-- Constraints for table `Volunteer_Profiles`
--
ALTER TABLE `Volunteer_Profiles`
  ADD CONSTRAINT `volunteer_profiles_ibfk_1` FOREIGN KEY (`id`) REFERENCES `Users` (`user_id`);

--
-- Constraints for table `Volunteer_Skills`
--
ALTER TABLE `Volunteer_Skills`
  ADD CONSTRAINT `volunteer_skills_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Volunteer_Profiles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
