<?php
require "config.php";
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$id = (int) $_SESSION['id'];

try {
    $sql = "DELETE FROM accounts WHERE user_ID = :id";
    $query = $conn->prepare($sql);
    $query->execute([':id' => $id]);

    if ($query->rowCount() > 0) {
        session_destroy();
        header("Location: index.php");
        exit;
    }

    echo "Account was not found.";
} catch (PDOException $e) {
    die("Error!: " . $e->getMessage());
}
?>