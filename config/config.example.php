<?php



if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Veterinária Express');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'America/Bahia');
date_default_timezone_set(APP_TIMEZONE);



define('DB_HOST', 'localhost');
define('DB_NAME', 'SEU_BANCO');
define('DB_USER', 'SEU_USUARIO');
define('DB_PASS', 'SUA_SENHA');
define('DB_CHARSET', 'utf8mb4');



define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');



define('CSRF_KEY', 'ALTERE_ESTA_CHAVE');
