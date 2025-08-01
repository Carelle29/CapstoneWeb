-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 01, 2025 at 10:41 AM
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
-- Database: `cleartrackk_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'general',
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `purpose` text NOT NULL,
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `client_id`, `project_id`, `type`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(3, 2, NULL, 'maintenance', '2025-07-30', '15:32:27', 'working', 'scheduled', NULL, '2025-07-30 07:32:33', '2025-07-30 07:32:33'),
(4, 2, NULL, 'installation', '2025-07-30', '15:32:40', 'helo', 'scheduled', NULL, '2025-07-30 07:32:44', '2025-07-30 07:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `client_id`, `rating`, `comment`, `created_at`) VALUES
(0, 2, 5, 'Excellent service! Very professional and high-quality work. Highly recommended!', '2025-05-07 02:28:40'),
(0, 2, 4, 'Great job overall. The installation was smooth and the team was very courteous.', '2025-06-06 02:28:40'),
(0, 2, 5, 'Outstanding quality! The windows look amazing and the workmanship is top-notch.', '2025-05-09 02:28:40'),
(0, 2, 3, 'Good service but took a bit longer than expected. Final result is satisfactory.', '2025-06-02 02:28:40'),
(0, 2, 4, 'Professional team and good communication throughout the project.', '2025-05-15 02:28:40'),
(0, 2, 5, 'Perfect! Everything was done exactly as promised. Will definitely use again.', '2025-07-19 02:28:40'),
(0, 2, 2, 'Service was okay but had some issues with timing and communication.', '2025-06-09 02:28:40'),
(0, 2, 4, 'Very happy with the results. Good value for money and reliable service.', '2025-06-11 02:28:40');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `size` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `category` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `item_name`, `description`, `quantity`, `size`, `price`, `category`, `created_at`, `updated_at`) VALUES
(6, 'Plain Window Series', 'The Plain Window Series features a sleek, modern design ideal for residential and commercial use. Its minimalist frame maximizes natural light and provides clear views. Key Features: Durable Accessories, Strong Aluminum Profile AMK68-04, Flexible Configuration. Ideal for living rooms, offices, hotels, and high-rise buildings.', 50, 'Standard', 10499.00, 'Windows', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(7, 'Non-Broken Bridge Window Series', 'The Non-Broken Bridge Window Series offers superior insulation and energy efficiency. Its thermal break technology prevents heat transfer, making it perfect for modern eco-friendly buildings. Key Features: Thermal Break Structure, Enhanced Sealing, Robust Construction. Recommended for homes and offices seeking comfort and energy savings.', 30, 'Standard', 11199.00, 'Windows', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(8, 'Intelligent Electric Lifting Window Series', 'The Intelligent Electric Lifting Window Series brings automation to your space. Effortlessly open or close windows with a remote or smart control, ideal for hard-to-reach areas. Key Features: Motorized Operation, Safety Sensors, Modern Design. Perfect for smart homes, offices, and commercial spaces.', 20, 'Standard', 9499.00, 'Windows', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(9, 'Non-Broken Bridge Window Screen Integrated Series', 'The Non-Broken Bridge Window Screen Integrated Series combines energy efficiency with insect protection. The integrated screen design keeps bugs out while maintaining insulation. Key Features: Integrated Screen, Thermal Break, User-Friendly. Great for bedrooms, kitchens, and any area needing fresh air without pests.', 25, 'Standard', 14999.00, 'Windows', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(10, 'Sliding Door', 'Premium quality sliding doors designed for durability and style. Perfect for modern homes and offices with space-saving design and smooth operation.', 40, 'Standard', 15499.00, 'Doors', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(11, 'Hinged Door', 'Traditional hinged doors with premium construction and reliable hardware. Suitable for both residential and commercial applications with classic design.', 35, 'Standard', 13299.00, 'Doors', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(12, 'Bi-fold Door', 'Space-efficient bi-fold doors that provide wide opening access while conserving space. Ideal for closets, room dividers, and patio access.', 25, 'Standard', 18999.00, 'Doors', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(13, 'French Door', 'Elegant French doors that add sophistication and natural light to any space. Premium glass panels with decorative grilles and quality hardware.', 20, 'Standard', 22499.00, 'Doors', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(14, 'Fixed Partition', 'High-quality aluminum partitions perfect for office spaces. Fixed installation provides permanent space division with professional appearance.', 60, 'Standard', 8499.00, 'Aluminum Partitions', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(15, 'Movable Partition', 'Flexible movable aluminum partitions for dynamic space management. Easy to relocate and reconfigure as needs change.', 45, 'Standard', 12799.00, 'Aluminum Partitions', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(16, 'Folding Partition', 'Space-saving folding partitions that can be compactly stored when not needed. Perfect for conference rooms and multipurpose areas.', 30, 'Standard', 16299.00, 'Aluminum Partitions', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(17, 'Sliding Partition', 'Smooth-operating sliding partitions for efficient space division. Track-mounted system for easy operation and reliable performance.', 35, 'Standard', 14999.00, 'Aluminum Partitions', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(18, 'Tempered Glass Railing', 'Premium tempered glass railings designed for safety and elegance. Highly durable and shatter-resistant for residential and commercial use.', 40, 'Standard', 6499.00, 'Glass Railings', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(19, 'Laminated Glass Railing', 'Laminated glass railings with enhanced security features. Multiple glass layers provide extra strength and safety for high-traffic areas.', 35, 'Standard', 7899.00, 'Glass Railings', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(20, 'Frosted Glass Railing', 'Stylish frosted glass railings that provide privacy while maintaining an open feel. Perfect for balconies and terraces.', 30, 'Standard', 8299.00, 'Glass Railings', '2025-07-30 08:01:49', '2025-07-30 08:01:49'),
(21, 'Curved Glass Railing', 'Sophisticated curved glass railings for unique architectural designs. Custom-shaped glass panels for premium installations.', 15, 'Standard', 11999.00, 'Glass Railings', '2025-07-30 08:01:49', '2025-07-30 08:01:49');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempt_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `ip`, `attempt_time`) VALUES
(1, '192.168.197.233', '2025-07-30 14:30:10'),
(2, '192.168.197.233', '2025-07-30 14:44:29'),
(3, '192.168.198.41', '2025-07-30 14:51:40'),
(4, '192.168.197.233', '2025-07-30 14:57:52'),
(5, '192.168.197.233', '2025-07-30 14:58:32'),
(6, '192.168.197.233', '2025-07-30 14:59:18'),
(7, '192.168.197.233', '2025-07-30 15:05:27'),
(8, '192.168.197.233', '2025-07-30 15:15:14'),
(9, '192.168.197.233', '2025-07-30 15:26:30'),
(10, '192.168.197.233', '2025-07-30 15:32:19'),
(11, '192.168.197.233', '2025-07-30 15:51:22'),
(12, '192.168.197.233', '2025-07-30 16:04:17'),
(13, '192.168.1.19', '2025-08-01 14:44:15');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `is_unsent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `is_read`, `is_unsent`, `created_at`) VALUES
(1, 2, 1, 'hi', 1, 0, '2025-07-30 07:15:38'),
(2, 2, 1, 'hello', 1, 0, '2025-07-30 07:26:39'),
(3, 1, 2, 'hallow', 0, 0, '2025-08-01 07:53:04'),
(4, 1, 2, 'hi', 0, 0, '2025-08-01 08:03:16'),
(5, 1, 2, 'hi', 0, 0, '2025-08-01 08:06:24'),
(6, 1, 2, 'hi', 0, 0, '2025-08-01 08:06:38');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `reference_id`, `is_read`, `created_at`) VALUES
(1, 2, 'maintenance', 'Your Maintenance appointment has been scheduled for 2025-07-30 at 15:32:27. Thank you for choosing our service!', 3, 0, '2025-07-30 07:32:33'),
(2, 2, 'installation', 'Your Installation appointment has been scheduled for 2025-07-30 at 15:32:40. Thank you for choosing our service!', 4, 0, '2025-07-30 07:32:44'),
(3, 2, 'orderUpdate', 'Thank you for your order! Your order #2 has been successfully placed and is now being processed. You will receive updates as your order progresses.', 2, 0, '2025-07-30 07:51:41'),
(4, 2, 'orderUpdate', 'Thank you for your order! Your order #3 has been successfully placed and is now being processed. You will receive updates as your order progresses.', 3, 0, '2025-08-01 06:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `status` enum('pending','approved','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `client_id`, `project_id`, `status`, `total_amount`, `created_at`, `updated_at`) VALUES
(2, 2, NULL, 'pending', 11349.00, '2025-07-30 07:51:41', '2025-07-30 07:51:41'),
(3, 2, NULL, 'pending', 11349.00, '2025-08-01 06:44:43', '2025-08-01 06:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `inventory_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `inventory_id`, `quantity`, `unit_price`, `total_price`, `created_at`) VALUES
(1, 2, 3, 1, 11199.00, 11199.00, '2025-07-30 07:51:41'),
(2, 3, 3, 1, 11199.00, 11199.00, '2025-08-01 06:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `order_progress`
--

CREATE TABLE `order_progress` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_progress`
--

INSERT INTO `order_progress` (`id`, `order_id`, `status`, `description`, `updated_at`) VALUES
(1, 2, 'Order Placed', NULL, '2025-07-30 15:51:41'),
(2, 3, 'Order Placed', NULL, '2025-08-01 14:44:43');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','approved','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_updates`
--

CREATE TABLE `project_updates` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `update_text` text NOT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `id` int(11) NOT NULL,
  `inventory_id` int(11) NOT NULL,
  `adjustment_type` enum('addition','deduction') NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `adjusted_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','client') NOT NULL DEFAULT 'client',
  `is_active` tinyint(1) DEFAULT 1,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verification_token` varchar(64) DEFAULT NULL,
  `otp` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `email_notifications` tinyint(1) DEFAULT 1,
  `sms_notifications` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `is_active`, `is_verified`, `verification_token`, `otp`, `otp_expiry`, `email_notifications`, `sms_notifications`, `created_at`, `updated_at`) VALUES
(1, 'admin@cleartrack.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', NULL, NULL, 'admin', 1, 1, NULL, NULL, NULL, 1, 0, '2025-07-29 23:44:55', '2025-07-29 23:44:55'),
(2, 'johnadrian.perce@gmail.com', '$2a$12$UJ/OkfVePiAbMxYL1tUwTObZGceH.n0rYdtIeW5LApqfGeYLd3cv6', 'xKobenii', '09919876545', 'Lipa City, Batangas', 'client', 1, 1, '', NULL, NULL, 1, 0, '2025-07-30 05:57:35', '2025-07-30 06:03:58');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expiry` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `inventory_id` (`inventory_id`);

--
-- Indexes for table `order_progress`
--
ALTER TABLE `order_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `project_updates`
--
ALTER TABLE `project_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_progress`
--
ALTER TABLE `order_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
