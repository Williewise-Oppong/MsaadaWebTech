-- setup/msaada__final_database.sql
-- The final Msaada database: all the tables and the sample data, in one file.
--
-- HOW TO USE IT
--   1. Create or pick an empty database (on the school server, use your own database).
--   2. Select it in phpMyAdmin, open the Import tab and choose this file.
--      (Or, in a terminal:  mysql -u root msaada < setup/msaada__final_database.sql)
--   It has no CREATE DATABASE or USE line, so it goes into whichever database you picked.
--
-- WARNING: importing it again deletes the Msaada tables and starts them fresh.
--
-- For the demo accounts, import setup/demo_accounts.sql afterwards.
--
-- @author Ewurakua Amoah
--
-- Rows per table:
--   Users 21 (ids 1-10 are NGOs, ids 11-20 are volunteers, id 21 is the admin)
--   NGO_Profiles 10, Volunteer_Profiles 10 (one per user of that role)
--   Volunteer_Skills 20, Opportunities 20, opportunities_dets 20,
--   Opportunity_Skills 20, Applications 20
--
-- Rules the data follows, so it stays consistent:
--   * Each NGO posts 2 opportunities (NGO 1 owns opportunities 1 and 2, NGO 2 owns 3 and 4, ...).
--   * Opportunities.applicants = number of rows in Applications for that opportunity.
--   * Opportunities.new        = number of those applications still 'pending'.
--   * Draft, paused and closed opportunities have no applications.
--   * An application's phone number is the volunteer's phone number.
--
-- Login details (passwords are stored as bcrypt hashes, so password_verify() works):
--   id  email                            password
--    1  readwithus@littlereaders.org.gh     littlereaders123
--    2  digdeep@wellsofhope.org.gh          wellsofhope123
--    3  savethelagoon@mangroveguardians.org mangroveguardians123
--    4  hotmeals@chopbarofkindness.org      chopbar123
--    5  onceuponatime@osustoryhouse.org     osustoryhouse123
--    6  checkups@healthonwheels.org.gh      healthonwheels123
--    7  plantatree@sunyaniseedlings.org     sunyaniseedlings123
--    8  kickoff@harbourcityyouth.org        harbourcity123
--    9  hello.world@codequeens.org.gh       codequeens123
--   10  newborns@mamapikin.org.gh           mamapikin123
--   11  adwoa.reads@gmail.com               adwoa123
--   12  kwabena.teaches@yahoo.com           kwabena123
--   13  auntie.araba@gmail.com              araba123
--   14  fiifi.storytime@gmail.com           fiifi123
--   15  akua.firstaid@outlook.com           akua123
--   16  coach.nii.tema@gmail.com            nii123
--   17  esinam.snaps@gmail.com              esinam123
--   18  mahama.fixespipes@gmail.com         mahama123
--   19  ekua.cooks@yahoo.com                ekua123
--   20  nurse.dzifa@outlook.com             dzifa123
--   21  admin@msaada.org.gh                 msaadaadmin123   (admin)

-- Turn off foreign key checks while the tables are dropped and filled
SET FOREIGN_KEY_CHECKS = 0;

-- Drop every Msaada table first, so an import over an old copy starts fresh.
-- (Dropping them one by one further down fails: the old tables still point at each other.)
DROP TABLE IF EXISTS `Applications`, `Opportunity_Skills`, `opportunities_dets`, `Opportunities`,
                     `Volunteer_Skills`, `Volunteer_Profiles`, `NGO_Profiles`, `Users`,
                     `Admin_History`, `Login_Attempts`;

-- ==================================== TABLES ====================================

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
-- An older database gets this table from setup/changes.sql.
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
-- An older database gets this table from setup/changes.sql.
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

ALTER TABLE `Admin_History`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `Users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ================================= SAMPLE DATA ==============================

-- ---------- Users ----------
-- role: 1 = NGO, 0 = volunteer, 2 = admin
INSERT INTO `Users` (`email`, `password`, `role`) VALUES
('readwithus@littlereaders.org.gh',     '$2y$10$ZI7TYcF13VHbM71Bc9FzduWxTN8f29pCuXUQq5.ClqqoKJPwKo2ay',     1), -- id 1
('digdeep@wellsofhope.org.gh',          '$2y$10$Ul1R1b0VEN6PD.8XQZJeIuSbp6A8izTdi9QodvlyNh4SbkYXkpj0W',       1), -- id 2
('savethelagoon@mangroveguardians.org', '$2y$10$fUBjHruy0LnKC7rxF2aoMuwAnjzTcBRvLpg63y/LNfCPN/TI.eYHa', 1), -- id 3
('hotmeals@chopbarofkindness.org',      '$2y$10$zt4rj.LePPHKmJZhwIlZ/uT8rNUr2scnz9BZHD8WhYxfEZJGDOrOi',           1), -- id 4
('onceuponatime@osustoryhouse.org',     '$2y$10$zs/0LnvLFF0lr0uT.i000uBtY5ce2t9Dn7NHRthaFGaJiQnk4In3S',     1), -- id 5
('checkups@healthonwheels.org.gh',      '$2y$10$aCEqZdE3fkQG7H3KAMlgPeDDg1fxsAQX9xRXngRALdhevBAtc1QSa',    1), -- id 6
('plantatree@sunyaniseedlings.org',     '$2y$10$zsN0C5t0r.KSqmnSCJgBy.dWR6OturzfTZM3X7TSXM/8eKWEPZsyS',  1), -- id 7
('kickoff@harbourcityyouth.org',        '$2y$10$WDCJIq7Cn0fajicZS6XARu6MATzg0v.tVkDO.EjUboNoC2m0YrNsy',       1), -- id 8
('hello.world@codequeens.org.gh',       '$2y$10$v7F6NahW/zapj41w70kGIuGFb/dNztTNAvwKIHtrGDVANz5GIGAgm',        1), -- id 9
('newborns@mamapikin.org.gh',           '$2y$10$5TWRH/jlZAmHFeiMD5RhuehxWrx.KtlKFnl4W.yDDHoK7rUga8.G2',         1), -- id 10
('adwoa.reads@gmail.com',               '$2y$10$JQyKZl81WMzyX0AZR39w7.t1y.EERY9pl68VqVnbn8RjpLQ4022ni',   0), -- id 11
('kwabena.teaches@yahoo.com',           '$2y$10$4g6gUcoT6sy8Ceu64AJblu9sU/65EBg/it2aS52lxU4WAlU.yOiLu', 0), -- id 12
('auntie.araba@gmail.com',              '$2y$10$A7mOcA2KcklvnmY5cm21V.XttfJJ1mJ33dQQ8GioXUNLplfvjFqni',   0), -- id 13
('fiifi.storytime@gmail.com',           '$2y$10$uunq7mGf.uwd.ESDl798Q..h9loaMiyKmmQNKdESZIkQNdO77JhnC',   0), -- id 14
('akua.firstaid@outlook.com',           '$2y$10$pK/he6mxlhHywm7gwCxCfOMT/G5XldJ1BTJu3ypmeTR2uZw0.ptK6',    0), -- id 15
('coach.nii.tema@gmail.com',            '$2y$10$/6w2Bh23Hp79YMO3tz7lC.IvgwQIi4S/4QZIq23r5Hk.FYt/Nr/Ki',     0), -- id 16
('esinam.snaps@gmail.com',              '$2y$10$EKGObiVTMSax2CdRJxke7.LkBuBmY4efU0dceEQTRXifMSr22enJK',  0), -- id 17
('mahama.fixespipes@gmail.com',         '$2y$10$9U1qBuAZ2ecyad6eShCYAuf.Wfl5ocYbI43fC8geIq9Jmhj5dsWgO',  0), -- id 18
('ekua.cooks@yahoo.com',                '$2y$10$DMmP4YK7LXTI1TSRJ9Eq1u5xKZwdJ5ZVE5uSOdsUtwh6UBSLXDeBu',    0), -- id 19
('nurse.dzifa@outlook.com',             '$2y$10$eWfKWzhT7Xd6NruKX.hAB.tdRwfukkRBOdiZmj3OD6T/2v5cpftdO',   0), -- id 20
('admin@msaada.org.gh',                 '$2y$10$7R9LnG/8eTVLIr3saeHOrOHsz5WGP72D/nmhiRnnkt9tpYcPzU9oq',   2); -- id 21

-- The first NGOs start verified (all users start allowed)
UPDATE `Users` SET `verified` = 1 WHERE `role` = 1;

-- ---------- NGO_Profiles (users 1-10) ----------
-- focus_area uses the same causes as the post form: Education, Health, Environment, Community
INSERT INTO `NGO_Profiles` (`user_id`, `org_name`, `mission`, `location`, `focus_area`, `company_size`) VALUES
(1,  'Little Readers Kumasi',         'Helping children in Kumasi learn to read and love school.',          'Kumasi',     'Education',   '11-50'),
(2,  'Wells of Hope',                 'Bringing safe drinking water to villages in the Northern Region.',   'Tamale',     'Health',      '11-50'),
(3,  'Mangrove Guardians',            'Protecting beaches and mangroves along the Central Region coast.',   'Cape Coast', 'Environment', '1-10'),
(4,  'Chop Bar of Kindness',          'Serving hot meals to families in need across Accra.',                'Accra',      'Community',   '11-50'),
(5,  'Osu Story House',               'Running free community libraries for children and adults.',          'Accra',      'Education',   '1-10'),
(6,  'Health on Wheels Volta',        'Taking basic health checks and education to rural Volta.',           'Ho',         'Health',      '11-50'),
(7,  'Sunyani Seedlings',             'Planting trees to restore farmland and school grounds in Bono.',     'Sunyani',    'Environment', '1-10'),
(8,  'Harbour City Youth Collective', 'Giving young people sport, skills and mentors.',                     'Takoradi',   'Community',   '11-50'),
(9,  'Code Queens Accra',             'Teaching girls aged 12 to 18 to code and build websites.',           'Accra',      'Education',   '51-200'),
(10, 'Mama Pikin Koforidua',          'Supporting expectant and new mothers in the Eastern Region.',        'Koforidua',  'Health',      '1-10');

-- ---------- Volunteer_Profiles (users 11-20) ----------
-- email matches the Users email. phone has no spaces so it fits varchar(15).
INSERT INTO `Volunteer_Profiles` (`id`, `first_name`, `last_name`, `bio`, `location`, `email`, `phone`) VALUES
(11, 'Adwoa',   'Sarpong',      'Church Saturday school tutor who loves helping children read.',  'Kumasi',     'adwoa.reads@gmail.com',       '+233241234567'),
(12, 'Kwabena', 'Nketsiah',     'Final-year education student at the University of Ghana.',       'Accra',      'kwabena.teaches@yahoo.com',   '+233205550182'),
(13, 'Araba',   'Eshun',        'Retired primary school teacher with thirty years of experience.', 'Kumasi',     'auntie.araba@gmail.com',      '+233249987741'),
(14, 'Fiifi',   'Quansah',      'Community reading club volunteer and event organiser.',          'Obuasi',     'fiifi.storytime@gmail.com',   '+233273104456'),
(15, 'Akua',    'Gyamfua',      'Junior high teaching assistant with first aid training.',        'Kumasi',     'akua.firstaid@outlook.com',   '+233502219083'),
(16, 'Nii',     'Lamptey',      'Youth mentor at a local football academy.',                      'Tema',       'coach.nii.tema@gmail.com',    '+233554320019'),
(17, 'Esinam',  'Agbeko',       'Keen gardener and amateur photographer.',                        'Cape Coast', 'esinam.snaps@gmail.com',      '+233246781230'),
(18, 'Mahama',  'Iddrisu',      'Plumber who wants to use his trade to help villages.',           'Tamale',     'mahama.fixespipes@gmail.com', '+233209914562'),
(19, 'Ekua',    'Mensah-Bonsu', 'Caterer who runs social media for small businesses.',            'Takoradi',   'ekua.cooks@yahoo.com',        '+233271238845'),
(20, 'Dzifa',   'Kpodo',        'Registered nurse who volunteers on weekends.',                   'Ho',         'nurse.dzifa@outlook.com',     '+233544006721');

-- ---------- Volunteer_Skills (2 per volunteer) ----------
INSERT INTO `Volunteer_Skills` (`user_id`, `skill`) VALUES
(11, 'Tutoring'),             (11, 'Twi'),
(12, 'Teaching'),             (12, 'Public speaking'),
(13, 'Classroom management'), (13, 'Phonics'),
(14, 'Reading aloud'),        (14, 'Event planning'),
(15, 'First aid'),            (15, 'Mathematics'),
(16, 'Mentoring'),            (16, 'Sports coaching'),
(17, 'Gardening'),            (17, 'Photography'),
(18, 'Plumbing'),             (18, 'Hausa'),
(19, 'Cooking'),              (19, 'Social media'),
(20, 'Nursing'),              (20, 'Ewe');

-- ---------- Opportunities (2 per NGO) ----------
-- status: open, draft, paused or closed
-- commitment uses the same options as the post form: Weekends, Part-time, Remote, One-time
INSERT INTO `Opportunities` (`ngo_id`, `title`, `description`, `location`, `deadline`, `status`, `applicants`, `new`, `posted`, `commitment`) VALUES
(1,  'Saturday Reading Tutor',        'Help children aged 6 to 10 build confidence in reading.',       'Kumasi',     '2027-01-15', 'open',   3, 2, '2026-11-20', 'Weekends'), -- id 1
(1,  'Homework Club Helper',          'Support pupils with their homework after school.',              'Kumasi',     '2027-01-30', 'open',   1, 1, '2026-11-25', 'Part-time'), -- id 2
(2,  'Borehole Maintenance Assistant','Help keep village boreholes working and safe.',                 'Tamale',     '2027-02-10', 'open',   1, 0, '2026-11-18', 'Part-time'), -- id 3
(2,  'Hygiene Awareness Volunteer',   'Teach handwashing and safe water storage in schools.',          'Tamale',     '2027-02-20', 'draft',  0, 0, '2026-12-01', 'One-time'), -- id 4
(3,  'Beach Clean-up Leader',         'Lead a team of volunteers on our monthly beach clean-ups.',     'Cape Coast', '2027-01-10', 'open',   1, 1, '2026-11-10', 'Weekends'), -- id 5
(3,  'Mangrove Planting Volunteer',   'Plant and care for mangrove seedlings along the lagoon.',       'Cape Coast', '2027-03-01', 'open',   2, 1, '2026-11-22', 'One-time'), -- id 6
(4,  'Kitchen Volunteer',             'Prepare and serve hot meals to families in need.',              'Accra',      '2027-01-05', 'open',   2, 1, '2026-11-15', 'Weekends'), -- id 7
(4,  'Food Drive Coordinator',        'Organise food donations from shops and churches.',              'Accra',      '2027-02-01', 'open',   1, 0, '2026-11-28', 'Part-time'), -- id 8
(5,  'Library Storyteller',           'Read stories aloud to children at our community library.',      'Accra',      '2027-01-20', 'open',   2, 1, '2026-11-12', 'Weekends'), -- id 9
(5,  'Book Sorting Volunteer',        'Sort, label and shelve donated books.',                         'Accra',      '2027-02-15', 'paused', 0, 0, '2026-10-30', 'One-time'), -- id 10
(6,  'Health Screening Assistant',    'Help nurses run blood pressure and sugar checks in villages.',  'Ho',         '2027-01-25', 'open',   1, 1, '2026-11-19', 'One-time'), -- id 11
(6,  'Community Health Educator',     'Give short talks on malaria prevention in communities.',        'Ho',         '2027-02-28', 'open',   1, 0, '2026-11-26', 'Part-time'), -- id 12
(7,  'Tree Nursery Helper',           'Water and pot seedlings at our tree nursery.',                  'Sunyani',    '2026-11-30', 'closed', 0, 0, '2026-10-01', 'Weekends'), -- id 13
(7,  'School Tree Planting Day',      'Plant fruit trees with pupils at a local school.',              'Sunyani',    '2027-03-15', 'open',   1, 1, '2026-11-30', 'One-time'), -- id 14
(8,  'Youth Football Coach',          'Coach a football team of 12 to 15 year olds.',                  'Takoradi',   '2027-01-31', 'open',   2, 1, '2026-11-21', 'Weekends'), -- id 15
(8,  'CV Writing Workshop Helper',    'Help young people write their first CV.',                       'Takoradi',   '2027-02-12', 'draft',  0, 0, '2026-12-02', 'One-time'), -- id 16
(9,  'Coding Club Mentor',            'Teach girls basic HTML and CSS at our weekly club.',            'Accra',      '2027-01-18', 'open',   1, 1, '2026-11-17', 'Part-time'), -- id 17
(9,  'Online Maths Tutor',            'Tutor girls in maths over video calls.',                        'Remote',     '2027-02-05', 'open',   1, 0, '2026-11-24', 'Remote'), -- id 18
(10, 'Antenatal Class Assistant',     'Help midwives run classes for expectant mothers.',              'Koforidua',  '2027-02-22', 'open',   0, 0, '2026-12-03', 'Part-time'), -- id 19
(10, 'Baby Supplies Drive',           'Collect and pack baby supplies for new mothers.',               'Koforidua',  '2027-03-05', 'draft',  0, 0, '2026-12-03', 'One-time'); -- id 20

-- ---------- opportunities_dets (one per opportunity, same id) ----------
-- venue = full address, hours = time commitment, deadline matches Opportunities.deadline.
-- duties and needs use \n between items, so the page shows one bullet per line.
INSERT INTO `opportunities_dets` (`venue`, `id`, `hours`, `needed`, `deadline`, `overview`, `duties`, `needs`) VALUES
('Adum Community Centre, Kumasi',        1,  'Saturdays, 9am to 12pm',          4, '2027-01-15', 'Help children aged 6 to 10 build confidence in reading.',       'Read with small groups of children\nPlay simple word games\nTrack each child''s progress', 'Patience with young children\nGood spoken English or Twi'),
('Bantama Basic School, Kumasi',        2,  'Weekdays, 3pm to 5pm',            3, '2027-01-30', 'Support pupils with their homework after school.',              'Help pupils with homework\nExplain maths and English tasks\nKeep the room tidy', 'Secondary school education or higher\nAvailable two afternoons a week'),
('Savelugu District, Tamale',           3,  'Two days a week',                 2, '2027-02-10', 'Help keep village boreholes working and safe.',                 'Check boreholes for faults\nReplace worn parts\nRecord repairs', 'Basic plumbing or mechanical skills\nAble to travel to villages'),
('Tamale Metro Schools',                4,  'One full day',                    6, '2027-02-20', 'Teach handwashing and safe water storage in schools.',          'Run handwashing demonstrations\nHand out leaflets\nAnswer pupils'' questions', 'Comfortable speaking to groups\nDagbani is a plus'),
('Victoria Park Beach, Cape Coast',     5,  'First Saturday of each month',    1, '2027-01-10', 'Lead a team of volunteers on our monthly beach clean-ups.',     'Brief volunteers on safety\nSort waste for recycling\nReport how much was collected', 'Leadership experience\nAble to work outdoors in the sun'),
('Fosu Lagoon, Cape Coast',             6,  'One Saturday, 7am to 1pm',       15, '2027-03-01', 'Plant and care for mangrove seedlings along the lagoon.',       'Plant mangrove seedlings\nWater young plants\nPhotograph the site for records', 'Happy to get muddy\nNo experience needed'),
('Nima Community Hall, Accra',          7,  'Saturdays, 10am to 2pm',          8, '2027-01-05', 'Prepare and serve hot meals to families in need.',              'Chop and cook food\nServe meals\nClean the kitchen afterwards', 'Basic food hygiene\nFriendly and respectful'),
('Chop Bar of Kindness Office',      8,  'Ten hours a week',                1, '2027-02-01', 'Organise food donations from shops and churches.',              'Contact shops and churches\nPlan pick-up times\nKeep a record of donations', 'Good organisation skills\nComfortable making phone calls'),
('Osu Community Library, Accra',        9,  'Sundays, 2pm to 4pm',             3, '2027-01-20', 'Read stories aloud to children at our community library.',      'Read stories aloud\nLead a short activity after each story\nHelp children choose books', 'Confident reading aloud\nEnjoys working with children'),
('Osu Story House Warehouse, Accra',     10, 'One weekend',                     5, '2027-02-15', 'Sort, label and shelve donated books.',                         'Sort books by age group\nLabel and cover books\nShelve books in the library', 'Careful and organised\nNo experience needed'),
('Villages around Ho',                  11, 'One Saturday, 8am to 4pm',        6, '2027-01-25', 'Help nurses run blood pressure and sugar checks in villages.',  'Register patients\nHelp nurses with checks\nGive out health leaflets', 'Health background is a plus\nEwe is a plus'),
('Ho Municipal Health Directorate',     12, 'Six hours a week',                4, '2027-02-28', 'Give short talks on malaria prevention in communities.',        'Give short community talks\nShow how to use mosquito nets\nAnswer questions', 'Confident public speaker\nHealth or nursing knowledge'),
('Sunyani Seedlings Nursery, Sunyani',          13, 'Saturdays, 7am to 11am',          5, '2026-11-30', 'Water and pot seedlings at our tree nursery.',                  'Water seedlings\nFill pots with soil\nMove plants into shade', 'Happy to work outdoors\nNo experience needed'),
('Sunyani Methodist School',            14, 'One Friday, 9am to 2pm',         10, '2027-03-15', 'Plant fruit trees with pupils at a local school.',              'Dig planting holes\nShow pupils how to plant\nWater the new trees', 'Good with children\nAble to do light digging'),
('Takoradi Sports Stadium Pitch',       15, 'Saturdays, 8am to 11am',          2, '2027-01-31', 'Coach a football team of 12 to 15 year olds.',                  'Run training sessions\nCoach at weekend matches\nTeach fair play', 'Coaching or playing experience\nGood with teenagers'),
('Harbour City Youth Centre',           16, 'One afternoon',                   3, '2027-02-12', 'Help young people write their first CV.',                       'Help young people write a CV\nGive interview tips\nPrint finished CVs', 'Good written English\nWork experience to share'),
('Code Queens Lab, East Legon, Accra',   17, 'Wednesdays, 4pm to 6pm',          4, '2027-01-18', 'Teach girls basic HTML and CSS at our weekly club.',            'Teach HTML and CSS basics\nHelp girls fix their code\nShare your career story', 'Can build a simple website\nPatient and encouraging'),
('Online (video calls)',                18, 'Three hours a week',              5, '2027-02-05', 'Tutor girls in maths over video calls.',                        'Tutor one girl at a time\nSet short practice tasks\nReport progress monthly', 'Strong maths skills\nReliable internet connection'),
('Koforidua Regional Hospital',         19, 'Tuesdays, 10am to 12pm',          2, '2027-02-22', 'Help midwives run classes for expectant mothers.',              'Set up the classroom\nRegister mothers\nHand out learning materials', 'Calm and caring\nTwi is a plus'),
('Mama Pikin Office, Koforidua',       20, 'Two Saturdays',                   6, '2027-03-05', 'Collect and pack baby supplies for new mothers.',               'Collect donated items\nPack supply bags\nKeep a list of what is given out', 'Organised\nNo experience needed');

-- ---------- Opportunity_Skills (one main skill per opportunity) ----------
INSERT INTO `Opportunity_Skills` (`opportunity_id`, `skill`) VALUES
(1,  'Tutoring'),
(2,  'Teaching'),
(3,  'Plumbing'),
(4,  'Public speaking'),
(5,  'Event planning'),
(6,  'Gardening'),
(7,  'Cooking'),
(8,  'Event planning'),
(9,  'Reading aloud'),
(10, 'Organising'),
(11, 'First aid'),
(12, 'Nursing'),
(13, 'Gardening'),
(14, 'Gardening'),
(15, 'Sports coaching'),
(16, 'Mentoring'),
(17, 'Web design'),
(18, 'Mathematics'),
(19, 'Nursing'),
(20, 'Organising');

-- ---------- Applications ----------
-- volunteer_id points to Volunteer_Profiles.id (11-20).
-- status: pending (counted as "new"), accepted or rejected.
INSERT INTO `Applications` (`opportunity_id`, `volunteer_id`, `message`, `status`, `experience`, `phone`, `availability`) VALUES
(1,  11, 'I have tutored at a church Saturday school for two years and would love to help children read.', 'pending',  'Two years as a volunteer tutor at a church Saturday school', '+233241234567', 'Saturdays, 9am to 12pm'), -- id 1
(1,  13, 'I taught primary school for thirty years and miss working with children.',                     'pending',  'Retired primary school teacher, thirty years',               '+233249987741', 'Most Saturdays'), -- id 2
(1,  15, 'I support pupils with reading every week at my school and want to do more.',                  'accepted', 'Teaching assistant at a junior high school',                 '+233502219083', 'Saturdays'), -- id 3
(2,  12, 'As an education student I would like practice helping pupils with homework.',                 'pending',  'Final-year education student',                               '+233205550182', 'Tuesday and Thursday afternoons'), -- id 4
(3,  18, 'I am a plumber in Tamale and can help fix boreholes.',                                        'accepted', 'Eight years as a plumber',                                   '+233209914562', 'Mondays and Wednesdays'), -- id 5
(5,  17, 'I join beach clean-ups often and would like to lead one.',                                    'pending',  'Regular beach clean-up volunteer for three years',           '+233246781230', 'First Saturday of each month'), -- id 6
(6,  17, 'I love gardening and would be happy to plant mangroves.',                                      'accepted', 'Keeps a vegetable garden at home',                           '+233246781230', 'Any Saturday'), -- id 7
(6,  19, 'I would like to help the environment and can bring snacks for the team.',                      'pending',  'No planting experience, but keen to learn',                  '+233271238845', 'Saturdays'), -- id 8
(7,  12, 'I can help serve meals on Saturdays.',                                                         'rejected', 'Helped at a church food bank once',                          '+233205550182', 'Some Saturdays'), -- id 9
(7,  16, 'I want to give back to my community by helping in the kitchen.',                               'pending',  'Cooks for the football academy on match days',               '+233554320019', 'Saturdays, 10am to 2pm'), -- id 10
(8,  16, 'I organise kit donations for my academy and can do the same for food.',                        'accepted', 'Organises donations for a football academy',                 '+233554320019', 'Ten hours a week'), -- id 11
(9,  11, 'Reading stories to children is my favourite thing to do.',                                     'accepted', 'Reads to children at Saturday school',                       '+233241234567', 'Sundays, 2pm to 4pm'), -- id 12
(9,  12, 'I would like to practise reading aloud to children.',                                          'pending',  'Final-year education student',                               '+233205550182', 'Sundays'), -- id 13
(11, 20, 'I am a nurse and can help with health checks.',                                                'pending',  'Registered nurse for six years',                             '+233544006721', 'Saturdays'), -- id 14
(12, 20, 'I give health talks at my clinic and can do the same in communities.',                         'accepted', 'Gives malaria talks at Ho clinic',                           '+233544006721', 'Six hours a week'), -- id 15
(14, 14, 'I organise events for my reading club and would enjoy a tree planting day.',                   'pending',  'Organised events for a community reading club',              '+233273104456', 'Fridays'), -- id 16
(15, 19, 'I played football at school and would like to coach.',                                         'rejected', 'Played for her school team',                                 '+233271238845', 'Some Saturdays'), -- id 17
(15, 16, 'I mentor teenagers at a football academy and would love to coach here.',                       'pending',  'Youth mentor and coach at a football academy',               '+233554320019', 'Saturdays, 8am to 11am'), -- id 18
(17, 12, 'I built my own website and would like to teach girls to code.',                                'pending',  'Built a personal website with HTML and CSS',                 '+233205550182', 'Wednesdays'), -- id 19
(18, 13, 'I taught maths for thirty years and can tutor online.',                                        'accepted', 'Retired primary school teacher, thirty years',               '+233249987741', 'Three hours a week'); -- id 20

-- Foreign key checks back on
SET FOREIGN_KEY_CHECKS = 1;
