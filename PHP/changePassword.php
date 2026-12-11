<?php

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Shattered Purple Crystal Portal Emblem.png">
    <link rel="stylesheet" href="../CSS/style.css">
    <title>Login</title>
</head>

<body>
    <button
        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = 'index.php'; }"
        type="button" id="navButton" class="backButton">Back</button>
    <div class="container">
        <div class="box">
            <h2>Change password</h2>
            <?php if ($error): ?>
                <div id="error-message"
                    style="text-align: center; margin-bottom: 20px; padding: 10px; border-radius: 5px; background-color: #f8d7da; color: #721c24;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <label for="currentPassword">Current password:</label><br>
                <input type="password" id="currentPassword" name="Password" required><br><br>

                <label for="newPassword">New password:</label><br>
                <input type="password" id="newPassword" name="Password" required><br><br>

                <button class="confirmButton" class="navbuttons" type="submit">Change</button>
            </form>
        </div>
    </div>
</body>

</html>