-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 27, 2026 at 07:48 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `job_application_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `user_id`, `job_id`, `status`, `applied_at`) VALUES
(1, 2, 1, 'accepted', '2026-12-26 11:34:46'),
(2, 3, 8, 'rejected', '2026-12-26 12:33:47'),
(3, 3, 4, 'accepted', '2026-12-26 12:33:54'),
(4, 4, 6, 'accepted', '2026-12-26 12:35:28'),
(5, 5, 4, 'accepted', '2026-12-26 12:36:42'),
(6, 6, 5, 'rejected', '2026-12-26 12:37:23'),
(7, 6, 3, 'accepted', '2026-12-26 12:37:28'),
(8, 6, 7, 'pending', '2026-12-27 11:51:44'),
(9, 8, 6, 'accepted', '2026-12-27 12:08:50');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `title`, `description`, `location`, `created_at`) VALUES
(1, 'junior web developer', 'We are looking for a motivated Junior Web Developer to join our team.\r\n\r\nResponsibilities:\r\n\r\n* Assist in developing and maintaining websites.\r\n* Write clean and organized HTML, CSS, JavaScript and PHP code.\r\n* Work with MySQL databases.\r\n* Identify and fix basic website issues.\r\n* Collaborate with team members on web projects.\r\n\r\nRequirements:\r\n\r\n* Basic knowledge of HTML, CSS, JavaScript and PHP.\r\n* Understanding of MySQL databases.\r\n* Good communication and problem-solving skills.\r\n* Willingness to learn and work as part of a team.\r\n\r\nLocation: Mogadishu, Somalia\r\n\r\nExperience: Entry-level\r\n\r\nEmployment Type: Full-time', 'mogadishu somalia', '2026-12-26 11:21:33'),
(2, 'Frontedn Developer', 'Build responsive, accessible web interfaces using HTML, CSS, JavaScript, and modern frameworks while collaborating with designers and backend teams.', 'Hargeisa', '2026-12-26 12:26:32'),
(3, 'Graphic Designer', 'Create brand visuals, social media graphics, posters, and marketing assets using design tools while maintaining visual consistency.\r\nData Entry Assistant — Mogadishu\r\nInput, verify, clean, and organize records in spreadsheets or databases with accuracy and confidentiality.', 'Mogadishu', '2026-12-26 12:28:15'),
(4, 'IT Support Assistant', 'Troubleshoot hardware, software, network, \r\nand account issues, and assist staff with day-to-day technical setups.', 'Hargeisa', '2026-12-26 12:29:11'),
(5, 'UI/UX Designer', 'Research user flows, create wireframes \r\nand interactive prototypes, \r\nand maintain design systems for web and mobile products.', 'Remote', '2026-12-26 12:29:59'),
(6, 'Marketing Assistant', 'Support campaigns, content calendars, audience outreach, and basic performance tracking across digital and local channels', 'Mogadishu', '2026-12-26 12:30:44'),
(7, 'Junior PHP Developer', 'Develop and maintain server-side features, APIs, and database queries in PHP and MySQL under senior guidance.', 'Mogadishu', '2026-12-26 12:31:32'),
(8, 'Accountant', 'Manage ledgers, invoices, reconciliations, payroll records, and financial reports in line with accounting standards.', 'Mogadishu', '2026-12-26 12:32:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','applicant') DEFAULT 'applicant',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `sex` varchar(20) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `status` enum('active','not active') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `created_at`, `first_name`, `last_name`, `sex`, `username`, `phone`, `profile_picture`, `status`) VALUES
(1, 'sundus carab nure', 'safiyocarab524@gmail.com', '$2y$10$dQOc4N460GWdxiDSvhxkouPCRRmjuTy2adxNSBSuZ.ewLeXjdFDe6', 'admin', '2026-12-26 11:00:57', '', '', NULL, NULL, NULL, NULL, 'active'),
(2, 'ice mohamed', 'raxmocalixirsi@gmail.com', '$2y$10$4RCJ75AgCdglDddN2nr55OZgORpIooQcz/e2BTLrZIjaaG344Gw4q', 'applicant', '2026-12-26 11:34:25', '', '', NULL, NULL, NULL, NULL, 'active'),
(3, 'umu moalim', 'umuu12@gmail.com', '$2y$10$2xbLVD/xVCR4HwyX/LZyuue7gT7/kjfTOrNLJzH5PdjGs5i.e.O5G', 'applicant', '2026-12-26 12:33:14', '', '', NULL, NULL, NULL, NULL, 'active'),
(4, 'hamdinou seyd mohamed', 'dino12@gmail.com', '$2y$10$Sy40VW7jn/IJuTflYgqXkOfk1pUJjNDwJSudMh9NMNjRzKL9dsaai', 'applicant', '2026-12-26 12:35:14', '', '', NULL, NULL, NULL, NULL, 'active'),
(5, 'Mohamed', 'mohamed@gmail.com', '$2y$10$DwwM4WBcrZwcHF72faNk5ewrEmCbNcjVyXVyDX43bzjeAyT2RBdgO', 'applicant', '2026-12-26 12:36:21', '', '', NULL, NULL, NULL, NULL, 'active'),
(6, 'suu', 'suu@gmail.com', '$2y$10$SKJECVftncalBcQkalAAuuC8IM2WN9D.obtQ1ZSCE3gv07M4Ss9U.', 'applicant', '2026-12-26 12:37:15', '', '', NULL, NULL, NULL, NULL, 'active'),
(7, 'samsam mohamet', 'safiyoca4@gmail.com', '$2y$10$Dmytf15.rZb0jCFdDDoweuJqSyu1mXfKh749M0LftrC518ga6Kdre', 'applicant', '2026-12-27 12:03:02', 'samsam', 'mohamet', 'Female', 'c1230427', '6197262672626', 'uploads/profiles/23240dd25d2107caa1388504fe3466de.jpg', 'active'),
(8, 'melliza suu', 'ma12@gmail.com', '$2y$10$a1xj87mXIw211M2NGyB67eT2IetPNr5pZa/zcj98ehHilyNJJQSFe', 'applicant', '2026-12-27 12:08:21', 'melliza', 'john', 'Female', 'malze', '67677777777', 'uploads/profiles/f54177721f363f0150ea05f83d88b6eb.jpg', 'active'),
(9, 'umukheyr moalim', 'umuuuuu@gmail.com', '$2y$10$t9LlsRNa9TLd6/Zq27TVsuDOqP78mRXyC2ru8S5GUvDdGBB71XwmK', 'applicant', '2026-12-27 18:33:27', 'umukheyr', 'moalim', 'Female', 'umuu', '65342343444', 'uploads/profiles/b3d93677a965b9938e9a587bf80392b4.jpg', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `job_id` (`job_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
