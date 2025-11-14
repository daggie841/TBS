-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 14, 2025 at 05:52 PM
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
-- Database: `chama`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `ProcessContribution` (IN `p_member_id` INT, IN `p_amount` DECIMAL(12,2), IN `p_type` ENUM('fines','loans','savings','others'))   BEGIN
    -- declarations
    DECLARE v_remaining DECIMAL(12,2) DEFAULT 0;
    DECLARE done INT DEFAULT 0;

    DECLARE v_loan_id INT;
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_paid DECIMAL(12,2);

    DECLARE v_fine_id INT;
    DECLARE v_fine_total DECIMAL(12,2);
    DECLARE v_fine_paid DECIMAL(12,2);

    -- cursors
    DECLARE cur_loans CURSOR FOR
        SELECT id, total_amount, payment
        FROM loans
        WHERE member_id = p_member_id AND status IN ('active','defaulted')
        ORDER BY issue_date ASC;

    DECLARE cur_fines CURSOR FOR
        SELECT id, fine_amount, paid_amount
        FROM fines
        WHERE member_id = p_member_id AND status IN ('unpaid','partial')
        ORDER BY fine_date ASC;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    -- ensure summary rows exist
    INSERT INTO member_balances (member_id, savings, fines, loans, others)
    VALUES (p_member_id, 0, 0, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    INSERT INTO fine_summary (member_id, total_fine, total_paid)
    VALUES (p_member_id, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    INSERT INTO loan_summary (member_id, total_paid, remaining_loan)
    VALUES (p_member_id, 0, 0)
    ON DUPLICATE KEY UPDATE member_id = member_id;

    -- process contribution
    IF p_type = 'fines' THEN
        SET done = 0;
        SET v_remaining = p_amount;

        OPEN cur_fines;
        fine_loop: LOOP
            FETCH cur_fines INTO v_fine_id, v_fine_total, v_fine_paid;
            IF done = 1 OR v_remaining <= 0 THEN
                LEAVE fine_loop;
            END IF;

            IF (v_fine_total - v_fine_paid) <= v_remaining THEN
                UPDATE fines
                SET paid_amount = v_fine_total,
                    balance = 0,
                    status = 'paid'
                WHERE id = v_fine_id;

                UPDATE fine_summary
                SET total_paid = total_paid + (v_fine_total - v_fine_paid)
                WHERE member_id = p_member_id;

                SET v_remaining = v_remaining - (v_fine_total - v_fine_paid);
            ELSE
                UPDATE fines
                SET paid_amount = paid_amount + v_remaining,
                    balance = fine_amount - (paid_amount + v_remaining),
                    status = 'partial'
                WHERE id = v_fine_id;

                UPDATE fine_summary
                SET total_paid = total_paid + v_remaining
                WHERE member_id = p_member_id;

                SET v_remaining = 0;
            END IF;
        END LOOP;
        CLOSE cur_fines;

        UPDATE member_balances
        SET fines = fines + (p_amount - v_remaining)
        WHERE member_id = p_member_id;

        IF v_remaining > 0 THEN
            UPDATE member_balances
            SET savings = savings + v_remaining
            WHERE member_id = p_member_id;
        END IF;

        UPDATE fine_summary fs
        JOIN (
            SELECT member_id, COALESCE(SUM(fine_amount),0) AS total_due
            FROM fines
            WHERE member_id = p_member_id
        ) x ON fs.member_id = x.member_id
        SET fs.total_fine = x.total_due;

    ELSEIF p_type = 'loans' THEN
        SET done = 0;
        SET v_remaining = p_amount;

        OPEN cur_loans;
        loan_loop: LOOP
            FETCH cur_loans INTO v_loan_id, v_total, v_paid;
            IF done = 1 OR v_remaining <= 0 THEN
                LEAVE loan_loop;
            END IF;

            IF (v_total - v_paid) <= v_remaining THEN
                UPDATE loans
                SET payment = v_total, status = 'cleared'
                WHERE id = v_loan_id;

                UPDATE loan_summary
                SET total_paid = total_paid + (v_total - v_paid),
                    remaining_loan = remaining_loan - (v_total - v_paid)
                WHERE member_id = p_member_id;

                SET v_remaining = v_remaining - (v_total - v_paid);
            ELSE
                UPDATE loans
                SET payment = payment + v_remaining
                WHERE id = v_loan_id;

                UPDATE loan_summary
                SET total_paid = total_paid + v_remaining,
                    remaining_loan = remaining_loan - v_remaining
                WHERE member_id = p_member_id;

                SET v_remaining = 0;
            END IF;
        END LOOP;
        CLOSE cur_loans;

        UPDATE member_balances
        SET loans = loans + p_amount
        WHERE member_id = p_member_id;

    ELSEIF p_type = 'savings' THEN
        UPDATE member_balances
        SET savings = savings + p_amount
        WHERE member_id = p_member_id;

    ELSE
        UPDATE member_balances
        SET others = others + p_amount
        WHERE member_id = p_member_id;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `RedirectFineOverpayment` (IN `p_member_id` INT)   BEGIN
    DECLARE v_total_fine DECIMAL(12,2);
    DECLARE v_total_paid DECIMAL(12,2);
    DECLARE v_extra DECIMAL(12,2);

    -- Get fine summary for the member
    SELECT total_fine, total_paid
    INTO v_total_fine, v_total_paid
    FROM fine_summary
    WHERE member_id = p_member_id;

    -- Check if there is an overpayment
    SET v_extra = v_total_paid - v_total_fine;

    IF v_extra > 0 THEN
        -- Deduct extra from total_paid so fine is not overpaid
        UPDATE fine_summary
        SET total_paid = total_fine
        WHERE member_id = p_member_id;

        -- Add the extra amount to savings
        INSERT INTO member_balances (member_id, savings)
        VALUES (p_member_id, v_extra)
        ON DUPLICATE KEY UPDATE savings = savings + v_extra;
    END IF;
END$$

DELIMITER ;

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
  `fine_id` int(11) DEFAULT NULL,
  `loan_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contributions`
--

INSERT INTO `contributions` (`id`, `member_id`, `amount`, `contribution_date`, `type`, `remarks`, `fine_id`, `loan_id`) VALUES
(228, 2, 100000.00, '2025-09-12', 'savings', '', NULL, NULL),
(234, 2, 1500.00, '2025-09-14', 'fines', '', NULL, NULL),
(235, 2, 2000.00, '2025-09-14', 'loans', '', NULL, NULL),
(236, 2, 30000.00, '2025-09-14', 'loans', '', NULL, NULL),
(237, 2, 2000.00, '2025-09-14', 'loans', '', NULL, NULL),
(238, 1, 100000.00, '2025-09-14', 'savings', '', NULL, NULL),
(239, 1, 10.00, '2025-09-14', 'fines', '', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fines`
--

CREATE TABLE `fines` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `loan_id` int(11) NOT NULL,
  `fine_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(10,2) GENERATED ALWAYS AS (`fine_amount` - `paid_amount`) STORED,
  `reason` varchar(255) DEFAULT NULL,
  `fine_date` date NOT NULL,
  `status` enum('unpaid','partial','paid') DEFAULT 'unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fines`
--

INSERT INTO `fines` (`id`, `member_id`, `loan_id`, `fine_amount`, `paid_amount`, `reason`, `fine_date`, `status`) VALUES
(34, 2, 52, 1100.00, 400.00, 'Loan default fine (10%)', '2025-09-14', 'partial'),
(35, 2, 54, 1100.00, 0.00, 'Loan default fine (10%)', '2025-09-14', 'unpaid'),
(36, 2, 55, 1100.00, 0.00, 'Loan default fine (10%)', '2025-09-14', 'unpaid'),
(37, 1, 58, 110.00, 10.00, 'Loan default fine (10%)', '2025-09-14', 'partial'),
(38, 2, 59, 110.00, 0.00, 'Loan default fine (10%)', '2025-09-14', 'unpaid');

--
-- Triggers `fines`
--
DELIMITER $$
CREATE TRIGGER `before_fines_insert` BEFORE INSERT ON `fines` FOR EACH ROW BEGIN
    -- Insert a new row in fine_summary if none exists for this member
    IF NOT EXISTS (SELECT 1 FROM fine_summary WHERE member_id = NEW.member_id) THEN
        INSERT INTO fine_summary (member_id, total_fine, total_paid, last_updated)
        VALUES (NEW.member_id, 0, 0, NOW());
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_fines_after_change` AFTER INSERT ON `fines` FOR EACH ROW BEGIN
    -- Insert or update fine summary for this member
    INSERT INTO fine_summary (member_id, total_fine, total_paid, last_updated)
    SELECT 
        f.member_id,
        IFNULL(SUM(f.fine_amount),0),
        IFNULL(SUM(f.paid_amount),0),
        NOW()
    FROM fines f
    WHERE f.member_id = NEW.member_id
    GROUP BY f.member_id
    ON DUPLICATE KEY UPDATE
        total_fine   = VALUES(total_fine),
        total_paid   = VALUES(total_paid),
        last_updated = VALUES(last_updated);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_fines_after_delete` AFTER DELETE ON `fines` FOR EACH ROW BEGIN
    -- Update fine_summary for the member whose fine record was deleted
    INSERT INTO fine_summary (member_id, total_fine, total_paid, last_updated)
    SELECT 
        f.member_id,
        IFNULL(SUM(f.fine_amount),0),
        IFNULL(SUM(f.paid_amount),0),
        NOW()
    FROM fines f
    WHERE f.member_id = OLD.member_id
    GROUP BY f.member_id
    ON DUPLICATE KEY UPDATE
        total_fine   = VALUES(total_fine),
        total_paid   = VALUES(total_paid),
        last_updated = VALUES(last_updated);

    -- In case the member has no more fines, reset their summary
    IF NOT EXISTS (SELECT 1 FROM fines WHERE member_id = OLD.member_id) THEN
        UPDATE fine_summary
        SET total_fine = 0,
            total_paid = 0,
            last_updated = NOW()
        WHERE member_id = OLD.member_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_fines_after_update` AFTER UPDATE ON `fines` FOR EACH ROW BEGIN
    -- Update fine_summary for the member whose fine record changed
    INSERT INTO fine_summary (member_id, total_fine, total_paid, last_updated)
    SELECT 
        f.member_id,
        IFNULL(SUM(f.fine_amount),0),
        IFNULL(SUM(f.paid_amount),0),
        NOW()
    FROM fines f
    WHERE f.member_id = NEW.member_id
    GROUP BY f.member_id
    ON DUPLICATE KEY UPDATE
        total_fine   = VALUES(total_fine),
        total_paid   = VALUES(total_paid),
        last_updated = VALUES(last_updated);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `fine_summary`
--

CREATE TABLE `fine_summary` (
  `summary_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `total_fine` decimal(10,2) DEFAULT 0.00,
  `total_paid` decimal(10,2) DEFAULT 0.00,
  `balance` decimal(10,2) GENERATED ALWAYS AS (`total_fine` - `total_paid`) STORED,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fine_summary`
--

INSERT INTO `fine_summary` (`summary_id`, `member_id`, `total_fine`, `total_paid`, `last_updated`) VALUES
(77, 2, 3410.00, 400.00, '2025-09-14 15:28:35'),
(88, 1, 110.00, 20.00, '2025-09-14 15:42:30');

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
(52, '', 2, 10000.00, 10.00, 11000.00, '2025-09-06', '2025-09-13', 'cleared'),
(54, 'TMP68c6d789667db', 2, 10000.00, 10.00, 11000.00, '2025-09-06', '2025-09-13', 'cleared'),
(55, 'TMP68c6d7956480f', 2, 10000.00, 10.00, 11000.00, '2025-09-06', '2025-09-13', 'cleared'),
(57, 'LN2025090057', 1, 1000.00, 10.00, 0.00, '2025-09-09', '2025-09-15', 'active'),
(58, 'LN2025090058', 1, 1000.00, 10.00, 0.00, '2025-09-02', '2025-09-10', 'defaulted'),
(59, 'LN2025090059', 2, 1000.00, 10.00, 0.00, '2025-09-09', '2025-09-09', 'defaulted');

--
-- Triggers `loans`
--
DELIMITER $$
CREATE TRIGGER `after_loan_insert` AFTER INSERT ON `loans` FOR EACH ROW BEGIN
    -- If the member already exists in loan_summary, update it
    IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = NEW.member_id) THEN
        UPDATE loan_summary
        SET 
            total_loan = total_loan + NEW.total_amount,
            total_paid = total_paid + IFNULL(NEW.payment, 0),
            remaining_loan = (total_loan + NEW.total_amount) - (total_paid + IFNULL(NEW.payment, 0))
        WHERE member_id = NEW.member_id;
    ELSE
        -- If it's a new member, insert into loan_summary
        INSERT INTO loan_summary (member_id, total_loan, total_paid, remaining_loan)
        VALUES (
            NEW.member_id,
            NEW.total_amount,
            IFNULL(NEW.payment, 0),
            NEW.total_amount - IFNULL(NEW.payment, 0)
        );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_add_fine_on_default` AFTER UPDATE ON `loans` FOR EACH ROW BEGIN
    -- declarations must be first
    DECLARE v_balance DECIMAL(12,2);

    -- Only act when loan status changes to "defaulted"
    IF NEW.status = 'defaulted' AND OLD.status <> 'defaulted' THEN
        SET v_balance = NEW.total_amount - IFNULL(NEW.payment, 0);

        -- only insert a fine if there is a positive remaining balance
        IF v_balance > 0 THEN
            INSERT INTO fines (
                member_id, loan_id, fine_amount, paid_amount, balance, reason, fine_date, status
            ) VALUES (
                NEW.member_id,
                NEW.id,
                ROUND(v_balance * 0.10, 2),
                0.00,
                ROUND(v_balance * 0.10, 2),
                'Loan default fine (10%)',
                NOW(),
                'unpaid'
            );
        END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_loans_after_delete` AFTER DELETE ON `loans` FOR EACH ROW BEGIN
    DECLARE v_total_loan DECIMAL(12,2) DEFAULT 0;
    DECLARE v_total_paid DECIMAL(12,2) DEFAULT 0;

    -- Recalculate after removal for OLD.member_id
    SELECT IFNULL(SUM(total_amount),0), IFNULL(SUM(payment),0)
    INTO v_total_loan, v_total_paid
    FROM loans
    WHERE member_id = OLD.member_id;

    IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = OLD.member_id) THEN
        UPDATE loan_summary
        SET total_loan = v_total_loan,
            total_paid = v_total_paid
        WHERE member_id = OLD.member_id;
    ELSE
        INSERT INTO loan_summary (member_id, total_loan, total_paid)
        VALUES (OLD.member_id, v_total_loan, v_total_paid);
    END IF;

END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_loans_after_insert` AFTER INSERT ON `loans` FOR EACH ROW BEGIN
    DECLARE v_total_loan DECIMAL(12,2) DEFAULT 0;
    DECLARE v_total_paid DECIMAL(12,2) DEFAULT 0;

    -- Recalculate totals for NEW.member_id
    SELECT IFNULL(SUM(total_amount),0), IFNULL(SUM(payment),0)
    INTO v_total_loan, v_total_paid
    FROM loans
    WHERE member_id = NEW.member_id;

    IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = NEW.member_id) THEN
        UPDATE loan_summary
        SET total_loan = v_total_loan,
            total_paid = v_total_paid
        WHERE member_id = NEW.member_id;
    ELSE
        INSERT INTO loan_summary (member_id, total_loan, total_paid)
        VALUES (NEW.member_id, v_total_loan, v_total_paid);
    END IF;

    -- Optional: remove summary if totals are zero
    -- IF v_total_loan = 0 AND v_total_paid = 0 THEN
    --     DELETE FROM loan_summary WHERE member_id = NEW.member_id;
    -- END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_loans_after_update` AFTER UPDATE ON `loans` FOR EACH ROW BEGIN
    DECLARE v_total_loan DECIMAL(12,2) DEFAULT 0;
    DECLARE v_total_paid DECIMAL(12,2) DEFAULT 0;

    -- Recalculate for NEW.member_id (current owner)
    SELECT IFNULL(SUM(total_amount),0), IFNULL(SUM(payment),0)
    INTO v_total_loan, v_total_paid
    FROM loans
    WHERE member_id = NEW.member_id;

    IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = NEW.member_id) THEN
        UPDATE loan_summary
        SET total_loan = v_total_loan,
            total_paid = v_total_paid
        WHERE member_id = NEW.member_id;
    ELSE
        INSERT INTO loan_summary (member_id, total_loan, total_paid)
        VALUES (NEW.member_id, v_total_loan, v_total_paid);
    END IF;

    -- If the member_id changed, recalc for OLD.member_id too
    IF OLD.member_id <> NEW.member_id THEN
        SELECT IFNULL(SUM(total_amount),0), IFNULL(SUM(payment),0)
        INTO v_total_loan, v_total_paid
        FROM loans
        WHERE member_id = OLD.member_id;

        IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = OLD.member_id) THEN
            UPDATE loan_summary
            SET total_loan = v_total_loan,
                total_paid = v_total_paid
            WHERE member_id = OLD.member_id;
        ELSE
            INSERT INTO loan_summary (member_id, total_loan, total_paid)
            VALUES (OLD.member_id, v_total_loan, v_total_paid);
        END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_update_defaulted_status` BEFORE UPDATE ON `loans` FOR EACH ROW BEGIN
    IF NEW.due_date < CURDATE()
       AND NEW.status NOT IN ('cleared','defaulted') THEN
        SET NEW.status = 'defaulted';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_update_loan_summary` AFTER INSERT ON `loans` FOR EACH ROW BEGIN
    DECLARE v_total_loan DECIMAL(12,2);
    DECLARE v_total_paid DECIMAL(12,2);

    -- Calculate totals fresh from loans table
    SELECT 
        IFNULL(SUM(total_amount), 0),
        IFNULL(SUM(payment), 0)
    INTO v_total_loan, v_total_paid
    FROM loans
    WHERE member_id = NEW.member_id;

    -- If the member already exists in loan_summary, update it
    IF EXISTS (SELECT 1 FROM loan_summary WHERE member_id = NEW.member_id) THEN
        UPDATE loan_summary
        SET 
            total_loan = v_total_loan,
            total_paid = v_total_paid
        WHERE member_id = NEW.member_id;
    ELSE
        -- If it's a new member, insert into loan_summary
        INSERT INTO loan_summary (member_id, total_loan, total_paid)
        VALUES (
            NEW.member_id,
            v_total_loan,
            v_total_paid
        );
    END IF;
END
$$
DELIMITER ;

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
(1, 2200.00, 0.00),
(2, 34100.00, 33000.00);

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
(1, '39793808', 'douglas', 'Mwangi', 'Njuguna', '0768466612', 'daggie841@gmail.com', '2025-08-24', 'active', '$2y$10$KptZ5.7XOMSj.1skx/cCS.RnCcsNFBn4kOQENGw0kEE/oSA2EM4PG'),
(2, '39793807', 'kimani', 'kimami', 'ndichu', '0763737373', 'tomdaggie1@gmail.com', '2025-08-25', 'active', '$2y$10$ZsfhwKKeY/T7Y5XeI8m2vepmpEtQ71A5S/qhSrhrkS26nFrBoz7Fq');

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
(1, 100000.00, 10.00, 0.00, 0.00),
(2, 100000.00, 2820.00, 36200.00, 0.00);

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
-- Indexes for dumped tables
--

--
-- Indexes for table `contributions`
--
ALTER TABLE `contributions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contributions_member` (`member_id`),
  ADD KEY `fine_id` (`fine_id`),
  ADD KEY `fk_contribution_loan` (`loan_id`);

--
-- Indexes for table `fines`
--
ALTER TABLE `fines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loan_id` (`loan_id`),
  ADD KEY `fk_fines_summary` (`member_id`);

--
-- Indexes for table `fine_summary`
--
ALTER TABLE `fine_summary`
  ADD PRIMARY KEY (`summary_id`),
  ADD UNIQUE KEY `member_id` (`member_id`),
  ADD UNIQUE KEY `unique_member` (`member_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=240;

--
-- AUTO_INCREMENT for table `fines`
--
ALTER TABLE `fines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `fine_summary`
--
ALTER TABLE `fine_summary`
  MODIFY `summary_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `member_notifications`
--
ALTER TABLE `member_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `contributions`
--
ALTER TABLE `contributions`
  ADD CONSTRAINT `contributions_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`),
  ADD CONSTRAINT `fk_contribution_fine` FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_contribution_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fines`
--
ALTER TABLE `fines`
  ADD CONSTRAINT `fines_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fines_ibfk_2` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_fines_summary` FOREIGN KEY (`member_id`) REFERENCES `fine_summary` (`member_id`) ON DELETE CASCADE ON UPDATE CASCADE;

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

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `evn_mark_loans_defaulted` ON SCHEDULE EVERY 1 DAY STARTS '2025-09-11 16:47:41' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
  UPDATE loans
  SET status = 'defaulted'
  WHERE due_date < CURDATE()
    AND status NOT IN ('paid','defaulted');
END$$

CREATE DEFINER=`root`@`localhost` EVENT `evn_compound_fines_daily` ON SCHEDULE EVERY 1 DAY STARTS '2025-09-12 00:00:00' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    UPDATE fines f
    INNER JOIN loans l ON f.loan_id = l.id
    SET 
        f.fine_amount = ROUND(f.fine_amount + ((l.total_amount + f.balance) * 0.05), 2),
        f.balance     = ROUND(f.fine_amount - f.paid_amount, 2),
        f.fine_date   = CURDATE(),
        f.reason      = 'Compounded fine',
        f.status      = CASE 
                          WHEN (f.fine_amount - f.paid_amount) <= 0 THEN 'paid'
                          ELSE 'unpaid'
                        END,
        l.total_amount = ROUND(l.total_amount + ((l.total_amount + f.balance) * 0.05), 2)
    WHERE l.status = 'defaulted';
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
