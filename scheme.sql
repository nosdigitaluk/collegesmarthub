-- ============================================================
-- სასწავლო ცენტრის მართვის სისტემის მონაცემთა ბაზის სქემა (2026)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `755927_smarthub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `755927_smarthub`;

-- 1. მომხმარებლების ცხრილი (ავტორიზაციისა და როლებისთვის)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher') DEFAULT 'teacher',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. მასწავლებლების ცხრილი (მიბმულია იუზერზე და აქვს დინამიური ფასი)
CREATE TABLE IF NOT EXISTS `teachers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNIQUE NULL,
    `name` VARCHAR(100) NOT NULL,
    `subject` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL, -- პაროლი ინახება users ცხრილში და აქ ზედმეტია
    `price_per_month` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. ჯგუფების ცხრილი (მიბმულია მასწავლებელზე)
CREATE TABLE IF NOT EXISTS `groups` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `group_name` VARCHAR(100) NOT NULL,
    `teacher_id` INT,
    `session_limit` INT DEFAULT 8,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. სტუდენტების ცხრილი (უნიკალური პირადი ნომრით და მიბმულია კონკრეტულ ჯგუფზე)
CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `personal_id` VARCHAR(11) UNIQUE NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100),
    `group_id` INT,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `sessions_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- მოსწავლის კურსები და თითოეულ კურსზე ინდივიდუალური გაკვეთილის ფასი
CREATE TABLE IF NOT EXISTS `student_groups` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `group_id` INT NOT NULL,
    `lesson_price` DECIMAL(10, 2) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_student_group` (`student_id`, `group_id`),
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `student_group_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `group_id` INT NULL,
    `group_name` VARCHAR(100) NOT NULL,
    `action` VARCHAR(30) NOT NULL,
    `old_price` DECIMAL(10, 2) NULL,
    `new_price` DECIMAL(10, 2) NULL,
    `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. დასწრების ჟურნალის ცხრილი (marked_by_user_id აფიქსირებს ვინ მონიშნა - ადმინმა თუ მასწავლებელმა)
CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `group_id` INT NOT NULL,
    `lesson_date` DATE NOT NULL,
    `is_present` TINYINT(1) NOT NULL,
    `marked_by_user_id` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`marked_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `unique_attendance` (`student_id`, `group_id`, `lesson_date`)
) ENGINE=InnoDB;

-- 6. ფიქსირებული წინასწარი გადახდების ისტორია თვეების მიხედვით
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `payment_month` VARCHAR(7) NOT NULL, -- ფორმატი: '2026-06'
    `payment_date` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_student_month` (`student_id`, `payment_month`)
) ENGINE=InnoDB;

-- ============================================================
-- საწყისი მონაცემები ტესტირებისთვის
-- ============================================================

-- ნაგულისხმევი ადმინისტრატორი (პაროლი: admin123)
INSERT INTO `users` (`name`, `email`, `password`, `role`) 
VALUES ('Admin', 'admin@smarthub.com', '$2y$10$gHFe1gI7x/B2e8lVl4mQeey7s1vQZp9kK8cZ6WpZ9mKj8Kj8Kj8Kj', 'admin')
ON DUPLICATE KEY UPDATE `id`=`id`;
