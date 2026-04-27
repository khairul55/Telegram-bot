<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'earning_bot');
define('DB_USER', 'root');
define('DB_PASS', '');

// PDO Connection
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

// Get setting from database
function getSetting($key) {
    $db = getDB();
    $stmt = $db->prepare("SELECT `value` FROM `settings` WHERE `key_name` = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : null;
}

// Update setting
function updateSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE `settings` SET `value` = ? WHERE `key_name` = ?");
    return $stmt->execute([$value, $key]);
}

// Bot token from database
function getBotToken() {
    return getSetting('bot_token');
}
