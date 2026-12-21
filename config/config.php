<?php

// local
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'learning_center');


// server 
// define('DB_HOST', '127.0.0.1');
// define('DB_USER', 'smartadm_smarthub');
// define('DB_PASS', 'MYAgnnfCeLyHQBYrVwc4');
// define('DB_NAME', 'smartadm_smarthub');


// სერვერზე ატვირთვისას გახსენით სერვერის BASE_URL და დაკომენტარეთ ლოკალური.
// define('BASE_URL', 'https://smart-admin.com.ge/');
define('BASE_URL', 'http://localhost/educationcodex/');

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
}