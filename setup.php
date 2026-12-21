<?php
// 1. საქაღალდეების სტრუქტურის შექმნა
$directories = [
    'app/Controllers',
    'app/Models',
    'app/Core',
    'views/layouts',
    'views/auth',
    'views/dashboard',
    'views/students',
    'views/groups',
    'public/css',
    'public/js',
    'config'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// 2. კონფიგურაცია
$configFile = 'config/config.php';
if (!file_exists($configFile)) {
    $configContent = "<?php\n" .
        "define('DB_HOST', 'localhost');\n" .
        "define('DB_USER', 'root');\n" .
        "define('DB_PASS', '');\n" .
        "define('DB_NAME', 'learning_center');\n" .
        "define('BASE_URL', 'http://localhost/educationcodex/');\n"; // შევცვალე შენი საქაღალდის სახელით
    file_put_contents($configFile, $configContent);
}

require_once $configFile;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE " . DB_NAME);
    echo "მონაცემთა ბაზა მზად არის.\n";

    // 3. ცხრილების შექმნა (შესწორებული groups-ის დარეზერვებული სიტყვა)
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'teacher') DEFAULT 'teacher',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNIQUE NULL,
        name VARCHAR(100) NOT NULL,
        subject VARCHAR(100) NOT NULL DEFAULT '',
        -- password VARCHAR(255) NOT NULL DEFAULT '', -- პაროლი ინახება users ცხრილში და აქ ზედმეტია
        price_per_month DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS `groups` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(100) NOT NULL,
        teacher_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        personal_id VARCHAR(11) UNIQUE NOT NULL,
        full_name VARCHAR(150) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        email VARCHAR(100),
        group_id INT,
        status ENUM('active', 'inactive') DEFAULT 'active',
        sessions_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        group_id INT NOT NULL,
        lesson_date DATE NOT NULL,
        is_present TINYINT(1) NOT NULL,
        marked_by_user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
        FOREIGN KEY (marked_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
        UNIQUE KEY unique_attendance (student_id, group_id, lesson_date)
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        payment_month VARCHAR(7) NOT NULL,
        payment_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        UNIQUE KEY unique_student_month (student_id, payment_month)
    ) ENGINE=InnoDB;
    ";

    $pdo->exec($sql);
    echo "სტრუქტურა წარმატებით განახლდა (ცხრილები შეიქმნა)!\n";

    // სატესტო ადმინის ჩამატება (პაროლი: admin123)
    $checkUser = $pdo->query("SELECT id FROM users WHERE email = 'admin@center.ge'")->fetch();
    if (!$checkUser) {
        $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $pdo->exec("INSERT INTO users (name, email, password, role) VALUES ('Admin', 'admin@center.ge', '$hashedPassword', 'admin')");
        echo "სატესტო ადმინი შექმნილია: admin@center.ge / admin123\n";
    }

} catch (PDOException $e) {
    die("შეცდომა სეტაფის დროს: " . $e->getMessage() . "\n");
}
?>