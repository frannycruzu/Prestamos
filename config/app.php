<?php
// Configuración general: carga el archivo .env una sola vez y define BASE_URL.
if (!defined('APP_CONFIG_CARGADA')) {
    define('APP_CONFIG_CARGADA', true);

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
    }

    // Carpeta donde está instalado el sistema dentro del servidor web.
    // Ej.: http://localhost/sistema-prestamos  ->  '/sistema-prestamos'
    $baseUrl = $_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL') ?: '/sistema-prestamos';
    define('BASE_URL', rtrim($baseUrl, '/'));

    date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Santo_Domingo');
}
