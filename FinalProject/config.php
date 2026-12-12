<?php

// config.php - database connection
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

// same file works on xampp and apollo, it checks which server it's on
$server = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

$host = 'localhost';
if ($server === 'apollo.occc.edu') {
    // apollo login
    $dbname = 'user2488_db';
    $user = 'user2488';
    $pass = 'APOLLO_PASSWORD';
} else {
    // my local xampp login
    $dbname = 'cs2623_final';
    $user = 'root';
    $pass = '';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // log the real error, never show it on the page
    error_log('DB connection failed: ' . $e->getMessage());
    die('Database unavailable. Please try again later.');
}
