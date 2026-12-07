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
    // Connect to MySQL without selecting a database
    $conn = new PDO(
        "mysql:host=$servername;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check whether the database already exists
    $checkDatabase = $conn->prepare(
        'SELECT SCHEMA_NAME
         FROM INFORMATION_SCHEMA.SCHEMATA
         WHERE SCHEMA_NAME = :dbname'
    );
    $checkDatabase->execute(['dbname' => $dbname]);
    $databaseExists = $checkDatabase->fetchColumn() !== false;

    if (!$databaseExists) {
        $conn->exec(
            "CREATE DATABASE `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
        );
    }

    $conn->exec("USE `$dbname`");

    // Import the schema only when creating the database
    if (!$databaseExists) {
        $sqlPath = __DIR__ . "/../SQL/Database.sql";

        if (!is_readable($sqlPath)) {
            throw new Exception("Database.sql is missing or unreadable: $sqlPath");
        }

        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new Exception("Could not read Database.sql");
        }

        $conn->exec($sql);
    }

    return $conn;
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>