<?php
// config/db.php — Connexion PDO singleton
// XAMPP : localhost, root, sans mot de passe, base homefix_express
if (!ob_get_level()) ob_start();

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'homefix_express');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

define('BASE_PATH', dirname(__DIR__)); // racine du projet
if (!defined('BASE_URL')) {
    $baseUrlFromEnv = getenv('BASE_URL');
    if ($baseUrlFromEnv) {
        define('BASE_URL', rtrim($baseUrlFromEnv, '/'));
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $parts = explode('/', trim($scriptName, '/'));
        $projectFolder = $parts[0] ?? '';
        define('BASE_URL', $projectFolder ? '/' . $projectFolder : '');
    }
}

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log l'erreur sans exposer les détails
            $logDir = BASE_PATH . '/logs';
            if (!is_dir($logDir)) mkdir($logDir, 0755, true);
            file_put_contents(
                $logDir . '/errors.log',
                '[' . date('Y-m-d H:i:s') . '] DB Error: ' . $e->getMessage() . PHP_EOL,
                FILE_APPEND
            );
            
            // Rediriger vers la page 500
            if (file_exists(BASE_PATH . '/errors/500.php')) {
                include BASE_PATH . '/errors/500.php';
            } else {
                http_response_code(500);
                die('Erreur de connexion à la base de données.');
            }
            exit;
        }
    }
    return $pdo;
}
