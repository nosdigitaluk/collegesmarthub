<?php

class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
            // სერვერზე აუცილებლად დააკომენტარეთ, რომ თავიდან აიცილოთ 500 შეცდომა
            // self::ensureSchema(self::$instance);
        }

        return self::$instance;
    }

    private static function ensureSchema(PDO $db): void
    {
        self::addColumnIfMissing($db, 'teachers', 'user_id', 'INT UNIQUE NULL');

        if (self::columnExists($db, 'teachers', 'subject_id')) {
            try {
                // Drop the foreign key constraint first before removing the column
                $db->exec("ALTER TABLE `teachers` DROP FOREIGN KEY `teachers_ibfk_2` ");
            } catch (PDOException $e) {
                // Ignore if the constraint name is different or already removed
            }
            $db->exec("ALTER TABLE `teachers` DROP COLUMN `subject_id` ");
        }

        self::addColumnIfMissing($db, 'teachers', 'name', 'VARCHAR(100) NOT NULL DEFAULT ""');
        self::addColumnIfMissing($db, 'teachers', 'subject', 'VARCHAR(100) NOT NULL DEFAULT ""');
        self::addColumnIfMissing($db, 'teachers', 'price_per_month', 'DECIMAL(10, 2) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($db, 'teachers', 'password', 'VARCHAR(255) NOT NULL DEFAULT ""');

        self::addColumnIfMissing($db, 'groups', 'group_name', 'VARCHAR(100) NOT NULL DEFAULT ""');
        self::addColumnIfMissing($db, 'groups', 'session_limit', 'INT DEFAULT 8');
        self::addColumnIfMissing($db, 'students', 'full_name', 'VARCHAR(150) NOT NULL DEFAULT ""');
        self::addColumnIfMissing($db, 'students', 'sessions_count', 'INT DEFAULT 0');
        self::addColumnIfMissing($db, 'students', 'created_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
        self::addColumnIfMissing($db, 'attendance', 'group_id', 'INT NULL');
        self::addColumnIfMissing($db, 'attendance', 'lesson_date', 'DATE NULL');
        self::addColumnIfMissing($db, 'attendance', 'is_present', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($db, 'attendance', 'marked_by_user_id', 'INT NULL');

        $db->exec('CREATE TABLE IF NOT EXISTS student_groups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            group_id INT NOT NULL,
            lesson_price DECIMAL(10, 2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_student_group (student_id, group_id),
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->exec('CREATE TABLE IF NOT EXISTS student_group_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            group_id INT NULL,
            group_name VARCHAR(100) NOT NULL,
            action VARCHAR(30) NOT NULL,
            old_price DECIMAL(10, 2) NULL,
            new_price DECIMAL(10, 2) NULL,
            changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->exec('INSERT IGNORE INTO student_groups (student_id, group_id, lesson_price)
            SELECT s.id, s.group_id, COALESCE(t.price_per_month, 0)
            FROM students s JOIN `groups` g ON g.id = s.group_id
            LEFT JOIN teachers t ON t.id = g.teacher_id WHERE s.group_id IS NOT NULL');
        $db->exec('INSERT INTO student_group_history (student_id, group_id, group_name, action, old_price, new_price)
            SELECT sg.student_id, sg.group_id, g.group_name, "added", NULL, sg.lesson_price
            FROM student_groups sg JOIN `groups` g ON g.id = sg.group_id
            WHERE NOT EXISTS (SELECT 1 FROM student_group_history h WHERE h.student_id = sg.student_id AND h.group_id = sg.group_id AND h.action = "added")');

        // 1. ვასუფთავებთ ნებისმიერ შეზღუდვას, რომელიც უშლის ხელს დასწრების მრავალჯერად ათვლას
        try {
            // ვცდილობთ წავშალოთ Foreign Key-ები, რომლებიც ბლოკავს ინდექსების წაშლას
            $db->exec("ALTER TABLE `attendance` DROP FOREIGN KEY `attendance_ibfk_1` ");
            $db->exec("ALTER TABLE `attendance` DROP INDEX `student_id` ");
        } catch (Exception $e) {}

        try {
            $db->exec("ALTER TABLE `attendance` DROP INDEX `attendance_student_id_unique` ");
        } catch (Exception $e) {}

        // რე-ავტომატიზაცია: ვაბრუნებთ Foreign Key-ს სწორად
        try {
            $db->exec("ALTER TABLE `attendance` ADD CONSTRAINT `attendance_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE");
        } catch (Exception $e) {}

        // 2. ვქმნით სწორ კომპოზიტურ ინდექსს (სტუდენტი + ჯგუფი + თარიღი)
        $stmt = $db->query("SHOW INDEX FROM `attendance` WHERE Key_name = 'unique_attendance'");
        $indexes = $stmt->fetchAll();
        if (count($indexes) < 3) {
            try {
                $db->exec("ALTER TABLE `attendance` DROP INDEX `unique_attendance` ");
            } catch (Exception $e) {}
            $db->exec("ALTER TABLE `attendance` ADD UNIQUE KEY `unique_attendance` (`student_id`, `group_id`, `lesson_date`) ");
        }

        // Ensure payments table columns and correct types
        self::addColumnIfMissing($db, 'payments', 'payment_month', 'VARCHAR(7) NOT NULL');
        self::addColumnIfMissing($db, 'payments', 'amount', 'DECIMAL(10, 2) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($db, 'payments', 'payment_date', 'DATE NOT NULL');

        // Fix incorrect column type for payment_month if it was created as DATE
        $stmt = $db->query("SHOW COLUMNS FROM `payments` LIKE 'payment_month'");
        $columnInfo = $stmt->fetch();
        if ($columnInfo && stripos($columnInfo['Type'], 'date') !== false) {
            $db->exec("ALTER TABLE `payments` MODIFY COLUMN `payment_month` VARCHAR(7) NOT NULL");
        }

        if (self::columnExists($db, 'payments', 'group_id')) {
            foreach (['payments_ibfk_1', 'payments_ibfk_2', 'payments_ibfk_3'] as $fk) {
                try {
                    $db->exec("ALTER TABLE `payments` DROP FOREIGN KEY `$fk` ");
                } catch (PDOException $e) {
                    // Ignore if the constraint name is different or already removed
                }
            }
            $db->exec("ALTER TABLE `payments` DROP COLUMN `group_id` ");
        }

        if (self::columnExists($db, 'payments', 'received_by')) {
            foreach (['payments_ibfk_1', 'payments_ibfk_2', 'payments_ibfk_3', 'payments_ibfk_4'] as $fk) {
                try {
                    $db->exec("ALTER TABLE `payments` DROP FOREIGN KEY `$fk` ");
                } catch (PDOException $e) {
                    // Ignore if the constraint name is different or already removed
                }
            }
            $db->exec("ALTER TABLE `payments` DROP COLUMN `received_by` ");
        }

        // უზრუნველყოფს, რომ გადახდების ცხრილს ჰქონდეს უნიკალურობის შეზღუდვა დუბლიკატების თავიდან ასაცილებლად
        $stmt = $db->query("SHOW INDEX FROM `payments` WHERE Key_name = 'unique_student_month'");
        if (!$stmt->fetch()) {
            // Delete older duplicates before adding the unique constraint
            $db->exec("DELETE p1 FROM payments p1
                       INNER JOIN payments p2 
                       WHERE p1.id < p2.id 
                       AND p1.student_id = p2.student_id 
                       AND p1.payment_month = p2.payment_month");
            $db->exec("ALTER TABLE `payments` ADD UNIQUE KEY `unique_student_month` (`student_id`, `payment_month`)");
        }

        if (self::columnExists($db, 'attendance', 'lesson_id')) {
            foreach (['attendance_ibfk_1', 'attendance_ibfk_2', 'attendance_ibfk_3'] as $fk) {
                try {
                    $db->exec("ALTER TABLE `attendance` DROP FOREIGN KEY `$fk` ");
                } catch (PDOException $e) {
                    // Ignore if constraint doesn't exist under this name
                }
            }
            $db->exec("ALTER TABLE `attendance` DROP COLUMN `lesson_id` ");
        }

        if (self::columnExists($db, 'attendance', 'marked_by')) {
            foreach (['attendance_ibfk_1', 'attendance_ibfk_2', 'attendance_ibfk_3', 'attendance_ibfk_4'] as $fk) {
                try {
                    $db->exec("ALTER TABLE `attendance` DROP FOREIGN KEY `$fk` ");
                } catch (PDOException $e) {
                    // Ignore if constraint name is different or doesn't exist
                }
            }
            $db->exec("ALTER TABLE `attendance` DROP COLUMN `marked_by` ");
        }

        if (self::columnExists($db, 'groups', 'subject_id')) {
            try {
                // Attempt to drop the foreign key if it exists (names are often auto-generated)
                $db->exec("ALTER TABLE `groups` DROP FOREIGN KEY `groups_ibfk_1` ");
            } catch (PDOException $e) {
                // Ignore if the constraint name is different or already removed
            }
            try {
                $db->exec("ALTER TABLE `groups` DROP FOREIGN KEY `groups_ibfk_2` ");
            } catch (PDOException $e) {
                // Ignore
            }
            $db->exec("ALTER TABLE `groups` DROP COLUMN `subject_id` ");
        }

        if (self::columnExists($db, 'teachers', 'monthly_fee')) {
            $db->exec('UPDATE teachers SET price_per_month = monthly_fee WHERE price_per_month = 0');
            $db->exec('ALTER TABLE `teachers` DROP COLUMN `monthly_fee`');
        }

        if (self::columnExists($db, 'users', 'name')) {
            $db->exec(
                'UPDATE teachers t
                 INNER JOIN users u ON u.id = t.user_id
                 SET t.name = u.name
                 WHERE t.name = ""'
            );
        }

        if (self::columnExists($db, 'groups', 'name')) {
            $db->exec('UPDATE `groups` SET group_name = name WHERE group_name = "" OR group_name IS NULL');
            $db->exec('ALTER TABLE `groups` DROP COLUMN `name`');
        }

        if (self::columnExists($db, 'students', 'first_name') && self::columnExists($db, 'students', 'last_name')) {
            $db->exec('UPDATE students SET full_name = TRIM(CONCAT(first_name, " ", last_name)) WHERE full_name = "" OR full_name IS NULL');
            $db->exec('ALTER TABLE `students` DROP COLUMN `first_name`, DROP COLUMN `last_name`');
        }

        if (self::columnExists($db, 'students', 'registered_at')) {
            $db->exec('UPDATE students SET created_at = registered_at WHERE created_at IS NULL');
            $db->exec('ALTER TABLE `students` DROP COLUMN `registered_at`');
        }

        // უზრუნველყოფს საწყისი ადმინისტრატორის არსებობას
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute(['admin@smarthub.com']);
        if (!$stmt->fetch()) {
            $pass = password_hash('admin123', PASSWORD_BCRYPT);
            $stmtInsert = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmtInsert->execute(['Admin', 'admin@smarthub.com', $pass, 'admin']);
        }
    }

    private static function addColumnIfMissing(PDO $db, string $table, string $column, string $definition): void
    {
        if (!self::columnExists($db, $table, $column)) {
            $db->exec("ALTER TABLE `$table` ADD `$column` $definition");
        }
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        $stmt = $db->query("SHOW COLUMNS FROM `$table` LIKE " . $db->quote($column));
        return (bool) $stmt->fetch();
    }
}