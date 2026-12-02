-- কটিয়াদি সরকারি স্কুল — migration 002 (2026-12-02)
-- লাইভ ডাটাবেজে (phpMyAdmin > if0_43475595_katiadi_school > Import) একবার চালান।
-- নতুন ছবির কলাম + যোগাযোগ বার্তার পঠিত/উত্তর নোট।
-- ADD COLUMN IF NOT EXISTS (MariaDB) — আগেই থাকলে চুপচাপ বাদ যাবে, তাই দুবার চালালেও নিরাপদ।
ALTER TABLE `teachers` ADD COLUMN IF NOT EXISTS `photo` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `messages` ADD COLUMN IF NOT EXISTS `photo` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `notices` ADD COLUMN IF NOT EXISTS `image` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `events` ADD COLUMN IF NOT EXISTS `image` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `contacts` ADD COLUMN IF NOT EXISTS `is_read` tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `contacts` ADD COLUMN IF NOT EXISTS `reply_note` text;
-- হিরো ছবির site_texts চাবি (না থাকলে যোগ হবে; থাকলে বাদ যাবে)
INSERT INTO `site_texts` (`grp`, `key`, `value`, `label`, `sort_order`)
SELECT 'hero', 'hero_image', 'hero.jpg', 'হিরো ছবি — ImgBB লিংক বা ফাইলের নাম', 12
WHERE NOT EXISTS (SELECT 1 FROM `site_texts` WHERE `key` = 'hero_image');
