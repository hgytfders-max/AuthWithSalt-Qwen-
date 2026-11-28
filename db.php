<?php
/**
 * Подключение к базе данных
 * Поддерживает переменные окружения (для Docker) и локальную разработку
 */

// Получаем настройки из переменных окружения или используем значения по умолчанию
$host     = getenv('DB_HOST') ?: '127.0.0.1';
$db       = getenv('DB_NAME') ?: 'auth_system';
$user     = getenv('DB_USER') ?: 'root';
$pass     = getenv('DB_PASS') ?: '';
$charset  = 'utf8mb4';
$port     = getenv('DB_PORT') ?: '3306';

// DSN строка для подключения
$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";

// Настройки PDO
$options = [
    // Режим ошибок: выбрасывать исключения
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    
    // Режим получения данных: ассоциативные массивы
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // Отключаем эмуляцию подготовленных запросов (настоящая защита от SQL-инъекций)
    PDO::ATTR_EMULATE_PREPARES => false,
    
    // Таймаут подключения (5 секунд)
    PDO::ATTR_TIMEOUT => 5,
];

try {
    // Создаём подключение
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Дополнительные настройки для MySQL
    $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    
} catch (\PDOException $e) {
    // Для API возвращаем JSON
    if (php_sapi_name() !== 'cli' && strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => 'Database connection failed',
            'message' => 'Не удалось подключиться к базе данных'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        // Для обычного вывода показываем ошибку
        die("Ошибка подключения к БД: " . $e->getMessage());
    }
    exit;
}

// Функция для проверки соединения (опционально)
function checkDatabaseConnection($pdo) {
    try {
        $pdo->query("SELECT 1");
        return true;
    } catch (\PDOException $e) {
        return false;
    }
}