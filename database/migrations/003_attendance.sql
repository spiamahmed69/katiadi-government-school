-- কটিয়াদি সরকারি স্কুল — migration 003 (2026-12-02)
-- শিক্ষক ড্যাশবোর্ডের হাজিরা নেওয়ার জন্য attendance টেবিল।
-- লাইভ ডাটাবেজে (phpMyAdmin > if0_43475595_katiadi_school > Import) একবার চালান।
-- CREATE TABLE IF NOT EXISTS + UNIQUE KEY — দুবার চালালেও নিরাপদ।
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `att_date` date NOT NULL,
  `class` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL DEFAULT '',
  `subject` varchar(100) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'present',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `att_unique` (`att_date`, `class`, `section`, `subject`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
