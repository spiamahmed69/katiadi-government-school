-- কটিয়াদি সরকারি স্কুল — migration 004 (2026-12-02)
-- ১৪টি নতুন ফিচারের টেবিল/কলাম (Student ID, Seating, Correction, PTM, Diary,
-- Inventory, Dispatch, Tour, Search/PWA-তে কোনো টেবিল লাগে না)।
-- লাইভ ডাটাবেজে (phpMyAdmin > if0_43475595_katiadi_school > Import) একবার চালান।
-- CREATE TABLE IF NOT EXISTS + ADD COLUMN IF NOT EXISTS — দুবার চালালেও নিরাপদ।
ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `student_code` varchar(32) NOT NULL DEFAULT '';
UPDATE `students` SET `student_code` = `register_no` WHERE `student_code` = '' AND `register_no` <> '';

CREATE TABLE IF NOT EXISTS `seating_rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam` varchar(100) NOT NULL,
  `class` varchar(10) NOT NULL,
  `room_name` varchar(100) NOT NULL,
  `rows` int(11) NOT NULL DEFAULT 5,
  `cols` int(11) NOT NULL DEFAULT 6,
  `capacity` int(11) NOT NULL DEFAULT 30,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `seating_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam` varchar(100) NOT NULL,
  `class` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL DEFAULT '',
  `room_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `seat_no` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `seat_unique` (`exam`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `correction_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tracking_code` varchar(20) NOT NULL,
  `exam` varchar(100) NOT NULL,
  `year` varchar(10) NOT NULL,
  `class` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL DEFAULT '',
  `roll` varchar(10) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `problem` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `note` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `track_unique` (`tracking_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ptm_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `event_date` date NOT NULL,
  `description` text,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ptm_slots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `slot_time` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ptm_bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slot_id` int(11) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `class` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL DEFAULT '',
  `roll` varchar(10) NOT NULL,
  `guardian_name` varchar(100) NOT NULL,
  `guardian_phone` varchar(30) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slot_unique` (`slot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `diary_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL DEFAULT '',
  `entry_date` date NOT NULL,
  `homework` text,
  `classwork` text,
  `remarks` text,
  `created_by` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'সাধারণ',
  `quantity` int(11) NOT NULL DEFAULT 0,
  `threshold` int(11) NOT NULL DEFAULT 5,
  `condition` varchar(50) NOT NULL DEFAULT 'ভালো',
  `location` varchar(100) NOT NULL DEFAULT '',
  `purchase_date` date DEFAULT NULL,
  `price` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `dispatch_register` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dispatch_no` varchar(30) NOT NULL,
  `disp_date` date NOT NULL,
  `subject` varchar(200) NOT NULL,
  `from_name` varchar(150) NOT NULL DEFAULT '',
  `to_name` varchar(150) NOT NULL DEFAULT '',
  `type` varchar(10) NOT NULL DEFAULT 'out',
  `file_link` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `disp_unique` (`dispatch_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tour_stops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` text,
  `image` varchar(255) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
