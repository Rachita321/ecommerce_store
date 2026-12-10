<?php
session_start();

/* If already logged in, go to dashboard */
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if (isset($_GET['error'])) {

    switch ($_GET['error']) {

        case "empty":
            $error = "Please enter your username and password.";
            break;

        case "invalid":
            $error = "Invalid username or password.";
            break;

        case "database":
            $error = "Unable to connect to the database. Please try again.";
            break;

        default:
            $error = "Something went wrong. Please try again.";
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Admin Login | GlowCare</title>

    <link
        rel="stylesheet"
        href="css/admin_login.css">

</head>

<body>

<div class="login-container">

    <div class="login-icon">
        🌿
    </div>

    <h2>GlowCare Admin</h2>

    <p class="login-subtitle">
        Sign in to manage your store
    </p>


    <?php if ($error !== ""): ?>

        <div class="login-error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <form
        action="Adminlogin_process.php"
        method="POST">

        <div class="input-group">

            <label for="username">
                Username
            </label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter username"
                autocomplete="username"
                required>

        </div>


        <div class="input-group">

            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter password"
                autocomplete="current-password"
                required>

        </div>


        <button type="submit">
            Login
        </button>

    </form>

    <div class="admin-footer">
        GlowCare Admin Panel
    </div>

</div>

</body>

</html>