<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'shoe_storee');
define('DB_USER', 'root'); 
define('DB_PASS', ''); 

function getDBConnection() {
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {

        error_log("Ошибка подключения к БД: " . $e->getMessage());
        die("Возникла проблема с подключением к базе данных.");
    }
}
?>