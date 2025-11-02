-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 28, 2025 at 04:37 PM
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
-- Database: `librarymanagement`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Admin User', 'admin@library.com', '$2y$10$T7NB5D.VQISoTQvB7fjrE.9u3d2o0ld22iddAoaW7xfMmVJvVKMVO', '2025-07-27 16:02:32');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `isbn` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `publisher` varchar(255) NOT NULL,
  `publication_year` int(11) NOT NULL,
  `copies` int(255) NOT NULL,
  `available_copies` int(11) NOT NULL,
  `description` text NOT NULL,
  `cover_image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `isbn`, `category`, `publisher`, `publication_year`, `copies`, `available_copies`, `description`, `cover_image`, `created_at`, `updated_at`) VALUES
(5, 'In Search of Lost Time', 'Marcel Proust', 'sweeping exploration of memory, love, art, and the passage of time', 'Love life', 'Marcel Proust', 1999, 1, 1, 'The narrative is notable for its lengthy and intricate involuntary memory episodes, the most famous being the \"madeleine episode\". It explores the themes of time, space and memory, but also raises questions about the nature of art and literature, and the complex relationships between love, sexuality, and possession.', 'book_6887818a6c1d1.jpeg', '2025-07-28 13:56:26', '2025-07-28 13:56:26'),
(6, 'The Great Gatsby', 'F. Scott Fitzgerald', '9783257691078', 'Fiction', 'F. Scott Fitzgerald', 1925, 1, 1, 'Set in the summer of 1922, the novel follows the life of a young and mysterious millionaire, his extravagant lifestyle in Long Island, and his obsessive love for a beautiful former debutante. As the story unfolds, the millionaire\'s dark secrets and the corrupt reality of the American dream during the Jazz Age are revealed. The narrative is a critique of the hedonistic excess and moral decay of the era, ultimately leading to tragic consequences.', 'book_68878225d68aa.jpeg', '2025-07-28 13:59:01', '2025-07-28 13:59:01'),
(7, 'War and Peace', 'Leo Tolstoy', '83257691078', 'Fiction', '- Guerra E Paz', 1869, 10, 9, 'Set in the backdrop of the Napoleonic era, the novel presents a panorama of Russian society and its descent into the chaos of war. It follows the interconnected lives of five aristocratic families, their struggles, romances, and personal journeys through the tumultuous period of history. The narrative explores themes of love, war, and the meaning of life, as it weaves together historical events with the personal stories of its characters.', 'book_688782929a46e.jpeg', '2025-07-28 14:00:50', '2025-07-28 14:00:50');

-- --------------------------------------------------------

--
-- Table structure for table `book_issues`
--

CREATE TABLE `book_issues` (
  `id` int(11) NOT NULL,
  `book_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `fine` decimal(10,2) DEFAULT 0.00,
  `status` enum('issued','returned','overdue') DEFAULT 'issued',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `book_loans`
--

CREATE TABLE `book_loans` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `book_loans`
--

INSERT INTO `book_loans` (`id`, `book_id`, `member_id`, `borrow_date`, `due_date`, `return_date`, `created_at`) VALUES
(1, 7, 4, '2025-07-28', '2025-08-11', NULL, '2025-07-28 14:06:36');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(2, 'Non-Fiction', 'Biographies, history, and factual books', '2025-07-27 02:35:49', '2025-07-27 02:35:49'),
(3, 'Science', 'Scientific research, discoveries, and technology', '2025-07-27 02:35:49', '2025-07-27 02:35:49'),
(4, 'Technology', 'Computer science, programming, and IT books', '2025-07-27 02:35:49', '2025-07-27 02:35:49'),
(5, 'History', 'Historical events, periods, and civilizations', '2025-07-27 02:35:49', '2025-07-27 02:35:49'),
(6, 'Educ', 'Academic textbooks and educational materials', '2025-07-27 02:35:49', '2025-07-27 12:42:51'),
(7, 'Motivation', 'll', '2025-07-27 07:23:08', '2025-07-27 07:35:22');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('super_admin','admin','user') NOT NULL DEFAULT 'user',
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `member_id` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `name`, `email`, `phone`, `address`, `role`, `password`, `status`, `member_id`, `created_at`) VALUES
(2, 'nikal@gmail.com', 'nikal@gmail.com', '981515222', 'sssssssssssssss', 'user', '$2y$10$WDmR5AVbZ3hQKJ.f74Jf8.3hzcS.87nbAbQJZBh4bTMDBpNvELCBW', 'active', 'LIB-2025-5425', '2025-07-27 15:34:15'),
(3, 'user', 'user1@gmail.com', '9874515521', 'svacsvdbgffrwdcz xvfr', '', '$2y$10$.GMXJqI.QGEZBpZ9lvYMju/hAwOBluLBTuC8xHLFKLJzYl2dz85Ti', 'active', 'LIB-2025-1450', '2025-07-28 09:11:19'),
(4, 'admin', 'admin1@gmail.com', '9811111111', 'sfaesgdhfgwrqfgebfgr', 'admin', '$2y$10$5dCMxzSa4aoOrQu.jGTCbehPT7pipZA35GZjhvikSkqTLRz0PbZi6', 'active', 'LIB-2025-4824', '2025-07-28 09:21:44');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'admin', 'Full access to all system features', '2025-07-28 03:47:50'),
(2, 'user', 'Standard library member with borrowing privileges', '2025-07-28 03:47:50');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`) VALUES
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_email', 'info@library.com'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_name', 'Digital Library Management System'),
(0, 'library_address', 'Welcome to your modern digital library portal!'),
(0, 'library_phone', '+1 (555) 123-4567'),
(0, 'library_email', 'info@library.com'),
(0, 'max_books_per_member', '5'),
(0, 'loan_duration_days', '14'),
(0, 'fine_per_day', '2'),
(0, 'auto_return_enabled', '0'),
(0, 'email_notifications', '0'),
(0, 'library_timezone', 'UTC'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00'),
(0, 'loan_duration_days', '14'),
(0, 'max_books_per_member', '5'),
(0, 'fine_per_day', '2.00');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `book_issues`
--
ALTER TABLE `book_issues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `book_loans`
--
ALTER TABLE `book_loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `book_issues`
--
ALTER TABLE `book_issues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `book_loans`
--
ALTER TABLE `book_loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `book_issues`
--
ALTER TABLE `book_issues`
  ADD CONSTRAINT `book_issues_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_issues_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `book_loans`
--
ALTER TABLE `book_loans`
  ADD CONSTRAINT `book_loans_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_loans_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
