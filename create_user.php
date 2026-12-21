<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/Core/Database.php';

try {
    // $db = Database::getInstance();
    // $email = 'admin@center.ge';
    // $password = 'admin123456'; // თქვენი ახალი პაროლი
    // $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

     $db = Database::getInstance();
    $email = 'admin@smarthub.ge';
    $password = 'admin123456'; // თქვენი ახალი პაროლი
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // ვამოწმებთ არსებობს თუ არა იუზერი
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // თუ არსებობს, ვუახლებთ პაროლს
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $user['id']]);
        echo "მომხმარებლის პაროლი წარმატებით განახლდა. ახალი პაროლია: " . $password;
    } else {
        // თუ არ არსებობს, ვამატებთ ახალს
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES ('Admin', ?, ?, 'admin')");
        $stmt->execute([$email, $hashedPassword]);
        echo "ახალი ადმინისტრატორი შეიქმნა. მეილი: $email, პაროლი: $password";
    }
} catch (Exception $e) {
    die("შეცდომა: " . $e->getMessage());
}
?>