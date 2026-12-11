<?php
require "config.php";
session_start();
$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $email = isset($_POST['email']) ? $_POST['email'] : '';

    $check_sql = "SELECT * FROM accounts WHERE username = :username";
    $check_result = $conn->prepare($check_sql);
    $check_result->execute([':username' => $username]);
    if ($check_result->rowCount() > 0) {
        $message = "An username can only be used once.";
        $message_type = "error";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $insert_sql = "INSERT INTO accounts (username, password, email) VALUES (:username, :password, :email)";
        $insert_result = $conn->prepare($insert_sql);
        if (
            $insert_result->execute([
                ':username' => $username,
                ':password' => $hashed_password,
                ':email' => $email,
            ])
        ) {
            $message = "User successfully registered.";
            $message_type = "success";
        } else {
            $message = "Unable to add new user.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Shattered Purple Crystal Portal Emblem.png">
    <link rel="stylesheet" href="../CSS/style.css">
    <title>Registration</title>
</head>

<body>
    <button
        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = 'index.php'; }"
        type="button" id="navButton" class="backButton">Back</button>
    <div class="container">
        <div class="box">
            <h2>Register</h2>
            <?php if ($message): ?>
                <div id="message"
                    style="text-align: center; margin-bottom: 20px; padding: 10px; border-radius: 5px; <?php echo ($message_type === 'error') ? 'background-color: #f8d7da; color: #721c24;' : 'background-color: #d4edda; color: #155724;'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <label for="username">username:</label><br>
                <input type="text" id="username" name="username" required><br><br>

                <label for="email">E-mail:</label><br>
                <input type="email" id="email" name="email" required><br><br>

                <label for="password">password:</label><br>
                <input type="password" id="password" name="password" required><br><br>

                <button class="confirmButton" type="submit">Register</button>
            </form>
            <br>
            <p>already have an account? <a href="login.php">login</a></p>
            <p>back to <a href="index.php">home</a></p>
        </div>
    </div>
</body>

</html>