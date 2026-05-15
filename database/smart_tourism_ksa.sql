-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 12, 2026 at 01:04 PM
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
-- Database: `smart_tourism_ksa`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(10) DEFAULT '?',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `city_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `season_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `image_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `name`, `icon`, `created_at`, `city_id`, `category_id`, `season_id`, `description`, `is_deleted`, `image_url`) VALUES
(28, 'رحلات بحرية', NULL, '2026-05-10 16:15:17', 3, NULL, NULL, 'جولات في البحر الاحمر', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00af1570f26_1778429717.webp'),
(29, 'غوص البحر الاحمر', NULL, '2026-05-10 16:17:13', 3, NULL, NULL, 'استكشاف الشعاب المرجانية', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00af8954f1a_1778429833.webp'),
(30, 'رحلات للجزر', NULL, '2026-05-10 16:20:39', 3, NULL, NULL, 'جزر بالقرب من جدة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b057942da_1778430039.webp'),
(31, 'موسم جدة', NULL, '2026-05-10 16:23:05', 3, NULL, NULL, 'حفلات ومهرجانات', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b0e927d41_1778430185.webp'),
(32, 'الحجر (مدائن صالح)', NULL, '2026-05-10 16:26:24', 21, NULL, NULL, 'موقع أثري عالمي.', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b1afe3079_1778430383.webp'),
(33, 'مناطيد هوائية', NULL, '2026-05-10 16:28:16', 21, NULL, NULL, 'رحلات جوية فوق الصحراء', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b22040747_1778430496.webp'),
(34, 'سفاري', NULL, '2026-05-10 16:29:53', 21, NULL, NULL, 'جولات صحراوية بسيارات الدفع الرباعي', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b2816de0c_1778430593.webp'),
(35, 'مراقبة النجوم', NULL, '2026-05-10 16:31:41', 21, NULL, NULL, 'سماء صافية وتجربة ليلية', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b2ed627e6_1778430701.webp'),
(36, 'تلفريك أبها', NULL, '2026-05-10 16:33:51', 11, NULL, NULL, 'رحلة جبلية بإطلالات', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b36f1df5e_1778430831.webp'),
(37, 'هايكنج', NULL, '2026-05-10 16:35:35', 11, NULL, NULL, 'مسارات مشي جبلية', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b3d70ef85_1778430935.webp'),
(38, 'ممشى الجاكارندا', NULL, '2026-05-10 16:37:37', 11, NULL, NULL, 'منطقة مشي بين الأشجار المزهرة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b4510f624_1778431057.webp'),
(39, 'العمرة', NULL, '2026-05-10 16:39:08', 4, NULL, NULL, 'زيارة وأداء مناسك العمرة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b4abd33b2_1778431147.webp'),
(40, 'الطواف', NULL, '2026-05-10 16:40:54', 4, NULL, NULL, 'حول الكعبة المشرفة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b51617fd4_1778431254.webp'),
(41, 'زيارة غار حراء', NULL, '2026-05-10 16:42:45', 4, NULL, NULL, 'مكان نزول الوحي', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b585a12a1_1778431365.webp'),
(42, 'بوليفارد وورلد', NULL, '2026-05-10 16:45:56', 1, NULL, NULL, 'تجارب عالمية ترفيهية', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b643e2aa5_1778431555.webp'),
(43, 'القدية', NULL, '2026-05-10 16:48:58', 1, NULL, NULL, 'مدينة ترفيهية ضخمة تضم منتزه six flags\r\nومناطق العاب ومغامرات', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b6fa52899_1778431738.webp'),
(44, 'موسم الرياض', NULL, '2026-05-10 16:50:52', 1, NULL, NULL, 'فعاليات ضخمة ومهرجانات', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b76c875fe_1778431852.webp'),
(45, 'غوص', NULL, '2026-05-10 16:53:15', 7, NULL, NULL, 'غوص وسنوركل استكشاف الحياة البحرية', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b7fb6552e_1778431995.webp'),
(46, 'رحلات يخوت', NULL, '2026-05-10 16:54:54', 7, NULL, NULL, 'رحلات يخوت جولات بحرية فاخرة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b85e098cd_1778432094.webp'),
(47, 'مشاهده الغروب', NULL, '2026-05-10 16:56:32', 7, NULL, NULL, 'غروب البحر مشاهد طبيعية مميزة', 0, 'http://localhost/saudi-tourism/uploads/activities/6a00b8bff0b60_1778432191.webp');

-- --------------------------------------------------------

--
-- Table structure for table `activity_city`
--

CREATE TABLE `activity_city` (
  `activity_id` int(11) NOT NULL,
  `city_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `adminID` int(11) NOT NULL,
  `adminName` varchar(100) NOT NULL,
  `adminEmail` varchar(150) NOT NULL,
  `adminPass` varchar(255) NOT NULL,
  `adminBio` text DEFAULT NULL,
  `adminPhoto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`adminID`, `adminName`, `adminEmail`, `adminPass`, `adminBio`, `adminPhoto`) VALUES
(1, 'Admin', 'admin@smarttourism.sa', '$2y$10$KpviIFLIxJBx3x.RYhFmguUPvaIeJI.mgC2oXViPcDSmIbREEH7eG', '', '69ef5042b100d_1777291330.webp');

-- --------------------------------------------------------

--
-- Table structure for table `airports`
--

CREATE TABLE `airports` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `iata_code` varchar(5) DEFAULT NULL,
  `city_id` int(11) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `airports`
--

INSERT INTO `airports` (`id`, `name`, `iata_code`, `city_id`, `latitude`, `longitude`, `created_at`) VALUES
(1, 'King Khalid International Airport', 'RUH', 1, NULL, NULL, '2026-05-04 14:49:14'),
(2, 'King Abdulaziz International Airport', 'JED', 3, NULL, NULL, '2026-05-04 14:49:14'),
(3, 'Prince Mohammed bin Abdulaziz Airport', 'MED', 5, NULL, NULL, '2026-05-04 14:49:14'),
(4, 'Abha Regional Airport', 'AHB', 11, NULL, NULL, '2026-05-04 14:49:14'),
(7, 'AlUla International Airport', 'ULH', 21, NULL, NULL, '2026-05-04 14:49:14'),
(11, 'Red Sea International Airport', 'RSI', 7, NULL, NULL, '2026-05-10 17:06:12'),
(12, 'King Fahd International Airport', 'DMM', 10, NULL, NULL, '2026-05-10 17:08:00'),
(13, 'King Abdulaziz International Airport', 'JED', 4, NULL, NULL, '2026-05-10 17:08:45');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `tourist_id` int(11) NOT NULL,
  `seats` int(11) NOT NULL DEFAULT 1,
  `booking_date` date NOT NULL,
  `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `trip_id`, `tourist_id`, `seats`, `booking_date`, `status`, `created_at`) VALUES
(5, 14, 1, 1, '2026-05-11', 'pending', '2026-05-11 19:32:35'),
(6, 13, 4, 1, '2026-05-11', 'pending', '2026-05-11 20:37:17'),
(7, 15, 5, 1, '2026-05-12', 'pending', '2026-05-12 07:17:52'),
(8, 12, 5, 1, '2026-05-12', 'pending', '2026-05-12 07:18:04'),
(9, 18, 5, 1, '2026-05-12', 'pending', '2026-05-12 09:51:24'),
(10, 17, 5, 1, '2026-05-12', 'pending', '2026-05-12 10:06:08');

-- --------------------------------------------------------

--
-- Table structure for table `bookingtrip`
--

CREATE TABLE `bookingtrip` (
  `bookID` int(11) NOT NULL,
  `tripID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `bookingDate` date DEFAULT NULL,
  `bookingState` varchar(20) DEFAULT 'wait',
  `private_trip_id` int(11) DEFAULT NULL,
  `trip_type` varchar(20) DEFAULT 'group' COMMENT 'group or private'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(7, 'Adventure'),
(1, 'Entertainment'),
(3, 'Heritage'),
(4, 'Marine'),
(2, 'Natural'),
(6, 'Religious'),
(5, 'Shopping');

-- --------------------------------------------------------

--
-- Table structure for table `chat`
--

CREATE TABLE `chat` (
  `chatID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `guideID` int(11) NOT NULL,
  `chatMessage` text NOT NULL,
  `chatDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `userType` varchar(20) DEFAULT 'tourist',
  `chatType` varchar(20) DEFAULT 'Private',
  `isRead` tinyint(1) DEFAULT 0,
  `trip_id` int(11) DEFAULT NULL COMMENT 'Optional trip context for the conversation'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat`
--

INSERT INTO `chat` (`chatID`, `touristID`, `guideID`, `chatMessage`, `chatDate`, `userType`, `chatType`, `isRead`, `trip_id`) VALUES
(1, 1, 1, 'hi', '2026-04-27 11:36:42', 'tourist', 'Private', 1, NULL),
(2, 1, 1, 'hi', '2026-04-27 11:37:06', 'guide', 'Private', 1, NULL),
(3, 1, 1, 'bye', '2026-04-27 11:37:22', 'tourist', 'Private', 1, NULL),
(4, 5, 5, 'hi', '2026-05-12 07:18:29', 'tourist', 'Private', 0, NULL),
(5, 4, 7, 'hi', '2026-05-12 07:52:02', 'guide', 'Private', 0, NULL),
(6, 1, 7, 'hi', '2026-05-12 07:52:10', 'guide', 'Private', 0, NULL),
(7, 5, 7, 'hi', '2026-05-12 07:53:05', 'guide', 'Private', 1, NULL),
(8, 5, 7, 'ho', '2026-05-12 07:53:26', 'tourist', 'Private', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cities`
--

CREATE TABLE `cities` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `region_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cities`
--

INSERT INTO `cities` (`id`, `name`, `region_id`, `description`, `image_url`, `latitude`, `longitude`, `created_at`, `is_deleted`) VALUES
(1, 'Riyadh', 6, 'The vibrant capital of Saudi Arabia, blending ultra-modern skyscrapers with rich cultural heritage.', 'http://localhost/saudi-tourism/uploads/cities/6a00a525db139_1778427173.webp', 24.68770000, 46.72190000, '2026-05-04 14:49:14', 0),
(3, 'Jeddah', 7, 'A modern coastal city on the Red Sea, combining leisure and historical heritage, and considered one of the most important tourist centers in Saudi Arabia for events and festivals.', 'http://localhost/saudi-tourism/uploads/cities/6a00a90d80087_1778428173.webp', 21.54289500, 39.18081700, '2026-05-04 14:49:14', 0),
(4, 'Makkah', 7, 'The holiest city in Islam and spiritual capital of the Muslim world, home to Masjid Al-Haram.', 'http://localhost/saudi-tourism/uploads/cities/6a00a2ae40144_1778426542.webp', 21.38910000, 39.85790000, '2026-05-04 14:49:14', 0),
(5, 'Medina', 7, 'The Prophet\'s city — one of Islam\'s holiest sites featuring Masjid An-Nabawi and rich history.', 'https://images.unsplash.com/photo-1564769625905-50e93615e769?w=800&q=80', 24.52470000, 39.56920000, '2026-05-04 14:49:14', 0),
(7, 'Umluj', 7, 'A tranquil seaside destination resembling the Maldives with its clear waters and white sand.', 'http://localhost/saudi-tourism/uploads/cities/6a0096e56b29f_1778423525.webp', 29.01774800, 40.85156200, '2026-05-04 14:49:14', 0),
(10, 'Al Ahsa', 8, 'A green oasis containing the world&amp;#039;s largest palm trees, combining nature, farms, and heritage.', 'http://localhost/saudi-tourism/uploads/cities/6a00a11462e71_1778426132.webp', 25.24072100, 49.55273400, '2026-05-04 14:49:14', 0),
(11, 'Abha', 9, 'The cool mountain capital of Asir — lush valleys, cable cars and vibrant Asiri folk art.', 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&amp;q=80', 18.21640000, 42.50530000, '2026-05-04 14:49:14', 0),
(21, 'Al-Ula', 9, 'A luxurious historical area in the middle of the desert, featuring cultural monuments and unique tourist experiences.', 'http://localhost/saudi-tourism/uploads/cities/6a00a7c11702b_1778427841.webp', 18.51190800, 47.32470700, '2026-05-09 18:53:04', 0);

-- --------------------------------------------------------

--
-- Table structure for table `city_season`
--

CREATE TABLE `city_season` (
  `city_id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `city_season`
--

INSERT INTO `city_season` (`city_id`, `season_id`) VALUES
(1, 1),
(1, 6),
(3, 2),
(3, 6),
(4, 1),
(4, 2),
(4, 3),
(4, 4),
(4, 6),
(5, 1),
(5, 2),
(5, 3),
(5, 4),
(5, 6),
(7, 2),
(7, 3),
(10, 3),
(10, 6),
(11, 2),
(11, 3),
(21, 1),
(21, 6);

-- --------------------------------------------------------

--
-- Table structure for table `currencies`
--

CREATE TABLE `currencies` (
  `id` int(11) NOT NULL,
  `code` varchar(10) NOT NULL,
  `symbol` varchar(10) NOT NULL,
  `rate` decimal(10,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `currencies`
--

INSERT INTO `currencies` (`id`, `code`, `symbol`, `rate`) VALUES
(1, 'SAR', 'SAR', 1.0000),
(2, 'USD', '$', 0.2667),
(3, 'EUR', '€', 0.2453),
(4, 'EGP', 'EGP', 8.2200);

-- --------------------------------------------------------

--
-- Table structure for table `event`
--

CREATE TABLE `event` (
  `eventID` int(11) NOT NULL,
  `eventTitle` varchar(200) NOT NULL,
  `eventLocation` varchar(200) NOT NULL,
  `eventDesc` text DEFAULT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `ticketPrice` varchar(50) DEFAULT 'Free',
  `openingHours` varchar(100) DEFAULT NULL,
  `eventImage` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_deleted` tinyint(1) DEFAULT 0,
  `city_id` int(11) DEFAULT NULL,
  `season_id` int(11) DEFAULT NULL,
  `featured` tinyint(1) DEFAULT 0 COMMENT 'Show in Special Events browser',
  `image_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`eventID`, `eventTitle`, `eventLocation`, `eventDesc`, `startDate`, `endDate`, `ticketPrice`, `openingHours`, `eventImage`, `created_at`, `is_deleted`, `city_id`, `season_id`, `featured`, `image_url`) VALUES
(1, 'Al Soudah Season', 'Abha', 'Soudah Season is a seasonal tourism and entertainment festival held in the Al Soudah area in the Asir Mountains, Saudi Arabia.\r\n\r\nIt’s known for its cool mountain weather and natural scenery, and it focuses on outdoor experiences and adventure activities. The event usually includes:\r\n\r\nMountain hiking and nature trails\r\nCultural heritage villages and local traditions\r\nAdventure sports and outdoor activities\r\nEntertainment shows and family-friendly events\r\nStunning views from the highest peaks in Saudi Arabia\r\n\r\nIt’s designed to promote eco-tourism and mountain experiences in the southwest region of the country.', '2025-10-15', '2026-02-28', '100 SR', '4:00 PM - 2:00 AM', 'riyadh_season.jpg', '2026-05-04 14:47:50', 0, 11, 2, 1, 'http://localhost/saudi-tourism/uploads/events/6a00c22745105_1778434599.webp'),
(3, 'Winter at Tantora', 'Al-Ula', 'An internationWinter at Tantora is a seasonal cultural festival held in AlUla, Saudi Arabia. It celebrates the winter season with a mix of music concerts, heritage experiences, art installations, and cultural performances.al arts and culture festival set against the stunning desert landscape.', '2025-11-10', '2025-12-15', '150 SR', '9:00 AM - 11:00 PM', '69ef44d3a902c_1777288403.png', '2026-05-04 14:47:50', 0, 21, 1, 0, 'http://localhost/saudi-tourism/uploads/events/6a00c166022de_1778434406.webp'),
(4, 'Riyadh Season', 'Riyadh', 'Riyadh Season is one of the biggest entertainment festivals in the world, held annually in Riyadh, Saudi Arabia.\r\n\r\nIt features a wide variety of large-scale attractions and events, including:\r\n\r\nInternational concerts and live performances\r\nGlobal food festivals and restaurants\r\nThemed entertainment zones and amusement areas\r\nSports events and boxing matches\r\nFashion shows and immersive experiences\r\n\r\nThe festival transforms Riyadh into a global entertainment hub, attracting visitors from all over the world with its mix of modern entertainment, culture, and tourism experiences.', '2025-10-15', '2026-02-28', '100 SR', '4:00 PM - 2:00 AM', NULL, '2026-05-04 14:49:14', 0, 1, 1, 1, 'http://localhost/saudi-tourism/uploads/events/6a00c2fbce5a8_1778434811.webp'),
(15, 'Jeddah Art Promenade', 'Jeddah', 'an artistic experience on the Red Sea that brings together exhibitions and installations in a creative and inspiring atmosphere', '2026-05-01', '2026-05-29', 'Free', 'Open 24 Hours', NULL, '2026-05-10 17:28:47', 0, 3, 2, 1, 'http://localhost/saudi-tourism/uploads/events/6a00c04f9dda3_1778434127.webp'),
(16, 'Hajj', 'Makkah', 'Hajj is one of the most important religious pilgrimages in Islam, held annually in Makkah, Saudi Arabia.\r\n\r\nIt is a mandatory act of worship for Muslims who are physically and financially able to perform it at least once in their lifetime. During Hajj, millions of pilgrims gather to perform a series of sacred rituals, including:\r\n\r\nCircling the Kaaba (Tawaf)\r\nStanding at Mount Arafat (Wuquf)\r\nWalking between Safa and Marwah\r\nRituals symbolizing unity, equality, and devotion to God\r\n\r\nHajj is considered one of the largest annual human gatherings in the world, bringing Muslims from different countries together in a spiritual experience.', '2026-04-30', '2026-05-30', 'Free', 'Open 24 Hours', NULL, '2026-05-10 17:42:18', 0, 4, 1, 1, 'http://localhost/saudi-tourism/uploads/events/6a00c45015df9_1778435152.webp'),
(17, 'Umrah', 'Makkah', 'Umrah is a voluntary Islamic pilgrimage that takes place in Makkah, Saudi Arabia and can be performed at any time of the year.\r\n\r\nUnlike Hajj, Umrah is not obligatory, but it holds great spiritual importance for Muslims. It includes a set of sacred rituals such as:\r\n\r\nPerforming Tawaf around the Kaaba\r\nWalking between Safa and Marwah\r\nShaving or trimming the hair as a sign of renewal\r\n\r\nUmrah is often called the “lesser pilgrimage,” but it is still a deeply spiritual journey that represents purification, devotion, and closeness to God.', '0000-00-00', '0000-00-00', 'Free', '', NULL, '2026-05-10 17:47:10', 0, 4, 1, 1, 'http://localhost/saudi-tourism/uploads/events/6a00c49e0d576_1778435230.webp');

-- --------------------------------------------------------

--
-- Table structure for table `grouptrip`
--

CREATE TABLE `grouptrip` (
  `tripID` int(11) NOT NULL,
  `guideID` int(11) NOT NULL,
  `tripTitle` varchar(200) NOT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `tripDesc` text DEFAULT NULL,
  `tripCapacity` int(11) DEFAULT 10,
  `tripStatus` varchar(20) DEFAULT 'wait',
  `tripImage` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `city_id` int(11) DEFAULT NULL,
  `duration_days` int(11) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grouptrip`
--

INSERT INTO `grouptrip` (`tripID`, `guideID`, `tripTitle`, `startDate`, `endDate`, `tripDesc`, `tripCapacity`, `tripStatus`, `tripImage`, `is_deleted`, `city_id`, `duration_days`, `category`, `price`) VALUES
(1, 1, 'Riyadh Heritage Tour', '2025-12-20', '2025-12-25', 'Explore the historic sites of Riyadh including Masmak Fortress and Al-Diriyah.', 15, 'active', 'riyadh_tour.jpg', 0, NULL, NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `hotels`
--

CREATE TABLE `hotels` (
  `id` int(11) NOT NULL,
  `city_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `stars` tinyint(4) NOT NULL DEFAULT 3,
  `price_sar` int(11) NOT NULL DEFAULT 300,
  `rating` decimal(3,1) DEFAULT 4.0,
  `reviews` int(11) DEFAULT 100,
  `address` varchar(300) DEFAULT '',
  `image_url` varchar(500) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hotels`
--

INSERT INTO `hotels` (`id`, `city_id`, `name`, `stars`, `price_sar`, `rating`, `reviews`, `address`, `image_url`, `is_deleted`, `created_at`) VALUES
(1, 1, 'Four Seasons Hotel Riyadh', 5, 1200, 4.8, 2150, 'Kingdom Centre, Riyadh', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600', 0, '2026-05-12 09:47:08'),
(2, 1, 'Hilton Riyadh Hotel & Residences', 5, 950, 4.7, 1830, 'Al Urubah Road, Riyadh', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600', 0, '2026-05-12 09:47:08'),
(3, 1, 'Marriott Hotel Riyadh', 4, 650, 4.5, 980, 'King Fahd Road, Riyadh', 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600', 0, '2026-05-12 09:47:08'),
(4, 1, 'Holiday Inn Riyadh', 3, 320, 4.1, 640, 'Olaya Street, Riyadh', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600', 0, '2026-05-12 09:47:08'),
(5, 3, 'Rosewood Jeddah', 5, 1400, 4.9, 1750, 'Corniche Road, Jeddah', 'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600', 0, '2026-05-12 09:47:08'),
(6, 3, 'Hyatt Regency Jeddah', 5, 1100, 4.7, 1420, 'Al-Corniche, Jeddah', 'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600', 0, '2026-05-12 09:47:08'),
(7, 3, 'Movenpick Hotel Jeddah', 4, 750, 4.5, 890, 'Al Andalus, Jeddah', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600', 0, '2026-05-12 09:47:08'),
(8, 3, 'Holiday Inn Jeddah', 3, 350, 4.0, 510, 'Palestine Street, Jeddah', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600', 0, '2026-05-12 09:47:08'),
(9, 4, 'InterContinental Makkah', 5, 1800, 4.8, 3200, 'Adjacent Grand Mosque, Makkah', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600', 0, '2026-05-12 09:47:08'),
(10, 4, 'Swissotel Al Maqam', 5, 2200, 4.9, 4100, 'Abraj Al-Bait, Makkah', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600', 0, '2026-05-12 09:47:08'),
(11, 4, 'Hilton Makkah Convention Hotel', 4, 1100, 4.6, 2800, 'Ibrahim Al Khalil, Makkah', 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600', 0, '2026-05-12 09:47:08'),
(12, 5, 'Oberoi Madina', 5, 1600, 4.9, 2900, 'Near Prophet Mosque, Medina', 'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600', 0, '2026-05-12 09:47:08'),
(13, 5, 'Anwar Al Madinah Movenpick', 5, 1400, 4.8, 2400, 'Prophet Mosque District', 'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600', 0, '2026-05-12 09:47:08'),
(14, 5, 'Hilton Medina', 4, 900, 4.5, 1600, 'Ibrahim Al Khalil, Medina', 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600', 0, '2026-05-12 09:47:08'),
(15, 7, 'Umluj Beach Resort', 4, 850, 4.6, 420, 'North Beach, Umluj', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600', 0, '2026-05-12 09:47:08'),
(16, 7, 'Red Sea Garden Hotel', 3, 480, 4.2, 280, 'Town Centre, Umluj', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600', 0, '2026-05-12 09:47:08'),
(17, 10, 'Al Ahsa InterContinental', 5, 980, 4.6, 760, 'Al Hofuf, Al Ahsa', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600', 0, '2026-05-12 09:47:08'),
(18, 10, 'Heritage Oasis Hotel', 4, 550, 4.3, 430, 'Al Mubarraz, Al Ahsa', 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600', 0, '2026-05-12 09:47:08'),
(19, 11, 'Abha Palace Hotel', 5, 900, 4.7, 880, 'King Faisal Road, Abha', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600', 0, '2026-05-12 09:47:08'),
(20, 11, 'Aseer View Hotel', 4, 650, 4.5, 620, 'Al Arous, Abha', 'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600', 0, '2026-05-12 09:47:08'),
(21, 11, 'Green Mountain Resort', 3, 420, 4.1, 310, 'Green Mountain Area, Abha', 'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600', 0, '2026-05-12 09:47:08'),
(22, 21, 'Banyan Tree AlUla', 5, 2800, 4.9, 690, 'AlUla Heritage District', 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600', 0, '2026-05-12 09:47:08'),
(23, 21, 'Shaden Resort AlUla', 4, 1200, 4.7, 520, 'Old Town AlUla', 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600', 0, '2026-05-12 09:47:08'),
(24, 21, 'AlUla Moon Hotel', 3, 580, 4.3, 310, 'Downtown AlUla', 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600', 0, '2026-05-12 09:47:08');

-- --------------------------------------------------------

--
-- Table structure for table `hotels_cache`
--

CREATE TABLE `hotels_cache` (
  `id` int(11) NOT NULL,
  `city_id` int(11) NOT NULL,
  `type` enum('hotel','restaurant') NOT NULL DEFAULT 'hotel',
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data`)),
  `cached_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hotels_cache`
--

INSERT INTO `hotels_cache` (`id`, `city_id`, `type`, `data`, `cached_at`) VALUES
(1, 6, 'hotel', '[{\"id\":1,\"name\":\"Yanbu Grand Palace Hotel\",\"stars\":5,\"price_sar\":1036,\"rating\":4.8,\"reviews\":1100,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Spa\",\"Restaurant\",\"Parking\"],\"address\":\"King Fahd Road, Yanbu\"},{\"id\":2,\"name\":\"Yanbu Luxury Collection\",\"stars\":5,\"price_sar\":1103,\"rating\":4.3,\"reviews\":1994,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Restaurant\",\"Business Centre\",\"Room Service\",\"Concierge\"],\"address\":\"King Fahd Road, Yanbu\"},{\"id\":3,\"name\":\"Yanbu Marriott Hotel\",\"stars\":4,\"price_sar\":691,\"rating\":3.9,\"reviews\":271,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Parking\",\"Room Service\"],\"address\":\"King Fahd Road, Yanbu\"},{\"id\":4,\"name\":\"Yanbu Hilton Garden Inn\",\"stars\":4,\"price_sar\":430,\"rating\":4.3,\"reviews\":961,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Pool\",\"Restaurant\",\"Parking\",\"Room Service\"],\"address\":\"King Fahd Road, Yanbu\"},{\"id\":5,\"name\":\"Yanbu Holiday Inn Express\",\"stars\":3,\"price_sar\":402,\"rating\":3.7,\"reviews\":2137,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Gym\",\"Restaurant\",\"Room Service\",\"Concierge\"],\"address\":\"King Fahd Road, Yanbu\"},{\"id\":6,\"name\":\"Yanbu City Centre Hotel\",\"stars\":3,\"price_sar\":304,\"rating\":3.5,\"reviews\":1843,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Pool\",\"Restaurant\",\"Parking\",\"Business Centre\"],\"address\":\"King Fahd Road, Yanbu\"}]', '2026-05-08 14:34:14'),
(2, 6, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":1274,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":2373,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":1017,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":404,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":1918,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":2582,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Yanbu\"}]', '2026-05-08 14:34:14'),
(3, 11, 'hotel', '[{\"id\":1,\"name\":\"Abha Grand Palace Hotel\",\"stars\":5,\"price_sar\":1274,\"rating\":3.6,\"reviews\":838,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Restaurant\",\"Parking\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, Abha\"},{\"id\":2,\"name\":\"Abha Luxury Collection\",\"stars\":5,\"price_sar\":993,\"rating\":4.9,\"reviews\":461,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Spa\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Abha\"},{\"id\":3,\"name\":\"Abha Marriott Hotel\",\"stars\":4,\"price_sar\":733,\"rating\":4.1,\"reviews\":817,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Pool\",\"Spa\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, Abha\"},{\"id\":4,\"name\":\"Abha Hilton Garden Inn\",\"stars\":4,\"price_sar\":445,\"rating\":4.2,\"reviews\":578,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Spa\",\"Parking\",\"Room Service\"],\"address\":\"King Fahd Road, Abha\"},{\"id\":5,\"name\":\"Abha Holiday Inn Express\",\"stars\":3,\"price_sar\":274,\"rating\":3.9,\"reviews\":2051,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Spa\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, Abha\"},{\"id\":6,\"name\":\"Abha City Centre Hotel\",\"stars\":3,\"price_sar\":284,\"rating\":3.8,\"reviews\":1644,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, Abha\"}]', '2026-05-11 20:03:09'),
(4, 11, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":2447,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":2010,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":2253,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":1051,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2594,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":837,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Abha\"}]', '2026-05-11 20:03:09'),
(5, 3, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":2875,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":2821,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":1785,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":118,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2731,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":2887,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Jeddah\"}]', '2026-05-12 09:51:48'),
(6, 3, 'hotel', '[{\"id\":1,\"name\":\"Jeddah Grand Palace Hotel\",\"stars\":5,\"price_sar\":1203,\"rating\":4.1,\"reviews\":1106,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Concierge\"],\"address\":\"King Fahd Road, Jeddah\"},{\"id\":2,\"name\":\"Jeddah Luxury Collection\",\"stars\":5,\"price_sar\":746,\"rating\":4,\"reviews\":1711,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Business Centre\"],\"address\":\"King Fahd Road, Jeddah\"},{\"id\":3,\"name\":\"Jeddah Marriott Hotel\",\"stars\":4,\"price_sar\":647,\"rating\":4.3,\"reviews\":286,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Jeddah\"},{\"id\":4,\"name\":\"Jeddah Hilton Garden Inn\",\"stars\":4,\"price_sar\":620,\"rating\":4.3,\"reviews\":1280,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Restaurant\",\"Room Service\",\"Concierge\"],\"address\":\"King Fahd Road, Jeddah\"},{\"id\":5,\"name\":\"Jeddah Holiday Inn Express\",\"stars\":3,\"price_sar\":334,\"rating\":3.7,\"reviews\":753,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Airport Shuttle\",\"Room Service\"],\"address\":\"King Fahd Road, Jeddah\"},{\"id\":6,\"name\":\"Jeddah City Centre Hotel\",\"stars\":3,\"price_sar\":266,\"rating\":4.4,\"reviews\":1812,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Jeddah\"}]', '2026-05-12 09:51:48'),
(7, 12, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":203,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":2895,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":618,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":2479,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2160,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":1557,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Taif\"}]', '2026-05-04 15:32:51'),
(8, 12, 'hotel', '[{\"id\":1,\"name\":\"Taif Grand Palace Hotel\",\"stars\":5,\"price_sar\":1224,\"rating\":3.7,\"reviews\":985,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Restaurant\"],\"address\":\"King Fahd Road, Taif\"},{\"id\":2,\"name\":\"Taif Luxury Collection\",\"stars\":5,\"price_sar\":1088,\"rating\":4.6,\"reviews\":1997,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Restaurant\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, Taif\"},{\"id\":3,\"name\":\"Taif Marriott Hotel\",\"stars\":4,\"price_sar\":556,\"rating\":3.7,\"reviews\":1156,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Business Centre\"],\"address\":\"King Fahd Road, Taif\"},{\"id\":4,\"name\":\"Taif Hilton Garden Inn\",\"stars\":4,\"price_sar\":548,\"rating\":3.9,\"reviews\":1040,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Spa\",\"Business Centre\"],\"address\":\"King Fahd Road, Taif\"},{\"id\":5,\"name\":\"Taif Holiday Inn Express\",\"stars\":3,\"price_sar\":326,\"rating\":4.2,\"reviews\":1202,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Gym\",\"Airport Shuttle\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, Taif\"},{\"id\":6,\"name\":\"Taif City Centre Hotel\",\"stars\":3,\"price_sar\":332,\"rating\":4,\"reviews\":2017,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Taif\"}]', '2026-05-04 15:32:52'),
(9, 13, 'hotel', '[{\"id\":1,\"name\":\"Baha Grand Palace Hotel\",\"stars\":5,\"price_sar\":1358,\"rating\":4.4,\"reviews\":1598,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Restaurant\",\"Room Service\"],\"address\":\"King Fahd Road, Baha\"},{\"id\":2,\"name\":\"Baha Luxury Collection\",\"stars\":5,\"price_sar\":912,\"rating\":3.7,\"reviews\":229,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Baha\"},{\"id\":3,\"name\":\"Baha Marriott Hotel\",\"stars\":4,\"price_sar\":750,\"rating\":4.6,\"reviews\":597,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Restaurant\",\"Concierge\"],\"address\":\"King Fahd Road, Baha\"},{\"id\":4,\"name\":\"Baha Hilton Garden Inn\",\"stars\":4,\"price_sar\":433,\"rating\":4.5,\"reviews\":169,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, Baha\"},{\"id\":5,\"name\":\"Baha Holiday Inn Express\",\"stars\":3,\"price_sar\":283,\"rating\":4.4,\"reviews\":297,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Parking\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Baha\"},{\"id\":6,\"name\":\"Baha City Centre Hotel\",\"stars\":3,\"price_sar\":350,\"rating\":4.3,\"reviews\":1584,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Spa\",\"Restaurant\",\"Parking\"],\"address\":\"King Fahd Road, Baha\"}]', '2026-05-08 14:33:16'),
(10, 13, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":2362,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":1531,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":795,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":1588,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":857,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":2916,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Baha\"}]', '2026-05-08 14:33:16'),
(17, 15, 'hotel', '[{\"id\":1,\"name\":\"AlUla Grand Palace Hotel\",\"stars\":5,\"price_sar\":1185,\"rating\":4.7,\"reviews\":122,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Airport Shuttle\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, AlUla\"},{\"id\":2,\"name\":\"AlUla Luxury Collection\",\"stars\":5,\"price_sar\":819,\"rating\":4.9,\"reviews\":1522,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Free WiFi\",\"Restaurant\",\"Airport Shuttle\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, AlUla\"},{\"id\":3,\"name\":\"AlUla Marriott Hotel\",\"stars\":4,\"price_sar\":522,\"rating\":4,\"reviews\":458,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, AlUla\"},{\"id\":4,\"name\":\"AlUla Hilton Garden Inn\",\"stars\":4,\"price_sar\":490,\"rating\":4.5,\"reviews\":2146,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Restaurant\",\"Business Centre\"],\"address\":\"King Fahd Road, AlUla\"},{\"id\":5,\"name\":\"AlUla Holiday Inn Express\",\"stars\":3,\"price_sar\":383,\"rating\":4,\"reviews\":413,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Airport Shuttle\",\"Business Centre\"],\"address\":\"King Fahd Road, AlUla\"},{\"id\":6,\"name\":\"AlUla City Centre Hotel\",\"stars\":3,\"price_sar\":287,\"rating\":3.5,\"reviews\":1944,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Restaurant\"],\"address\":\"King Fahd Road, AlUla\"}]', '2026-05-09 19:05:18'),
(18, 15, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":613,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":1136,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":2953,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":1019,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2667,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":2039,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, AlUla\"}]', '2026-05-09 19:05:18'),
(19, 1, 'hotel', '[{\"id\":1,\"name\":\"Riyadh Grand Palace Hotel\",\"stars\":5,\"price_sar\":1260,\"rating\":4.5,\"reviews\":1334,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Spa\",\"Concierge\"],\"address\":\"King Fahd Road, Riyadh\"},{\"id\":2,\"name\":\"Riyadh Luxury Collection\",\"stars\":5,\"price_sar\":1026,\"rating\":5,\"reviews\":2244,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Gym\",\"Spa\",\"Restaurant\",\"Parking\",\"Room Service\"],\"address\":\"King Fahd Road, Riyadh\"},{\"id\":3,\"name\":\"Riyadh Marriott Hotel\",\"stars\":4,\"price_sar\":454,\"rating\":4.3,\"reviews\":190,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Gym\",\"Spa\",\"Restaurant\",\"Parking\",\"Business Centre\"],\"address\":\"King Fahd Road, Riyadh\"},{\"id\":4,\"name\":\"Riyadh Hilton Garden Inn\",\"stars\":4,\"price_sar\":425,\"rating\":3.7,\"reviews\":656,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Parking\",\"Room Service\"],\"address\":\"King Fahd Road, Riyadh\"},{\"id\":5,\"name\":\"Riyadh Holiday Inn Express\",\"stars\":3,\"price_sar\":282,\"rating\":4.7,\"reviews\":1138,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, Riyadh\"},{\"id\":6,\"name\":\"Riyadh City Centre Hotel\",\"stars\":3,\"price_sar\":211,\"rating\":4.8,\"reviews\":1032,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Airport Shuttle\",\"Parking\",\"Business Centre\"],\"address\":\"King Fahd Road, Riyadh\"}]', '2026-05-12 08:53:43'),
(20, 1, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":88,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":457,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":233,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":1841,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2962,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":1910,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Riyadh\"}]', '2026-05-12 08:53:43'),
(23, 17, 'hotel', '[{\"id\":1,\"name\":\"بب Grand Palace Hotel\",\"stars\":5,\"price_sar\":1103,\"rating\":3.9,\"reviews\":1199,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Restaurant\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, بب\"},{\"id\":2,\"name\":\"بب Luxury Collection\",\"stars\":5,\"price_sar\":1020,\"rating\":4.3,\"reviews\":851,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Spa\",\"Restaurant\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, بب\"},{\"id\":3,\"name\":\"بب Marriott Hotel\",\"stars\":4,\"price_sar\":705,\"rating\":4.1,\"reviews\":813,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Restaurant\",\"Business Centre\",\"Concierge\"],\"address\":\"King Fahd Road, بب\"},{\"id\":4,\"name\":\"بب Hilton Garden Inn\",\"stars\":4,\"price_sar\":595,\"rating\":4.4,\"reviews\":678,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Parking\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, بب\"},{\"id\":5,\"name\":\"بب Holiday Inn Express\",\"stars\":3,\"price_sar\":276,\"rating\":4.3,\"reviews\":1137,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Gym\",\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, بب\"},{\"id\":6,\"name\":\"بب City Centre Hotel\",\"stars\":3,\"price_sar\":371,\"rating\":3.6,\"reviews\":1887,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Spa\",\"Restaurant\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, بب\"}]', '2026-05-09 18:12:57'),
(24, 17, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":857,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":165,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":1701,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":698,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":2975,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":1652,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, بب\"}]', '2026-05-09 18:12:57'),
(25, 21, 'hotel', '[{\"id\":1,\"name\":\"Al-Ula Grand Palace Hotel\",\"stars\":5,\"price_sar\":1180,\"rating\":3.7,\"reviews\":695,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Restaurant\",\"Airport Shuttle\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Al-Ula\"},{\"id\":2,\"name\":\"Al-Ula Luxury Collection\",\"stars\":5,\"price_sar\":962,\"rating\":4.7,\"reviews\":420,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Spa\",\"Restaurant\",\"Room Service\"],\"address\":\"King Fahd Road, Al-Ula\"},{\"id\":3,\"name\":\"Al-Ula Marriott Hotel\",\"stars\":4,\"price_sar\":745,\"rating\":4.4,\"reviews\":1185,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Spa\",\"Restaurant\",\"Airport Shuttle\",\"Room Service\",\"Concierge\"],\"address\":\"King Fahd Road, Al-Ula\"},{\"id\":4,\"name\":\"Al-Ula Hilton Garden Inn\",\"stars\":4,\"price_sar\":478,\"rating\":3.6,\"reviews\":923,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Airport Shuttle\",\"Parking\"],\"address\":\"King Fahd Road, Al-Ula\"},{\"id\":5,\"name\":\"Al-Ula Holiday Inn Express\",\"stars\":3,\"price_sar\":407,\"rating\":4.4,\"reviews\":126,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Gym\",\"Restaurant\",\"Parking\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Al-Ula\"},{\"id\":6,\"name\":\"Al-Ula City Centre Hotel\",\"stars\":3,\"price_sar\":239,\"rating\":5,\"reviews\":1417,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Gym\",\"Spa\",\"Airport Shuttle\"],\"address\":\"King Fahd Road, Al-Ula\"}]', '2026-05-11 19:31:58'),
(26, 21, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":1395,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":1917,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":122,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":479,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":1179,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":292,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Al-Ula\"}]', '2026-05-11 19:31:58'),
(33, 4, 'hotel', '[{\"id\":1,\"name\":\"Makkah Grand Palace Hotel\",\"stars\":5,\"price_sar\":944,\"rating\":3.9,\"reviews\":2247,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Airport Shuttle\",\"Parking\",\"Business Centre\",\"Room Service\",\"Concierge\"],\"address\":\"King Fahd Road, Makkah\"},{\"id\":2,\"name\":\"Makkah Luxury Collection\",\"stars\":5,\"price_sar\":1153,\"rating\":4.4,\"reviews\":1310,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Pool\",\"Spa\",\"Restaurant\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Makkah\"},{\"id\":3,\"name\":\"Makkah Marriott Hotel\",\"stars\":4,\"price_sar\":603,\"rating\":3.6,\"reviews\":1048,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Restaurant\",\"Airport Shuttle\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Makkah\"},{\"id\":4,\"name\":\"Makkah Hilton Garden Inn\",\"stars\":4,\"price_sar\":453,\"rating\":4.5,\"reviews\":1808,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Restaurant\",\"Airport Shuttle\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Makkah\"},{\"id\":5,\"name\":\"Makkah Holiday Inn Express\",\"stars\":3,\"price_sar\":342,\"rating\":4.3,\"reviews\":638,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Restaurant\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Makkah\"},{\"id\":6,\"name\":\"Makkah City Centre Hotel\",\"stars\":3,\"price_sar\":353,\"rating\":4.7,\"reviews\":1882,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Free WiFi\",\"Restaurant\",\"Parking\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Makkah\"}]', '2026-05-12 08:53:24'),
(34, 4, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":1285,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":1761,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":2734,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":2116,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":287,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":1842,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Makkah\"}]', '2026-05-12 08:53:24'),
(39, 5, 'hotel', '[{\"id\":1,\"name\":\"Medina Grand Palace Hotel\",\"stars\":5,\"price_sar\":1407,\"rating\":4.4,\"reviews\":2140,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1566073771259-6a8506099945?w=400\",\"amenities\":[\"Free WiFi\",\"Pool\",\"Spa\",\"Airport Shuttle\",\"Business Centre\"],\"address\":\"King Fahd Road, Medina\"},{\"id\":2,\"name\":\"Medina Luxury Collection\",\"stars\":5,\"price_sar\":907,\"rating\":3.9,\"reviews\":2197,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1582719508461-905c673771fd?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Parking\",\"Concierge\"],\"address\":\"King Fahd Road, Medina\"},{\"id\":3,\"name\":\"Medina Marriott Hotel\",\"stars\":4,\"price_sar\":739,\"rating\":4,\"reviews\":291,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1571003123894-1f0594d2b5d9?w=400\",\"amenities\":[\"Free WiFi\",\"Spa\",\"Restaurant\",\"Concierge\"],\"address\":\"King Fahd Road, Medina\"},{\"id\":4,\"name\":\"Medina Hilton Garden Inn\",\"stars\":4,\"price_sar\":479,\"rating\":4.3,\"reviews\":1682,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1563911302283-d2bc129e7570?w=400\",\"amenities\":[\"Free WiFi\",\"Gym\",\"Spa\",\"Business Centre\",\"Room Service\"],\"address\":\"King Fahd Road, Medina\"},{\"id\":5,\"name\":\"Medina Holiday Inn Express\",\"stars\":3,\"price_sar\":409,\"rating\":4.6,\"reviews\":690,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1455587734955-081b22074882?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Airport Shuttle\",\"Parking\",\"Business Centre\"],\"address\":\"King Fahd Road, Medina\"},{\"id\":6,\"name\":\"Medina City Centre Hotel\",\"stars\":3,\"price_sar\":322,\"rating\":4.5,\"reviews\":2214,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1542314831-068cd1dbfeeb?w=400\",\"amenities\":[\"Pool\",\"Gym\",\"Airport Shuttle\",\"Parking\",\"Concierge\"],\"address\":\"King Fahd Road, Medina\"}]', '2026-05-12 10:05:50'),
(40, 5, 'restaurant', '[{\"id\":1,\"name\":\"Al Baik\",\"cuisine\":\"Saudi Fast Food\",\"price\":\"🟢 Budget\",\"rating\":4.8,\"reviews\":632,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1517248135467-4c7edcad34c4?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"},{\"id\":2,\"name\":\"Najd Village\",\"cuisine\":\"Traditional Saudi\",\"price\":\"🟡 Mid-range\",\"rating\":4.6,\"reviews\":1114,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1552566626-52f8b828329?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"},{\"id\":3,\"name\":\"Diwany\",\"cuisine\":\"Arabian Grill\",\"price\":\"🟡 Mid-range\",\"rating\":4.4,\"reviews\":2302,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1414235077428-338989a2e8c0?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"},{\"id\":4,\"name\":\"Lusin\",\"cuisine\":\"Armenian & Intl\",\"price\":\"🔴 Premium\",\"rating\":4.7,\"reviews\":2017,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1424847651672-bf20a4b0982b?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"},{\"id\":5,\"name\":\"Nola Eatery\",\"cuisine\":\"Fusion\",\"price\":\"🟡 Mid-range\",\"rating\":4.5,\"reviews\":161,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1537047902294-62a40c20a6ae?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"},{\"id\":6,\"name\":\"The Globe\",\"cuisine\":\"International\",\"price\":\"🔴 Premium\",\"rating\":4.3,\"reviews\":2079,\"image\":\"https:\\/\\/images.unsplash.com\\/photo-1466978913421-dad2ebd01d17?w=400\",\"open\":\"11:00 AM – 11:00 PM\",\"address\":\"City Centre, Medina\"}]', '2026-05-12 10:05:50');

-- --------------------------------------------------------

--
-- Table structure for table `photo`
--

CREATE TABLE `photo` (
  `photoID` int(11) NOT NULL,
  `placeID` int(11) DEFAULT NULL,
  `photoDesc` varchar(255) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'general',
  `location` varchar(200) DEFAULT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `photoFile` varchar(255) NOT NULL,
  `title` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `photo`
--

INSERT INTO `photo` (`photoID`, `placeID`, `photoDesc`, `category`, `location`, `trip_id`, `photoFile`, `title`) VALUES
(1, 4, '', 'general', NULL, NULL, '69ef50f52ab93_1777291509.webp', NULL),
(2, 3, 'dhcggj', 'general', NULL, NULL, '69ef51064ed7d_1777291526.webp', NULL),
(3, 3, 'this is photo', 'nature', 'Jeddah', NULL, '69f3b789daddf_1777579913.webp', 'wee');

-- --------------------------------------------------------

--
-- Table structure for table `place`
--

CREATE TABLE `place` (
  `placeID` int(11) NOT NULL,
  `placeTitle` varchar(200) NOT NULL,
  `placeLocation` varchar(200) NOT NULL,
  `placeCategory` varchar(100) DEFAULT 'History',
  `placeDesc` text DEFAULT NULL,
  `ticketPrice` varchar(50) DEFAULT 'Free',
  `openingHours` varchar(100) DEFAULT NULL,
  `placeImage` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `placeImage2` varchar(255) DEFAULT NULL,
  `placeImage3` varchar(255) DEFAULT NULL,
  `avg_rating` decimal(3,2) DEFAULT 4.00,
  `duration_hours` decimal(4,2) DEFAULT 2.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `city_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `place`
--

INSERT INTO `place` (`placeID`, `placeTitle`, `placeLocation`, `placeCategory`, `placeDesc`, `ticketPrice`, `openingHours`, `placeImage`, `latitude`, `longitude`, `placeImage2`, `placeImage3`, `avg_rating`, `duration_hours`, `created_at`, `city_id`, `category_id`, `is_deleted`) VALUES
(2, 'رجال ألمع', 'Abha', 'natural', 'قرية تراثية جبلية تعكس أصالة العمارة الحجرية القديمة.', '200', '9:00 AM - 5:00 PM', '6a01f6b158cd1_1778513585.webp', 18.21640000, 42.50530000, '6a01f6b1833d6_1778513585.webp', '6a01f6b1ac9ca_1778513585.webp', 4.00, 2.00, '2026-05-04 14:47:50', 11, 6, 0),
(3, 'ممشى الجاكارندا', 'Abha', 'natural', 'منطقة مشي بين الأشجار المزهرة', 'Free', 'Open 24 Hours', '6a01ee6ab7104_1778511466.webp', 18.21640000, 42.50530000, '6a01ee6ad552f_1778511466.webp', '6a01ee6b0995c_1778511467.webp', 4.00, 2.00, '2026-05-04 14:47:50', 11, NULL, 0),
(4, 'سيتي ووك', 'Jeddah', 'marine,shopping', 'وجهه نابضه بالحياة للتسوق والمطاعم والتجارب العائلية الممتعة', 'Free', '9:00 AM - 10:00 PM', '6a01e4a86384d_1778508968.webp', 21.54289500, 39.18081700, '6a01e4a87b53b_1778508968.webp', '6a01e4a8933d9_1778508968.webp', 4.00, 2.00, '2026-05-04 14:47:50', 3, NULL, 0),
(5, 'مرايا', 'Al-Ula', 'natural,heritage', 'أكبر مبنى عاكس في العالم ويستضيف حفلات وفعاليات عالمية مميزة.', '50 SR', '7:00 AM - 7:00 PM', '6a01e877556d7_1778509943.webp', 18.51190800, 47.32470700, '6a01e8777632f_1778509943.webp', '6a01e877a4259_1778509943.webp', 4.00, 2.00, '2026-05-04 14:47:50', 21, NULL, 0),
(6, 'الحرم المكي', 'Makkah', 'religious', 'أقدس مكان في الإسلام', '345', 'Open 24 Hours', '69f4bdad11c87_1777647021.webp', 21.38910000, 39.85790000, '6a01f7560559b_1778513750.webp', '69f4bdad18cad_1777647021.webp', 4.00, 2.00, '2026-05-04 14:47:50', 4, 6, 0),
(7, 'البلدة القديمة', 'Al-Ula', 'natural,heritage', 'تجربة تراثية أصيلة تأخذك بين تاريخ العلا العريق وأجوائها الهادئة', '200', '24', '6a01ea2c6a71f_1778510380.webp', 18.51190800, 47.32470700, '6a01ea2c9a669_1778510380.webp', '6a01ea2cb8a68_1778510380.webp', 4.00, 2.00, '2026-05-04 14:47:50', 21, 4, 0),
(22, 'جبل السودة', 'Abha', 'natural', 'أعلى قمة في السعودية بإطلالات ضبابية وطبيعة جبلية باردة.', 'Free', 'Open all day', '6a01f55528810_1778513237.webp', 18.21640000, 42.50530000, '6a01f5554f30b_1778513237.webp', '69f8bd8984195_1777909129.webp', 4.00, 2.00, '2026-05-04 14:49:14', 11, 2, 0),
(25, 'جدة البلد', 'Jeddah', 'marine,shopping', 'منطقة تاريخية تراث عالمي', '80 SR', '6:00 AM - 6:00 PM', '6a01e727b985a_1778509607.webp', 21.54289500, 39.18081700, '6a01e727d89ff_1778509607.webp', '6a01e72802dbb_1778509608.webp', 4.00, 2.00, '2026-05-04 14:49:14', 3, 4, 0),
(30, 'جدة سوبردوم', 'Jeddah', 'marine,shopping', 'قبه ضخمة تستضيف اكبر الحفلات والفعاليات والمعارض', '200', '4 - 6', '6a01e629bf230_1778509353.webp', 21.54289500, 39.18081700, '6a01e629dbdb3_1778509353.webp', '6a01e62a0316c_1778509354.webp', 4.00, 2.00, '2026-05-09 18:54:36', 3, NULL, 0),
(31, 'كورنيش جدة', 'Jeddah', 'marine,shopping', 'رحلة بحرية هادئه باطلالات ساحره', 'Free', NULL, '6a01df87a2c87_1778507655.webp', 21.54289500, 39.18081700, '6a01df87c8a4b_1778507655.webp', '6a01df87f06f6_1778507655.webp', 4.00, 2.00, '2026-05-11 13:54:16', 3, NULL, 0),
(32, 'الحجر', 'Al-Ula', 'natural,heritage', 'موقع أثري عالمي يعكس إرثاً تاريخياً عريقاً وسط طبيعة الصحراء.', 'Free', NULL, '6a01ec38a4d17_1778510904.webp', 18.51190800, 47.32470700, '6a01ec38d2360_1778510904.webp', '6a01ec38e91bb_1778510904.webp', 4.00, 2.00, '2026-05-11 14:48:25', 21, NULL, 0),
(33, 'غار حراء', 'Makkah', 'religious', 'مكان نزول الوحي', 'Free', NULL, '6a01f79c8f2e8_1778513820.webp', 21.38910000, 39.85790000, '6a01f79cbf5c0_1778513820.webp', '6a01f79cee15b_1778513820.webp', 4.00, 2.00, '2026-05-11 15:37:01', 4, NULL, 0),
(34, 'المسجد النبوي', 'Medina', 'religious', 'مركز ديني رئيسي', 'Free', NULL, '6a01f8394a2aa_1778513977.webp', 24.52470000, 39.56920000, '6a01f8396532d_1778513977.webp', '6a01f839896bb_1778513977.webp', 4.00, 2.00, '2026-05-11 15:39:37', 5, NULL, 0),
(35, 'الروضة الشريفة', 'Medina', 'religious', 'منطقة مباركة داخل المسجد', 'Free', NULL, '6a01f88f38955_1778514063.webp', 24.52470000, 39.56920000, '6a01f88f65365_1778514063.webp', '6a01f88f84431_1778514063.webp', 4.00, 2.00, '2026-05-11 15:41:03', 5, NULL, 0),
(36, 'مسجد قباء', 'Medina', 'religious', 'أول مسجد في الإسلام', 'Free', NULL, '6a01f8f211828_1778514162.webp', 24.52470000, 39.56920000, '6a01f8f2388ae_1778514162.webp', '6a01f8f25bc05_1778514162.webp', 4.00, 2.00, '2026-05-11 15:42:42', 5, NULL, 0),
(37, 'منى', 'Makkah', 'religious', 'مدينة الحجاج المؤقتة لأيام التشريق ورمي الجمرات', 'Free', NULL, '6a01f96398a9a_1778514275.webp', 21.38910000, 39.85790000, '6a01f963c199f_1778514275.webp', '6a01f963e9add_1778514275.webp', 4.00, 2.00, '2026-05-11 15:44:36', 4, NULL, 0),
(38, 'عرفات', 'Makkah', 'religious', 'أعظم يوم في الحج، يوم الوقوف والدعاء بخشوع.', 'Free', NULL, '6a01f9ea73adc_1778514410.webp', 21.38910000, 39.85790000, '6a01f9eac6b3c_1778514410.webp', '6a01f9eb14293_1778514411.webp', 4.00, 2.00, '2026-05-11 15:46:51', 4, NULL, 0),
(39, 'جبل القارة', 'Al Ahsa', 'natural,shopping', '. جبل القارة تكوينات صخرية وكهوف', 'Free', NULL, '6a01fafc43ef2_1778514684.webp', 25.24072100, 49.55273400, '6a01fafc601f6_1778514684.webp', '6a01fafc74977_1778514684.webp', 4.00, 2.00, '2026-05-11 15:51:24', 10, NULL, 0),
(40, 'مزارع النخيل', 'Al Ahsa', 'natural,shopping', 'أكبر واحة نخيل', 'Free', NULL, '6a01fb6906c8b_1778514793.webp', 25.24072100, 49.55273400, '6a01fb691b45a_1778514793.webp', '6a01fb6939517_1778514793.webp', 4.00, 2.00, '2026-05-11 15:53:13', 10, NULL, 0),
(41, 'بحيرة الأصفر', 'Al Ahsa', 'natural,shopping', 'بحيرة طبيعية وسط الصحراء', 'Free', NULL, '6a01fbc5de140_1778514885.webp', 25.24072100, 49.55273400, '6a01fbc606224_1778514886.webp', '6a01fbc6200c2_1778514886.webp', 4.00, 2.00, '2026-05-11 15:54:46', 10, NULL, 0),
(42, 'بوليفارد سيتي', 'Riyadh', 'heritage,shopping,adventure', 'تجربة ترفيهيه نابضة بالحياة تجمع المطاعم والعروض والفعاليات', 'Free', NULL, '6a01fce05856b_1778515168.webp', 24.68770000, 46.72190000, '6a01fce09005b_1778515168.webp', '6a01fce0c256d_1778515168.webp', 4.00, 2.00, '2026-05-11 15:59:28', 1, NULL, 0),
(43, 'الدرعية', 'Riyadh', 'heritage,shopping,adventure', 'تجربة تاريخية اثيلة تعيدك لبدايات المملكة بروح التراث', 'Free', NULL, '6a01fe0a5b567_1778515466.webp', 24.68770000, 46.72190000, '6a01fe0a90c07_1778515466.webp', '6a01fe0ac2568_1778515466.webp', 4.00, 2.00, '2026-05-11 16:04:27', 1, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `place_reviews`
--

CREATE TABLE `place_reviews` (
  `id` int(11) NOT NULL,
  `place_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('tourist','guide','admin') NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `place_reviews`
--

INSERT INTO `place_reviews` (`id`, `place_id`, `user_id`, `user_type`, `rating`, `review_text`, `created_at`) VALUES
(1, 4, 1, '', 3, '', '2026-05-11 14:19:30'),
(3, 25, 5, '', 4, 'good', '2026-05-12 10:35:32');

-- --------------------------------------------------------

--
-- Table structure for table `preferences`
--

CREATE TABLE `preferences` (
  `prefID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `PrefCategory` varchar(255) DEFAULT NULL,
  `PrefCity` varchar(100) DEFAULT NULL,
  `PrefActivity` varchar(100) DEFAULT NULL,
  `PrefBudgetLimit` varchar(50) DEFAULT NULL,
  `PrefTransport` varchar(50) DEFAULT 'Taxi',
  `PrefFood` varchar(50) DEFAULT 'Local',
  `PrefSeason` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `preferences`
--

INSERT INTO `preferences` (`prefID`, `touristID`, `PrefCategory`, `PrefCity`, `PrefActivity`, `PrefBudgetLimit`, `PrefTransport`, `PrefFood`, `PrefSeason`) VALUES
(6, 1, 'marine', 'Umluj', 'رحلات يخوت', '300 - 500 SR', 'Rental Car', 'Fast Food', 'Summer'),
(7, 4, 'natural', 'Al Ahsa', 'رحلات للجزر', '100 - 300 SR', 'Rental Car', 'Local', 'Spring'),
(8, 5, 'adventure', 'Abha', 'مراقبة النجوم', '100 - 300 SR', 'Taxi', 'Local', 'Autumn');

-- --------------------------------------------------------

--
-- Table structure for table `privatetrip`
--

CREATE TABLE `privatetrip` (
  `tripID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `Destination` varchar(200) DEFAULT NULL,
  `totalCost` decimal(10,2) DEFAULT 0.00,
  `guideID` int(11) DEFAULT NULL,
  `trip_type` varchar(50) DEFAULT 'Cultural',
  `num_persons` int(11) DEFAULT 1,
  `budget_min` decimal(10,2) DEFAULT 0.00,
  `budget_max` decimal(10,2) DEFAULT 5000.00,
  `description` text DEFAULT NULL,
  `trip_image` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'draft',
  `guide_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `guide_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `privatetrip`
--

INSERT INTO `privatetrip` (`tripID`, `touristID`, `startDate`, `endDate`, `Destination`, `totalCost`, `guideID`, `trip_type`, `num_persons`, `budget_min`, `budget_max`, `description`, `trip_image`, `latitude`, `longitude`, `status`, `guide_notes`, `created_at`, `guide_id`) VALUES
(5, 1, '2026-05-11', '2026-05-21', 'الاحساء', 0.00, NULL, 'Relaxation', 2, 500.00, 7000.00, 'استرخِ على الرمال البيضاء الناعمة واستكشف الشعاب المرجانية الملونة في جزر أملج. رحلة مثالية للغوص والاستجمام في مياه البحر الأحمر الصافية.', '6a0236aca4b9b_1778529964.webp', 25.33918600, 49.56152400, 'accepted', '', '2026-05-11 20:06:04', 1),
(6, 4, '2026-05-11', '2026-05-15', 'Makkah Al Mukarramah', 0.00, NULL, 'Cultural', 1, 500.00, 5000.00, 'رحلة إيمانية وثقافية لزيارة المعالم التاريخية المحيطة بالعاصمة المقدسة، مثل جبل النور (غار حراء) ومتحف مكة للآثار والتراث.', '6a023e4c409f6_1778531916.webp', 21.37124400, 39.81445300, 'accepted', '', '2026-05-11 20:38:36', 6),
(7, 5, '2026-05-19', '2026-05-22', 'Governorate of Jidda', 0.00, NULL, 'Cultural', 1, 500.00, 16000.00, '', '6a02d2cdb0492_1778569933.webp', 21.28438400, 39.14648500, 'accepted', '', '2026-05-12 07:12:13', 7);

-- --------------------------------------------------------

--
-- Table structure for table `regions`
--

CREATE TABLE `regions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `regions`
--

INSERT INTO `regions` (`id`, `name`) VALUES
(6, 'Central Region'),
(8, 'Eastern Region'),
(10, 'Northern Region'),
(9, 'Southern Region'),
(7, 'Western Region');

-- --------------------------------------------------------

--
-- Table structure for table `requesttour`
--

CREATE TABLE `requesttour` (
  `requestID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `guideID` int(11) NOT NULL,
  `requestDate` date DEFAULT NULL,
  `requestState` varchar(20) DEFAULT 'wait'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `id` int(11) NOT NULL,
  `city_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `cuisine` varchar(100) DEFAULT 'Saudi',
  `price_range` varchar(50) DEFAULT 'Mid-range',
  `rating` decimal(3,1) DEFAULT 4.0,
  `reviews` int(11) DEFAULT 100,
  `address` varchar(300) DEFAULT '',
  `image_url` varchar(500) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurants`
--

INSERT INTO `restaurants` (`id`, `city_id`, `name`, `cuisine`, `price_range`, `rating`, `reviews`, `address`, `image_url`, `is_deleted`, `created_at`) VALUES
(1, 1, 'Al Najdiyah Village', 'Traditional Saudi', 'Mid-range', 4.7, 1840, 'Thumama Road, Riyadh', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600', 0, '2026-05-12 09:47:08'),
(2, 1, 'Lusin', 'Armenian & Fusion', 'Premium', 4.8, 1200, 'Olaya, Riyadh', 'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600', 0, '2026-05-12 09:47:08'),
(3, 1, 'Al Baik', 'Saudi Fast Food', 'Budget', 4.9, 9800, 'Multiple Locations, Riyadh', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600', 0, '2026-05-12 09:47:08'),
(4, 1, 'Nola Eatery', 'Modern Fusion', 'Mid-range', 4.6, 980, 'Al Nakheel, Riyadh', 'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600', 0, '2026-05-12 09:47:08'),
(5, 3, 'Al Shurfa Floating Restaurant', 'Saudi Seafood', 'Premium', 4.7, 1560, 'Corniche, Jeddah', 'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600', 0, '2026-05-12 09:47:08'),
(6, 3, 'Naseef House', 'Traditional Hejazi', 'Mid-range', 4.8, 820, 'Al-Balad, Jeddah', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600', 0, '2026-05-12 09:47:08'),
(7, 3, 'Al Baik Jeddah', 'Saudi Fast Food', 'Budget', 4.9, 8200, 'Multiple, Jeddah', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600', 0, '2026-05-12 09:47:08'),
(8, 4, 'Al Marwa Rayhaan', 'International Buffet', 'Premium', 4.6, 2100, 'Grand Mosque Area, Makkah', 'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600', 0, '2026-05-12 09:47:08'),
(9, 4, 'Makkah Grill House', 'Traditional Saudi', 'Mid-range', 4.4, 980, 'Al Aziziyah, Makkah', 'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600', 0, '2026-05-12 09:47:08'),
(10, 5, 'Medina Bukhari Kitchen', 'Bukhari Rice', 'Mid-range', 4.7, 1640, 'Near Prophet Mosque', 'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600', 0, '2026-05-12 09:47:08'),
(11, 5, 'Al Andalus Restaurant', 'Saudi & Lebanese', 'Mid-range', 4.5, 890, 'Quba District, Medina', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600', 0, '2026-05-12 09:47:08'),
(12, 7, 'Al Marsa Seafood', 'Fresh Seafood', 'Mid-range', 4.6, 340, 'Beach Road, Umluj', 'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600', 0, '2026-05-12 09:47:08'),
(13, 7, 'Umluj Fish Market', 'Seafood & Grills', 'Budget', 4.4, 210, 'Harbour, Umluj', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600', 0, '2026-05-12 09:47:08'),
(14, 10, 'Al Ahsa Date Palace', 'Traditional Saudi', 'Mid-range', 4.5, 620, 'Al Hofuf Souk, Al Ahsa', 'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600', 0, '2026-05-12 09:47:08'),
(15, 10, 'Oasis Restaurant', 'Saudi & International', 'Mid-range', 4.3, 480, 'Al Mubarraz, Al Ahsa', 'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600', 0, '2026-05-12 09:47:08'),
(16, 11, 'Shallal Abha', 'Saudi Mountain Food', 'Mid-range', 4.7, 760, 'Abha Corniche, Abha', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600', 0, '2026-05-12 09:47:08'),
(17, 11, 'Al Jabal Restaurant', 'Grills & Mezze', 'Mid-range', 4.5, 530, 'Green Mountain, Abha', 'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600', 0, '2026-05-12 09:47:08'),
(18, 21, 'Hegra Kitchen', 'Traditional Nabataean', 'Premium', 4.8, 390, 'AlUla Heritage Village', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600', 0, '2026-05-12 09:47:08'),
(19, 21, 'Wadi AlUla Café', 'Light Bites & Coffee', 'Budget', 4.5, 280, 'Old Town, AlUla', 'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600', 0, '2026-05-12 09:47:08');

-- --------------------------------------------------------

--
-- Table structure for table `seasons`
--

CREATE TABLE `seasons` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(10) DEFAULT '?',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seasons`
--

INSERT INTO `seasons` (`id`, `name`, `description`, `icon`, `created_at`) VALUES
(1, 'Winter', 'Cool desert nights and perfect outdoor weather.', '❄️', '2026-05-04 13:07:07'),
(2, 'Summer', 'Beach and sea season along the Red Sea coast.', '☀️', '2026-05-04 13:07:07'),
(3, 'Spring', 'Blooming rose farms and lush green mountains.', '🌸', '2026-05-04 13:07:07'),
(4, 'Special', 'Major festivals: Riyadh Season, Ramadan, Eid.', '🎉', '2026-05-04 13:07:07'),
(6, 'Autumn', 'Mild temperatures and golden landscapes — perfect for heritage and mountain exploration.', '🍂', '2026-05-09 16:46:21');

-- --------------------------------------------------------

--
-- Table structure for table `tourguide`
--

CREATE TABLE `tourguide` (
  `tourID` int(11) NOT NULL,
  `tourName` varchar(100) NOT NULL,
  `tourEmail` varchar(150) NOT NULL,
  `tourPhone` varchar(20) DEFAULT NULL,
  `tourPass` varchar(255) NOT NULL,
  `Nationality` varchar(100) DEFAULT NULL,
  `Gender` varchar(10) DEFAULT 'Male',
  `experYears` varchar(10) DEFAULT '1',
  `tourPhoto` varchar(255) DEFAULT NULL,
  `tourLanguages` varchar(200) DEFAULT 'English',
  `tourState` varchar(20) DEFAULT 'active',
  `specialization` varchar(100) DEFAULT 'General Tours',
  `avg_rating` decimal(3,2) DEFAULT 4.50,
  `bio` text DEFAULT NULL,
  `lastSeen` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tourguide`
--

INSERT INTO `tourguide` (`tourID`, `tourName`, `tourEmail`, `tourPhone`, `tourPass`, `Nationality`, `Gender`, `experYears`, `tourPhoto`, `tourLanguages`, `tourState`, `specialization`, `avg_rating`, `bio`, `lastSeen`) VALUES
(1, 'Mohamed AlHarbi', 'mohamed@smarttourism.sa', '0551234567', '$2y$10$j.Q2V/94hnUYO95Ll8KYPOd9D5EVS7Y/HA4Cswhadphtq3XIbTD9q', 'Saudi', 'Male', '5', '69ef47759c2ea_1777289077.webp', 'English, French', 'active', 'Heritage & History Tours', 4.50, '', '2026-05-11 13:33:29'),
(5, 'Ahmed Hassan', 'Ahmed@smarttourism.sa', '101938746464', '$2y$10$rnGBkCuNjjjyoCumKhKEiOgKGlC8TJOKm4vnDa0szK0WijxPRdf62', 'Saudi', 'Male', '2', '6a02220908a06_1778524681.webp', 'English', 'active', 'General Tours', 4.50, NULL, '2026-05-11 12:27:41'),
(6, 'Fatima Ali', 'Fatima@smarttourism.sa', '028735322', '$2y$10$jYZJld3vxczopHtCkzOsoeEMUBjP7ZMom1UZHddYMpF2m6tjZWo9K', 'Saudi', 'Female', '1', '6a02239ce725f_1778525084.webp', 'English', 'active', 'General Tours', 4.50, '', '2026-05-11 13:41:16'),
(7, 'Mariam Masoud', 'Mariam@smarttourism.sa', '098765433', '$2y$10$LI.WVICBlWN8vE1eJBdOX.YocrIHLJxWsR1tejMpaGMUb2xsvvpzq', 'Saudi', 'Female', '3', '6a02252943b58_1778525481.webp', 'English', 'active', 'General Tours', 4.50, '', '2026-05-12 01:10:42');

-- --------------------------------------------------------

--
-- Table structure for table `tourguidereview`
--

CREATE TABLE `tourguidereview` (
  `reviewID` int(11) NOT NULL,
  `tourID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `reviewBody` text DEFAULT NULL,
  `reviewDate` date DEFAULT NULL,
  `rating` int(11) DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tourguidereview`
--

INSERT INTO `tourguidereview` (`reviewID`, `tourID`, `touristID`, `reviewBody`, `reviewDate`, `rating`) VALUES
(1, 1, 1, 'بلا', '2026-04-27', 5),
(2, 6, 4, 'hhh', '2026-05-11', 3),
(3, 5, 5, 'good', '2026-05-12', 3),
(4, 6, 5, 'nice', '2026-05-12', 5),
(5, 1, 5, 'keep going', '2026-05-12', 5);

-- --------------------------------------------------------

--
-- Table structure for table `tourist`
--

CREATE TABLE `tourist` (
  `touristID` int(11) NOT NULL,
  `touristName` varchar(100) NOT NULL,
  `touristEmail` varchar(150) NOT NULL,
  `touristPhone` varchar(20) DEFAULT NULL,
  `touristPass` varchar(255) NOT NULL,
  `Nationality` varchar(100) DEFAULT NULL,
  `Gender` varchar(10) DEFAULT 'Male',
  `touristDOB` date DEFAULT NULL,
  `touristPhoto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tourist`
--

INSERT INTO `tourist` (`touristID`, `touristName`, `touristEmail`, `touristPhone`, `touristPass`, `Nationality`, `Gender`, `touristDOB`, `touristPhoto`) VALUES
(1, 'John Adam', 'john@email.com', '0561112233', '$2y$10$l2xQTjswNOj1Wr9.0efhVejp9Ch44kOYLVDtW7UA7XjaHtKv6dqEK', 'American', 'Male', '1990-05-15', '69eee3a631245_1777263526.webp'),
(3, 'Naden Saad', 'naden@email.com', '0563334455', '$2y$10$l2xQTjswNOj1Wr9.0efhVejp9Ch44kOYLVDtW7UA7XjaHtKv6dqEK', 'Saudi', 'Female', '1995-03-10', 'tourist3.jpg'),
(4, 'Hania Emad', 'Hania@smarttourism.sa', '8765433456', '$2y$10$Q2FT1SHz7eV4z8uNkMIllOlp74faQ7Xsz78LwhLun0HLzN3Cg9aNu', 'Egyptian', 'Female', '2005-02-11', ''),
(5, 'Lily Amer', 'Lily@smarttourism.sa', '876543456', '$2y$10$24GMzUpr92xkz2UogIqTmeWYxzBb0FoNzGAW6WB.hJAp6XuPFwe4O', 'Italian', 'Female', '2007-03-11', '');

-- --------------------------------------------------------

--
-- Table structure for table `touristreview`
--

CREATE TABLE `touristreview` (
  `reviewID` int(11) NOT NULL,
  `guideID` int(11) NOT NULL,
  `touristID` int(11) NOT NULL,
  `rating` int(11) NOT NULL DEFAULT 5,
  `reviewBody` text DEFAULT NULL,
  `reviewDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `touristreview`
--

INSERT INTO `touristreview` (`reviewID`, `guideID`, `touristID`, `rating`, `reviewBody`, `reviewDate`) VALUES
(1, 1, 1, 3, 'حيد', '2026-04-30'),
(2, 7, 4, 3, 'nice', '2026-05-12'),
(3, 7, 1, 5, 'good', '2026-05-12'),
(4, 7, 5, 4, 'nice', '2026-05-12');

-- --------------------------------------------------------

--
-- Table structure for table `tripplan`
--

CREATE TABLE `tripplan` (
  `planID` int(11) NOT NULL,
  `tripID` int(11) NOT NULL,
  `activityID` int(11) DEFAULT NULL,
  `activityType` varchar(50) DEFAULT 'place',
  `day_number` int(11) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tripplan`
--

INSERT INTO `tripplan` (`planID`, `tripID`, `activityID`, `activityType`, `day_number`, `sort_order`, `added_at`) VALUES
(5, 5, 41, 'place', 1, 0, '2026-05-11 20:06:19'),
(6, 5, 40, 'place', 2, 0, '2026-05-11 20:06:37'),
(7, 6, 35, 'place', 1, 0, '2026-05-11 20:38:42'),
(8, 6, 33, 'place', 2, 0, '2026-05-11 20:38:50'),
(9, 7, 42, 'place', 1, 0, '2026-05-12 07:12:35'),
(10, 7, 43, 'place', 2, 0, '2026-05-12 07:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(200) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT 'Cultural',
  `price` decimal(10,2) DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `max_participants` int(11) DEFAULT 20,
  `current_participants` int(11) DEFAULT 0,
  `status` varchar(20) DEFAULT 'upcoming',
  `guide_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status_moderation` enum('pending','approved','rejected','closed') DEFAULT 'pending',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_deleted` tinyint(1) DEFAULT 0,
  `city_id` int(11) DEFAULT NULL,
  `duration_days` int(11) DEFAULT NULL,
  `season_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`id`, `title`, `description`, `location`, `image`, `category`, `price`, `start_date`, `end_date`, `max_participants`, `current_participants`, `status`, `guide_id`, `latitude`, `longitude`, `created_at`, `status_moderation`, `updated_at`, `is_deleted`, `city_id`, `duration_days`, `season_id`) VALUES
(12, 'سحر الضباب في جبال عسير', 'استمتع بالأجواء الباردة والمناظر الطبيعية الخلابة فوق قمم جبال السودة. سنزور قرية رجال ألمع التراثية ونستمتع بركوب التلفريك وسط الضباب.', 'Abha', '6a02205bc5805_1778524251.webp', 'Cultural', 200.00, '2026-05-01', '2026-05-30', 10, 1, 'upcoming', 1, 17.50289052, 42.25781277, '2026-05-11 18:30:51', 'approved', '2026-05-12 09:47:08', 0, 11, NULL, 1),
(13, 'واحة النخيل وعراقة التاريخ', 'رحلة إلى أكبر واحة نخيل مستقلة في العالم. سنستكشف جبل القارة بكهوفه الباردة ومدرسة الهفوف الأولى وسوق القيصرية التاريخي.', 'Al Ahsa', '6a0220c80b2be_1778524360.webp', 'Cultural', 100.00, '2026-04-28', '2026-05-22', 10, 1, 'upcoming', 1, 25.36388227, 49.57031250, '2026-05-11 18:32:40', 'approved', '2026-05-12 09:47:08', 0, 10, NULL, 1),
(14, 'رحلة عبر الزمن في الحجر.', 'اكتشف عجائب الحضارة الأنباطية في مدائن صالح (الحجر)، وشاهد صخرة الفيل العملاقة، واستمتع بعشاء فاخر تحت نجوم صحراء العلا الساحرة.', 'Al-Ula', '6a02229ab8eb9_1778524826.webp', 'Cultural', 150.00, '2026-05-02', '2026-05-20', 5, 1, 'upcoming', 5, 20.55938121, 45.65039076, '2026-05-11 18:40:27', 'approved', '2026-05-12 09:47:08', 0, 21, NULL, 1),
(15, 'عروس البحر الأحمر والتاريخ الحي.', 'جولة في &quot;جدة البلد&quot; التاريخية ببيوتها الخشبية العتيقة، تليها نزهة على الكورنيش لمشاهدة نافورة الملك فهد والاستمتاع بالأنشطة البحرية.', 'Jeddah', '6a02231d4177f_1778524957.webp', 'Cultural', 300.00, '2026-05-23', '2026-06-06', 10, 1, 'upcoming', 5, 21.15137176, 39.26953152, '2026-05-11 18:42:37', 'approved', '2026-05-12 09:47:08', 0, 3, NULL, 1),
(17, 'مأرز الإيمان وطيبة الطيبة.', 'جولة هادئة في طيبة الطيبة لزيارة مسجد قباء (أول مسجد في الإسلام)، وموقع جبل أحد التاريخي، ومزارع التمور الشهيرة.', 'Medina', '6a022478c2f25_1778525304.webp', 'Cultural', 250.00, '2026-05-11', '2026-06-06', 8, 1, 'upcoming', 6, 23.91120008, 44.27929714, '2026-05-11 18:48:24', 'approved', '2026-05-12 10:06:08', 0, 5, NULL, 1),
(18, 'نبض العاصمة بين الماضي والمستقبل.', 'من حي الطريف التاريخي في الدرعية إلى ناطحات السحاب في مركز الملك عبدالله المالي. تجربة تجمع بين التراث النجدى وحداثة العاصمة.', 'Riyadh', '6a02256252eb6_1778525538.webp', 'Cultural', 300.00, '2026-05-13', '2026-05-29', 17, 1, 'upcoming', 7, 24.47240066, 46.60839871, '2026-05-11 18:52:18', 'approved', '2026-05-12 09:51:24', 0, 1, NULL, 1),
(19, 'مالديف السعودية والشواطئ الفيروزية.', 'استرخِ على الرمال البيضاء الناعمة واستكشف الشعاب المرجانية الملونة في جزر أملج. رحلة مثالية للغوص والاستجمام في مياه البحر الأحمر الصافية.', 'Umluj', '6a0225b8d1f3c_1778525624.webp', 'Cultural', 350.00, '2026-05-02', '2026-05-30', 20, 0, 'upcoming', 7, 20.29581846, 39.89355482, '2026-05-11 18:53:45', 'approved', '2026-05-12 09:47:08', 0, 7, NULL, 2),
(20, 'جولة المعالم التاريخية بمكة.', 'رحلة إيمانية وثقافية لزيارة المعالم التاريخية المحيطة بالعاصمة المقدسة، مثل جبل النور (غار حراء) ومتحف مكة للآثار والتراث.', 'Makkah', '6a022e01e5aff_1778527745.webp', 'Cultural', 200.00, '2026-04-27', '2026-05-10', 20, 0, 'upcoming', 6, 23.82278849, 44.32324246, '2026-05-11 19:29:06', 'approved', '2026-05-12 09:47:08', 0, 4, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `trip_members`
--

CREATE TABLE `trip_members` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `status` enum('pending','accepted') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trip_members`
--

INSERT INTO `trip_members` (`id`, `trip_id`, `user_email`, `status`, `created_at`) VALUES
(1, 1, 'maryoomelsaadny@gmail.com', 'pending', '2026-04-27 11:28:04'),
(2, 6, 'elsaadnymariammasoud@gmail.com', 'pending', '2026-05-11 20:38:56');

-- --------------------------------------------------------

--
-- Table structure for table `trip_participants`
--

CREATE TABLE `trip_participants` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `fk_act_city` (`city_id`),
  ADD KEY `fk_act_cat` (`category_id`),
  ADD KEY `fk_act_season` (`season_id`);

--
-- Indexes for table `activity_city`
--
ALTER TABLE `activity_city`
  ADD PRIMARY KEY (`activity_id`,`city_id`),
  ADD KEY `city_id` (`city_id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`adminID`),
  ADD UNIQUE KEY `adminEmail` (`adminEmail`);

--
-- Indexes for table `airports`
--
ALTER TABLE `airports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `city_id` (`city_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_booking` (`trip_id`,`tourist_id`),
  ADD KEY `tourist_id` (`tourist_id`);

--
-- Indexes for table `bookingtrip`
--
ALTER TABLE `bookingtrip`
  ADD PRIMARY KEY (`bookID`),
  ADD KEY `tripID` (`tripID`),
  ADD KEY `touristID` (`touristID`),
  ADD KEY `idx_book_type` (`trip_type`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `chat`
--
ALTER TABLE `chat`
  ADD PRIMARY KEY (`chatID`),
  ADD KEY `touristID` (`touristID`),
  ADD KEY `guideID` (`guideID`);

--
-- Indexes for table `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_city_name` (`name`),
  ADD KEY `region_id` (`region_id`),
  ADD KEY `idx_city_lat` (`latitude`,`longitude`);

--
-- Indexes for table `city_season`
--
ALTER TABLE `city_season`
  ADD PRIMARY KEY (`city_id`,`season_id`),
  ADD KEY `idx_city_season_sid` (`season_id`);

--
-- Indexes for table `currencies`
--
ALTER TABLE `currencies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`eventID`),
  ADD KEY `idx_event_city` (`city_id`),
  ADD KEY `idx_event_city_id` (`city_id`),
  ADD KEY `idx_event_season_id` (`season_id`);

--
-- Indexes for table `grouptrip`
--
ALTER TABLE `grouptrip`
  ADD PRIMARY KEY (`tripID`),
  ADD KEY `guideID` (`guideID`),
  ADD KEY `idx_grouptrip_city` (`city_id`);

--
-- Indexes for table `hotels`
--
ALTER TABLE `hotels`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_hotels_city` (`city_id`),
  ADD KEY `idx_hotels_city_id` (`city_id`);

--
-- Indexes for table `hotels_cache`
--
ALTER TABLE `hotels_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_city_type` (`city_id`,`type`);

--
-- Indexes for table `photo`
--
ALTER TABLE `photo`
  ADD PRIMARY KEY (`photoID`),
  ADD KEY `placeID` (`placeID`);

--
-- Indexes for table `place`
--
ALTER TABLE `place`
  ADD PRIMARY KEY (`placeID`),
  ADD KEY `idx_place_city` (`city_id`),
  ADD KEY `idx_place_city_cat` (`city_id`,`category_id`);

--
-- Indexes for table `place_reviews`
--
ALTER TABLE `place_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_place` (`place_id`,`user_id`,`user_type`);

--
-- Indexes for table `preferences`
--
ALTER TABLE `preferences`
  ADD PRIMARY KEY (`prefID`),
  ADD KEY `idx_pref_tourist` (`touristID`);

--
-- Indexes for table `privatetrip`
--
ALTER TABLE `privatetrip`
  ADD PRIMARY KEY (`tripID`),
  ADD KEY `touristID` (`touristID`),
  ADD KEY `fk_pt_guide` (`guideID`),
  ADD KEY `fk_pt_guide_fixed` (`guide_id`);

--
-- Indexes for table `regions`
--
ALTER TABLE `regions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `requesttour`
--
ALTER TABLE `requesttour`
  ADD PRIMARY KEY (`requestID`),
  ADD KEY `touristID` (`touristID`),
  ADD KEY `guideID` (`guideID`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_restaurants_city` (`city_id`),
  ADD KEY `idx_restaurants_city_id` (`city_id`);

--
-- Indexes for table `seasons`
--
ALTER TABLE `seasons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `tourguide`
--
ALTER TABLE `tourguide`
  ADD PRIMARY KEY (`tourID`),
  ADD UNIQUE KEY `tourEmail` (`tourEmail`);

--
-- Indexes for table `tourguidereview`
--
ALTER TABLE `tourguidereview`
  ADD PRIMARY KEY (`reviewID`),
  ADD KEY `tourID` (`tourID`),
  ADD KEY `touristID` (`touristID`);

--
-- Indexes for table `tourist`
--
ALTER TABLE `tourist`
  ADD PRIMARY KEY (`touristID`),
  ADD UNIQUE KEY `touristEmail` (`touristEmail`);

--
-- Indexes for table `touristreview`
--
ALTER TABLE `touristreview`
  ADD PRIMARY KEY (`reviewID`),
  ADD UNIQUE KEY `uq_guide_tourist` (`guideID`,`touristID`),
  ADD KEY `touristID` (`touristID`);

--
-- Indexes for table `tripplan`
--
ALTER TABLE `tripplan`
  ADD PRIMARY KEY (`planID`),
  ADD KEY `tripID` (`tripID`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `guide_id` (`guide_id`),
  ADD KEY `idx_trip_category` (`category`),
  ADD KEY `idx_trip_location` (`location`),
  ADD KEY `idx_trip_price` (`price`),
  ADD KEY `idx_trip_status` (`status`),
  ADD KEY `idx_trips_city` (`city_id`),
  ADD KEY `idx_trips_season_id` (`season_id`);

--
-- Indexes for table `trip_members`
--
ALTER TABLE `trip_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_trip_id` (`trip_id`),
  ADD KEY `idx_email` (`user_email`);

--
-- Indexes for table `trip_participants`
--
ALTER TABLE `trip_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_participant` (`trip_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `adminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `airports`
--
ALTER TABLE `airports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `bookingtrip`
--
ALTER TABLE `bookingtrip`
  MODIFY `bookID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `chat`
--
ALTER TABLE `chat`
  MODIFY `chatID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `cities`
--
ALTER TABLE `cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `currencies`
--
ALTER TABLE `currencies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `event`
--
ALTER TABLE `event`
  MODIFY `eventID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `grouptrip`
--
ALTER TABLE `grouptrip`
  MODIFY `tripID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `hotels`
--
ALTER TABLE `hotels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `hotels_cache`
--
ALTER TABLE `hotels_cache`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `photo`
--
ALTER TABLE `photo`
  MODIFY `photoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `place`
--
ALTER TABLE `place`
  MODIFY `placeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `place_reviews`
--
ALTER TABLE `place_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `preferences`
--
ALTER TABLE `preferences`
  MODIFY `prefID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `privatetrip`
--
ALTER TABLE `privatetrip`
  MODIFY `tripID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `regions`
--
ALTER TABLE `regions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `requesttour`
--
ALTER TABLE `requesttour`
  MODIFY `requestID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `seasons`
--
ALTER TABLE `seasons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tourguide`
--
ALTER TABLE `tourguide`
  MODIFY `tourID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tourguidereview`
--
ALTER TABLE `tourguidereview`
  MODIFY `reviewID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tourist`
--
ALTER TABLE `tourist`
  MODIFY `touristID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `touristreview`
--
ALTER TABLE `touristreview`
  MODIFY `reviewID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tripplan`
--
ALTER TABLE `tripplan`
  MODIFY `planID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `trip_members`
--
ALTER TABLE `trip_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `trip_participants`
--
ALTER TABLE `trip_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `fk_act_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_act_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_act_season` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `activity_city`
--
ALTER TABLE `activity_city`
  ADD CONSTRAINT `activity_city_ibfk_1` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `activity_city_ibfk_2` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `airports`
--
ALTER TABLE `airports`
  ADD CONSTRAINT `airports_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`tourist_id`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `bookingtrip`
--
ALTER TABLE `bookingtrip`
  ADD CONSTRAINT `bookingtrip_ibfk_1` FOREIGN KEY (`tripID`) REFERENCES `grouptrip` (`tripID`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookingtrip_ibfk_2` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `chat`
--
ALTER TABLE `chat`
  ADD CONSTRAINT `chat_ibfk_1` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_ibfk_2` FOREIGN KEY (`guideID`) REFERENCES `tourguide` (`tourID`) ON DELETE CASCADE;

--
-- Constraints for table `cities`
--
ALTER TABLE `cities`
  ADD CONSTRAINT `cities_ibfk_1` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `city_season`
--
ALTER TABLE `city_season`
  ADD CONSTRAINT `city_season_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `city_season_ibfk_2` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grouptrip`
--
ALTER TABLE `grouptrip`
  ADD CONSTRAINT `grouptrip_ibfk_1` FOREIGN KEY (`guideID`) REFERENCES `tourguide` (`tourID`) ON DELETE CASCADE;

--
-- Constraints for table `photo`
--
ALTER TABLE `photo`
  ADD CONSTRAINT `photo_ibfk_1` FOREIGN KEY (`placeID`) REFERENCES `place` (`placeID`) ON DELETE CASCADE;

--
-- Constraints for table `place_reviews`
--
ALTER TABLE `place_reviews`
  ADD CONSTRAINT `place_reviews_ibfk_1` FOREIGN KEY (`place_id`) REFERENCES `place` (`placeID`) ON DELETE CASCADE;

--
-- Constraints for table `preferences`
--
ALTER TABLE `preferences`
  ADD CONSTRAINT `preferences_ibfk_1` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `privatetrip`
--
ALTER TABLE `privatetrip`
  ADD CONSTRAINT `fk_pt_guide` FOREIGN KEY (`guideID`) REFERENCES `tourguide` (`tourID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pt_guide_fixed` FOREIGN KEY (`guide_id`) REFERENCES `tourguide` (`tourID`) ON DELETE SET NULL,
  ADD CONSTRAINT `privatetrip_ibfk_1` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `requesttour`
--
ALTER TABLE `requesttour`
  ADD CONSTRAINT `requesttour_ibfk_1` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE,
  ADD CONSTRAINT `requesttour_ibfk_2` FOREIGN KEY (`guideID`) REFERENCES `tourguide` (`tourID`) ON DELETE CASCADE;

--
-- Constraints for table `tourguidereview`
--
ALTER TABLE `tourguidereview`
  ADD CONSTRAINT `tourguidereview_ibfk_1` FOREIGN KEY (`tourID`) REFERENCES `tourguide` (`tourID`) ON DELETE CASCADE,
  ADD CONSTRAINT `tourguidereview_ibfk_2` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `touristreview`
--
ALTER TABLE `touristreview`
  ADD CONSTRAINT `touristreview_ibfk_1` FOREIGN KEY (`guideID`) REFERENCES `tourguide` (`tourID`) ON DELETE CASCADE,
  ADD CONSTRAINT `touristreview_ibfk_2` FOREIGN KEY (`touristID`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;

--
-- Constraints for table `tripplan`
--
ALTER TABLE `tripplan`
  ADD CONSTRAINT `tripplan_ibfk_1` FOREIGN KEY (`tripID`) REFERENCES `privatetrip` (`tripID`) ON DELETE CASCADE;

--
-- Constraints for table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`guide_id`) REFERENCES `tourguide` (`tourID`) ON DELETE SET NULL;

--
-- Constraints for table `trip_participants`
--
ALTER TABLE `trip_participants`
  ADD CONSTRAINT `trip_participants_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trip_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `tourist` (`touristID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
