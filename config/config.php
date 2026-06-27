<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'safegrow');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'SafeGrow');
define('SITE_URL', 'http://localhost/safegrow');

define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('PDF_PATH', __DIR__ . '/../assets/pdf/');

define('DEFAULT_RETURN_RATE', 9.00);
define('PAYOUT_DAY', 1);
define('WITHDRAWAL_DAYS', 2);

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}
