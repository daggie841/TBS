-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql112.byetcluster.com
-- Generation Time: Sep 02, 2025 at 02:26 AM
-- Server version: 11.4.7-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_39786133_tbs`
--

-- --------------------------------------------------------

--
-- Table structure for table `contributions`
--

CREATE TABLE `contributions` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `contribution_date` date NOT NULL,
  `type` enum('savings','fines','loans','others') NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `fine_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contributions`
--

INSERT INTO `contributions` (`id`, `member_id`, `amount`, `contribution_date`, `type`, `remarks`, `fine_id`) VALUES
(17, 1, '10000.00', '2025-08-25', 'savings', '', NULL),
(18, 2, '1200.00', '2025-08-25', 'savings', '', NULL),
(36, 1, '1100.00', '2025-08-25', 'loans', '', NULL),
(37, 1, '110.00', '2025-08-25', 'fines', '', NULL),
(38, 2, '1000.00', '2025-08-25', 'savings', '', NULL),
(39, 1, '10000.00', '2025-08-26', 'savings', '', NULL),
(40, 1, '100.00', '2025-08-26', 'fines', '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fine`
--

CREATE TABLE `fine` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `fine_amount` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(15,2) GENERATED ALWAYS AS (`fine_amount` - `paid_amount`) STORED,
  `reason` varchar(255) DEFAULT NULL,
  `fine_date` date NOT NULL DEFAULT curdate(),
  `status` enum('unpaid','partially_paid','paid') NOT NULL DEFAULT 'unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fine`
--

INSERT INTO `fine` (`id`, `member_id`, `loan_id`, `fine_amount`, `paid_amount`, `reason`, `fine_date`, `status`) VALUES
(8, 1, 9, '110.00', '110.00', 'Initial default fine 2025-08-25', '2025-08-25', 'paid'),
(9, 1, 11, '218.90', '0.00', 'Initial default fine 2025-08-25', '2025-08-25', 'unpaid');

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `loan_ref` varchar(50) NOT NULL,
  `member_id` int(11) NOT NULL,
  `principal` decimal(12,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `interest_amount` decimal(12,2) GENERATED ALWAYS AS (`principal` * `interest_rate` / 100) STORED,
  `total_amount` decimal(12,2) GENERATED ALWAYS AS (`principal` + `interest_amount`) STORED,
  `payment` decimal(12,2) DEFAULT 0.00,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('active','cleared','defaulted') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`id`, `loan_ref`, `member_id`, `principal`, `interest_rate`, `payment`, `issue_date`, `due_date`, `status`) VALUES
(9, 'LN2025070009', 1, '1000.00', '10.00', '1100.00', '2025-07-30', '2025-08-12', 'cleared'),
(10, 'LN2025080010', 1, '10000.00', '10.00', '0.00', '2025-08-25', '2025-08-30', 'active'),
(11, 'LN2025080011', 1, '1990.00', '10.00', '0.00', '2025-08-01', '2025-08-24', 'defaulted'),
(12, 'LN2025080012', 1, '1000.00', '10.00', '0.00', '2025-08-27', '2025-08-30', 'active'),
(13, 'LN2025080013', 1, '100.00', '10.00', '0.00', '2025-08-27', '2025-09-01', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `loan_summary`
--

CREATE TABLE `loan_summary` (
  `member_id` int(11) NOT NULL,
  `total_loan` decimal(12,2) DEFAULT 0.00,
  `total_paid` decimal(12,2) DEFAULT 0.00,
  `remaining_loan` decimal(12,2) GENERATED ALWAYS AS (`total_loan` - `total_paid`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `loan_summary`
--

INSERT INTO `loan_summary` (`member_id`, `total_loan`, `total_paid`) VALUES
(1, '14289.00', '1100.00');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `member_no` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `second_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `join_date` date NOT NULL DEFAULT curdate(),
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `member_no`, `first_name`, `second_name`, `last_name`, `phone`, `email`, `join_date`, `status`, `password`) VALUES
(1, '39793808', 'douglas', 'Mwangi', 'Njuguna', '0768466612', 'daggie841@gmail.com', '2025-08-24', 'active', '$2y$10$kQkcUpRPbJl4Sj5vWrYC/uyeWu2HSIGG14JgyRRnGYjHm3s6Z1rZe'),
(2, '39793807', 'kimani', 'kimami', 'ndichu', '0763737373', 'tomdaggie1@gmail.com', '2025-08-25', 'active', '$2y$10$XSCZDjwemELIBZBohMVTa.QhzMBUkBrnCv8eqp.I6m5JSs1UPRmey');

-- --------------------------------------------------------

--
-- Table structure for table `member_balances`
--

CREATE TABLE `member_balances` (
  `member_id` int(11) NOT NULL,
  `savings` decimal(10,2) DEFAULT 0.00,
  `fines` decimal(10,2) DEFAULT 0.00,
  `loans` decimal(10,2) DEFAULT 0.00,
  `others` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_balances`
--

INSERT INTO `member_balances` (`member_id`, `savings`, `fines`, `loans`, `others`) VALUES
(1, '0.00', '110.00', '1100.00', '0.00'),
(2, '1000.00', '0.00', '0.00', '0.00');

-- --------------------------------------------------------

--
-- Table structure for table `member_fines_summary`
--

CREATE TABLE `member_fines_summary` (
  `member_id` int(11) NOT NULL,
  `total_fine` decimal(20,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(20,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(20,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_fines_summary`
--

INSERT INTO `member_fines_summary` (`member_id`, `total_fine`, `amount_paid`, `balance`, `updated_at`) VALUES
(1, '328.90', '110.00', '218.90', '2025-08-25 14:41:31');

-- --------------------------------------------------------

--
-- Table structure for table `member_notifications`
--

CREATE TABLE `member_notifications` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member_notifications`
--

INSERT INTO `member_notifications` (`id`, `member_id`, `message`, `created_at`) VALUES
(1, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:28:20'),
(2, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:31:22'),
(3, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:31:58'),
(4, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:32:19'),
(5, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:38:56'),
(6, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 10:53:26'),
(7, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 11:04:21'),
(8, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 11:13:38'),
(9, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 11:23:36'),
(10, 1, 'Excess loan contribution of 1,100.00 moved to savings.', '2025-08-25 11:33:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contributions`
--
ALTER TABLE `contributions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contributions_member` (`member_id`),
  ADD KEY `fine_id` (`fine_id`);

--
-- Indexes for table `fine`
--
ALTER TABLE `fine`
  ADD PRIMARY KEY (`id`),
  ADD KEY `loan_id` (`loan_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loan_ref` (`loan_ref`),
  ADD KEY `idx_loans_member_status_issue` (`member_id`,`status`,`issue_date`);

--
-- Indexes for table `loan_summary`
--
ALTER TABLE `loan_summary`
  ADD PRIMARY KEY (`member_id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_no` (`member_no`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `member_balances`
--
ALTER TABLE `member_balances`
  ADD PRIMARY KEY (`member_id`);

--
-- Indexes for table `member_fines_summary`
--
ALTER TABLE `member_fines_summary`
  ADD PRIMARY KEY (`member_id`);

--
-- Indexes for table `member_notifications`
--
ALTER TABLE `member_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contributions`
--
ALTER TABLE `contributions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `fine`
--
ALTER TABLE `fine`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `member_notifications`
--
ALTER TABLE `member_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `contributions`
--
ALTER TABLE `contributions`
  ADD CONSTRAINT `contributions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`);

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`);

--
-- Constraints for table `loan_summary`
--
ALTER TABLE `loan_summary`
  ADD CONSTRAINT `loan_summary_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`);

--
-- Constraints for table `member_balances`
--
ALTER TABLE `member_balances`
  ADD CONSTRAINT `member_balances_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
