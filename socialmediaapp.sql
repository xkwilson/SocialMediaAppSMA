-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 10, 2026 at 06:44 PM
-- Server version: 8.0.46
-- PHP Version: 8.2.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `socialmediaapp`
--

-- --------------------------------------------------------

--
-- Table structure for table `media`
--

CREATE TABLE `media` (
  `media_ID` int NOT NULL,
  `post_ID` int DEFAULT NULL,
  `story_ID` int DEFAULT NULL,
  `media_TYPE` varchar(10) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `media_URL` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `media`
--

INSERT INTO `media` (`media_ID`, `post_ID`, `story_ID`, `media_TYPE`, `media_URL`) VALUES
(1, 1, NULL, 'photo', 'https://cdn.example.com/p/sunset1.jpg'),
(2, 1, NULL, 'photo', 'https://cdn.example.com/p/sunset2.jpg'),
(3, 1, NULL, 'video', 'https://cdn.example.com/p/sunset3.mp4'),
(4, 2, NULL, 'photo', 'https://cdn.example.com/p/trail1.jpg'),
(5, 2, NULL, 'photo', 'https://cdn.example.com/p/trail2.jpg'),
(6, 3, NULL, 'photo', 'https://cdn.example.com/p/lisbon.jpg'),
(7, 4, NULL, 'video', 'https://cdn.example.com/p/workout.mp4'),
(8, 5, NULL, 'photo', 'https://cdn.example.com/p/pr1.jpg'),
(9, 5, NULL, 'photo', 'https://cdn.example.com/p/pr2.jpg'),
(10, 6, NULL, 'photo', 'https://cdn.example.com/p/mealprep.jpg'),
(11, 7, NULL, 'photo', 'https://cdn.example.com/p/pasta1.jpg'),
(12, 7, NULL, 'photo', 'https://cdn.example.com/p/pasta2.jpg'),
(13, 8, NULL, 'photo', 'https://cdn.example.com/p/brunch.jpg'),
(14, 9, NULL, 'video', 'https://cdn.example.com/p/unboxing.mp4'),
(15, 10, NULL, 'photo', 'https://cdn.example.com/p/sketch.jpg'),
(16, 11, NULL, 'photo', 'https://cdn.example.com/p/clutch1.jpg'),
(17, 11, NULL, 'video', 'https://cdn.example.com/p/clutch2.mp4'),
(18, 12, NULL, 'photo', 'https://cdn.example.com/p/setup.jpg'),
(19, 13, NULL, 'photo', 'https://cdn.example.com/p/outfit.jpg'),
(20, 14, NULL, 'video', 'https://cdn.example.com/p/track.mp4'),
(21, 15, NULL, 'photo', 'https://cdn.example.com/p/puppy1.jpg'),
(22, 16, NULL, 'photo', 'https://cdn.example.com/p/walk1.jpg'),
(23, 16, NULL, 'photo', 'https://cdn.example.com/p/walk2.jpg'),
(24, 17, NULL, 'video', 'https://cdn.example.com/p/concert.mp4'),
(25, 18, NULL, 'photo', 'https://cdn.example.com/p/soundcheck.jpg'),
(26, 19, NULL, 'photo', 'https://cdn.example.com/p/guitar.jpg'),
(27, 20, NULL, 'photo', 'https://cdn.example.com/p/recital.jpg'),
(28, 21, NULL, 'photo', 'https://cdn.example.com/p/mountain1.jpg'),
(29, 21, NULL, 'photo', 'https://cdn.example.com/p/mountain2.jpg'),
(30, 22, NULL, 'video', 'https://cdn.example.com/p/lake.mp4'),
(31, 23, NULL, 'photo', 'https://cdn.example.com/p/cake.jpg'),
(32, 24, NULL, 'photo', 'https://cdn.example.com/p/golf.jpg'),
(33, 25, NULL, 'photo', 'https://cdn.example.com/p/shelf1.jpg'),
(34, 25, NULL, 'photo', 'https://cdn.example.com/p/shelf2.jpg'),
(35, 26, NULL, 'video', 'https://cdn.example.com/p/bench.mp4'),
(36, 27, NULL, 'photo', 'https://cdn.example.com/p/coffee.jpg'),
(37, 28, NULL, 'photo', 'https://cdn.example.com/p/camp.jpg'),
(38, 29, NULL, 'photo', 'https://cdn.example.com/p/book.jpg'),
(39, 30, NULL, 'photo', 'https://cdn.example.com/p/kickflip.jpg'),
(40, NULL, 1, 'photo', 'https://cdn.example.com/s/beach.jpg'),
(41, NULL, 2, 'video', 'https://cdn.example.com/s/trail.mp4'),
(42, NULL, 3, 'photo', 'https://cdn.example.com/s/tacos.jpg'),
(43, NULL, 4, 'video', 'https://cdn.example.com/s/gym.mp4'),
(44, NULL, 5, 'photo', 'https://cdn.example.com/s/shake.jpg'),
(45, NULL, 6, 'photo', 'https://cdn.example.com/s/kitchen.jpg'),
(46, NULL, 7, 'photo', 'https://cdn.example.com/s/cat.jpg'),
(47, NULL, 8, 'video', 'https://cdn.example.com/s/review.mp4'),
(48, NULL, 9, 'video', 'https://cdn.example.com/s/stream.mp4'),
(49, NULL, 10, 'photo', 'https://cdn.example.com/s/shoes.jpg'),
(50, NULL, 11, 'photo', 'https://cdn.example.com/s/dog.jpg'),
(51, NULL, 12, 'video', 'https://cdn.example.com/s/stage.mp4'),
(52, NULL, 13, 'photo', 'https://cdn.example.com/s/crowd.jpg'),
(53, NULL, 14, 'video', 'https://cdn.example.com/s/dance.mp4'),
(54, NULL, 15, 'photo', 'https://cdn.example.com/s/sunrise.jpg'),
(55, NULL, 16, 'photo', 'https://cdn.example.com/s/green.jpg'),
(56, NULL, 17, 'video', 'https://cdn.example.com/s/saw.mp4'),
(57, NULL, 18, 'photo', 'https://cdn.example.com/s/tent.jpg'),
(58, NULL, 19, 'photo', 'https://cdn.example.com/s/novel.jpg'),
(59, NULL, 20, 'video', 'https://cdn.example.com/s/skate.mp4');

-- --------------------------------------------------------

--
-- Table structure for table `page`
--

CREATE TABLE `page` (
  `page_ID` int NOT NULL,
  `u_ID` int DEFAULT NULL,
  `bio` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `username` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `page`
--

INSERT INTO `page` (`page_ID`, `u_ID`, `bio`, `username`) VALUES
(1, 1, 'Travel and photography', 'emma_explores'),
(2, 1, 'Food adventures', 'emma_eats'),
(3, 2, 'Fitness and healthy living', 'liam_lifts'),
(4, 3, 'Home cooking recipes', 'olivia_eats'),
(5, 3, 'Pet photography', 'olivia_pets'),
(6, 4, 'Tech reviews and gadgets', 'noah_tech'),
(7, 5, 'Art and illustration', 'ava_draws'),
(8, 6, 'Gaming clips and streams', 'ethan_plays'),
(9, 7, 'Fashion and style', 'sophia_style'),
(10, 8, 'Cars and motorsports', 'mason_motors'),
(11, 9, 'Pets and animals', 'bella_pets'),
(12, 10, 'Music and live shows', 'lucas_live'),
(13, 11, 'Dance and movement', 'mia_moves'),
(14, 12, 'Landscape photography', 'logan_lens'),
(15, 13, 'Baking and desserts', 'amelia_bakes'),
(16, 14, 'Golf and outdoors', 'james_golf'),
(17, 16, 'DIY and woodworking', 'ben_builds'),
(18, 18, 'Hiking and camping', 'elijah_hikes'),
(19, 20, 'Book reviews', 'henry_reads'),
(20, 22, 'Skateboarding clips', 'jack_skates');

-- --------------------------------------------------------

--
-- Table structure for table `post`
--

CREATE TABLE `post` (
  `post_ID` int NOT NULL,
  `u_ID` int DEFAULT NULL,
  `caption` varchar(2200) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post`
--

INSERT INTO `post` (`post_ID`, `u_ID`, `caption`) VALUES
(1, 1, 'Sunset at the beach'),
(2, 1, 'Hiking the coastal trail'),
(3, 1, 'Street food in Lisbon'),
(4, 2, 'Morning workout done'),
(5, 2, 'New personal record'),
(6, 2, 'Meal prep Sunday'),
(7, 3, 'Homemade pasta tonight'),
(8, 3, 'Sunday brunch'),
(9, 4, 'Unboxing the new phone'),
(10, 5, 'Finished this sketch today'),
(11, 6, 'Last night\'s best clutch play'),
(12, 6, 'New gaming setup'),
(13, 7, 'Fall outfit idea'),
(14, 8, 'Weekend at the track'),
(15, 9, 'Meet our new puppy'),
(16, 9, 'Puppy\'s first walk'),
(17, 10, 'Front row at the concert'),
(18, 10, 'Soundcheck backstage'),
(19, 10, 'New guitar day'),
(20, 11, 'Recital rehearsal'),
(21, 12, 'Golden hour in the mountains'),
(22, 12, 'Foggy morning lake'),
(23, 13, 'Chocolate cake from scratch'),
(24, 14, 'Perfect day on the course'),
(25, 16, 'Built a new bookshelf'),
(26, 16, 'Workbench upgrade'),
(27, 17, 'Coffee and a good book'),
(28, 18, 'Campsite by the river'),
(29, 20, 'Currently reading'),
(30, 22, 'Kickflip finally landed');

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `c_ID` int NOT NULL,
  `post_ID` int DEFAULT NULL,
  `u_ID` int DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_comments`
--

INSERT INTO `post_comments` (`c_ID`, `post_ID`, `u_ID`, `timestamp`) VALUES
(1, 1, 2, '2026-11-28 09:15:00'),
(2, 1, 3, '2026-11-28 09:42:10'),
(3, 1, 4, '2026-11-28 10:05:33'),
(4, 1, 2, '2026-11-28 10:30:48'),
(5, 1, 9, '2026-11-28 11:12:05'),
(6, 2, 3, '2026-11-29 14:11:02'),
(7, 2, 5, '2026-11-29 15:30:19'),
(8, 3, 7, '2026-11-29 18:47:55'),
(9, 4, 1, '2026-11-30 07:03:27'),
(10, 4, 6, '2026-11-30 08:22:41'),
(11, 4, 1, '2026-11-30 09:09:05'),
(12, 5, 8, '2026-11-30 12:15:30'),
(13, 6, 3, '2026-11-30 19:40:12'),
(14, 7, 1, '2026-12-01 08:05:44'),
(15, 7, 2, '2026-12-01 08:50:21'),
(16, 8, 10, '2026-12-01 13:27:36'),
(17, 9, 12, '2026-12-01 16:14:59'),
(18, 11, 2, '2026-12-02 10:38:17'),
(19, 11, 13, '2026-12-02 11:02:50'),
(20, 12, 1, '2026-12-02 14:41:23'),
(21, 13, 9, '2026-12-02 17:18:09'),
(22, 15, 4, '2026-12-03 09:25:33'),
(23, 16, 2, '2026-12-03 12:44:18'),
(24, 17, 11, '2026-12-03 20:10:07'),
(25, 17, 14, '2026-12-03 21:33:52'),
(26, 18, 2, '2026-12-04 08:08:08'),
(27, 20, 16, '2026-12-04 11:55:40'),
(28, 21, 1, '2026-12-04 15:20:14'),
(29, 22, 17, '2026-12-05 09:47:29'),
(30, 24, 2, '2026-12-05 13:31:03'),
(31, 25, 18, '2026-12-05 16:59:46'),
(32, 27, 20, '2026-12-06 10:12:35'),
(33, 28, 1, '2026-12-06 14:26:58'),
(34, 29, 21, '2026-12-06 18:03:21'),
(35, 29, 22, '2026-12-06 19:45:00');

-- --------------------------------------------------------

--
-- Table structure for table `story`
--

CREATE TABLE `story` (
  `story_ID` int NOT NULL,
  `u_ID` int DEFAULT NULL,
  `page_ID` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `story`
--

INSERT INTO `story` (`story_ID`, `u_ID`, `page_ID`) VALUES
(1, 1, 1),
(2, 1, 1),
(3, 1, 2),
(4, 2, 3),
(5, 2, 3),
(6, 3, 4),
(7, 3, 5),
(8, 4, 6),
(9, 6, 8),
(10, 7, 9),
(11, 9, 11),
(12, 10, 12),
(13, 10, 12),
(14, 11, 13),
(15, 12, 14),
(16, 14, 16),
(17, 16, 17),
(18, 18, 18),
(19, 20, 19),
(20, 22, 20);

-- --------------------------------------------------------

--
-- Table structure for table `story_comments`
--

CREATE TABLE `story_comments` (
  `c_ID` int NOT NULL,
  `story_ID` int DEFAULT NULL,
  `u_ID` int DEFAULT NULL,
  `timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `story_comments`
--

INSERT INTO `story_comments` (`c_ID`, `story_ID`, `u_ID`, `timestamp`) VALUES
(1, 1, 2, '2026-12-01 07:45:12'),
(2, 1, 3, '2026-12-01 08:10:30'),
(3, 1, 4, '2026-12-01 08:55:44'),
(4, 2, 2, '2026-12-01 12:33:08'),
(5, 2, 5, '2026-12-01 13:50:44'),
(6, 4, 1, '2026-12-02 09:05:21'),
(7, 4, 3, '2026-12-02 10:27:36'),
(8, 5, 1, '2026-12-02 11:14:59'),
(9, 6, 1, '2026-12-03 07:38:17'),
(10, 6, 7, '2026-12-03 08:02:50'),
(11, 6, 9, '2026-12-03 09:41:23'),
(12, 7, 2, '2026-12-03 15:20:11'),
(13, 9, 10, '2026-12-04 10:05:37'),
(14, 10, 4, '2026-12-04 12:48:02'),
(15, 12, 2, '2026-12-04 19:30:15'),
(16, 12, 9, '2026-12-04 20:12:48'),
(17, 13, 11, '2026-12-05 08:16:29'),
(18, 14, 3, '2026-12-05 11:59:03'),
(19, 15, 1, '2026-12-05 14:35:41'),
(20, 17, 2, '2026-12-06 09:21:57'),
(21, 18, 12, '2026-12-06 13:44:10'),
(22, 19, 21, '2026-12-06 17:08:26');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `u_ID` int NOT NULL,
  `name` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`u_ID`, `name`, `email`, `password`) VALUES
(1, 'Emma Carter', 'emma.carter@example.com', 'hash_a1f3c9'),
(2, 'Liam Johnson', 'liam.johnson@example.com', 'hash_b2e4d8'),
(3, 'Olivia Smith', 'olivia.smith@example.com', 'hash_c3d5e7'),
(4, 'Noah Williams', 'noah.williams@example.com', 'hash_d4c6f6'),
(5, 'Ava Brown', 'ava.brown@example.com', 'hash_e5b7a5'),
(6, 'Ethan Davis', 'ethan.davis@example.com', 'hash_f6a8b4'),
(7, 'Sophia Miller', 'sophia.miller@example.com', 'hash_a7z9c3'),
(8, 'Mason Wilson', 'mason.wilson@example.com', 'hash_b8y0d2'),
(9, 'Isabella Moore', 'isabella.moore@example.com', 'hash_c9x1e1'),
(10, 'Lucas Taylor', 'lucas.taylor@example.com', 'hash_d0w2f0'),
(11, 'Mia Anderson', 'mia.anderson@example.com', 'hash_e1v3a9'),
(12, 'Logan Thomas', 'logan.thomas@example.com', 'hash_f2u4b8'),
(13, 'Amelia Jackson', 'amelia.jackson@example.com', 'hash_a3t5c7'),
(14, 'James White', 'james.white@example.com', 'hash_b4s6d6'),
(15, 'Harper Harris', 'harper.harris@example.com', 'hash_c5r7e5'),
(16, 'Benjamin Martin', 'benjamin.martin@example.com', 'hash_d6q8f4'),
(17, 'Evelyn Thompson', 'evelyn.thompson@example.com', 'hash_e7p9a3'),
(18, 'Elijah Garcia', 'elijah.garcia@example.com', 'hash_f8o0b2'),
(19, 'Abigail Martinez', 'abigail.martinez@example.com', 'hash_a9n1c1'),
(20, 'Henry Robinson', 'henry.robinson@example.com', 'hash_b0m2d0'),
(21, 'Emily Clark', 'emily.clark@example.com', 'hash_c1l3e9'),
(22, 'Jack Rodriguez', 'jack.rodriguez@example.com', 'hash_d2k4f8'),
(23, 'Ella Lewis', 'ella.lewis@example.com', 'hash_e3j5a7'),
(24, 'Owen Lee', 'owen.lee@example.com', 'hash_f4i6b6'),
(25, 'Grace Walker', 'grace.walker@example.com', 'hash_a5h7c5');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `media`
--
ALTER TABLE `media`
  ADD PRIMARY KEY (`media_ID`),
  ADD KEY `post_ID` (`post_ID`),
  ADD KEY `story_ID` (`story_ID`);

--
-- Indexes for table `page`
--
ALTER TABLE `page`
  ADD PRIMARY KEY (`page_ID`),
  ADD KEY `u_ID` (`u_ID`);

--
-- Indexes for table `post`
--
ALTER TABLE `post`
  ADD PRIMARY KEY (`post_ID`),
  ADD KEY `u_ID` (`u_ID`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`c_ID`),
  ADD KEY `post_ID` (`post_ID`),
  ADD KEY `u_ID` (`u_ID`);

--
-- Indexes for table `story`
--
ALTER TABLE `story`
  ADD PRIMARY KEY (`story_ID`),
  ADD KEY `u_ID` (`u_ID`),
  ADD KEY `page_ID` (`page_ID`);

--
-- Indexes for table `story_comments`
--
ALTER TABLE `story_comments`
  ADD PRIMARY KEY (`c_ID`),
  ADD KEY `story_ID` (`story_ID`),
  ADD KEY `u_ID` (`u_ID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`u_ID`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `media`
--
ALTER TABLE `media`
  ADD CONSTRAINT `media_ibfk_1` FOREIGN KEY (`post_ID`) REFERENCES `post` (`post_ID`),
  ADD CONSTRAINT `media_ibfk_2` FOREIGN KEY (`story_ID`) REFERENCES `story` (`story_ID`);

--
-- Constraints for table `page`
--
ALTER TABLE `page`
  ADD CONSTRAINT `page_ibfk_1` FOREIGN KEY (`u_ID`) REFERENCES `user` (`u_ID`);

--
-- Constraints for table `post`
--
ALTER TABLE `post`
  ADD CONSTRAINT `post_ibfk_1` FOREIGN KEY (`u_ID`) REFERENCES `user` (`u_ID`);

--
-- Constraints for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_ID`) REFERENCES `post` (`post_ID`),
  ADD CONSTRAINT `post_comments_ibfk_2` FOREIGN KEY (`u_ID`) REFERENCES `user` (`u_ID`);

--
-- Constraints for table `story`
--
ALTER TABLE `story`
  ADD CONSTRAINT `story_ibfk_1` FOREIGN KEY (`u_ID`) REFERENCES `user` (`u_ID`),
  ADD CONSTRAINT `story_ibfk_2` FOREIGN KEY (`page_ID`) REFERENCES `page` (`page_ID`);

--
-- Constraints for table `story_comments`
--
ALTER TABLE `story_comments`
  ADD CONSTRAINT `story_comments_ibfk_1` FOREIGN KEY (`story_ID`) REFERENCES `story` (`story_ID`),
  ADD CONSTRAINT `story_comments_ibfk_2` FOREIGN KEY (`u_ID`) REFERENCES `user` (`u_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
