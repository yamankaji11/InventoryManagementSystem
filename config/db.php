<?php
// Database connection settings
// $host = "localhost";
// $db   = "liquor_inventory";
// $user = "root";
// $pass = "";

// College server settings
$host = "localhost";
$db   = "NP03CS4A240108";
$user = "NP03CS4A240108";
$pass = "1LYrVngrA0";

// Connect to MySQL using PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
