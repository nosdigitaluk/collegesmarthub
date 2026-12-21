
<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


session_start();

require_once __DIR__ . '/../config/config.php';

spl_autoload_register(function ($class) {
    $base = __DIR__ . '/../';
    $paths = [
        $base . 'app/Core/' . $class . '.php',
        $base . 'app/Controllers/' . $class . '.php',
        $base . 'app/Models/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

$router = new Router();
$router->dispatch();
