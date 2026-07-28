<?php
/**
 * MediRush.BD — Database Connection
 * PDO + MySQL, prepared statements only.
 */

declare(strict_types=1);

// ---- Configuration (edit these for your environment) ----
const DB_HOST = '10.10.29.30';
const DB_NAME = 'medirush_bd';
const DB_USER = 'medirush_user';
const DB_PASS = 'Mahadi#96';
const DB_CHARSET = 'utf8mb4';

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Never leak DB credentials or raw exception details to the browser.
    error_log('DB Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('A database connection error occurred. Please try again later.');
}
