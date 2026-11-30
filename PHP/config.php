<?php
define("DATABASE", "draedonia");
define("SERVERNAME", "localhost");
define("USERNAME", "root");
define("PASSWORD", "");
define("CRUD_TABLE", "accounts");

$servername = SERVERNAME;
$username = USERNAME;
$password = PASSWORD;
$dbname = DATABASE;

try {
    // First connect to MySQL without selecting a database
    $conn = new PDO(
        "mysql:host=$servername;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Create database if it doesn't exist
    $conn->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    // Select the database
    $conn->exec("USE `$dbname`");
    // Import SQL file
    $sql = file_get_contents(__DIR__ . "../SQL/Database.sql");
    if ($sql === false) {
        throw new Exception("Could not find Database.sql");
    }
    $conn->exec($sql);
    return $conn;
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>