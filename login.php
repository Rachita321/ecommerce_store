<?php

/* =========================================================
   GLOWCARE — LOGIN PAGE
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';


/* =========================================================
   ALREADY LOGGED IN
========================================================= */

if (
    isset($_SESSION['user_id']) &&
    !empty($_SESSION['user_id'])
) {
    header('Location: index.php');
    exit();
}


/* =========================================================
   MESSAGES
========================================================= */

$error   = $_GET['error']   ?? '';
$success = $_GET['success'] ?? '';
$message = $_GET['message'] ?? '';

/* Session-based error message */
$sessionError = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

/* Preserved email from failed attempt */
$oldEmail = $_SESSION['login_old_email'] ?? '';
unset($_SESSION['login_old_email']);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | GlowCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">

</head>

<body>

<?php include "includes/header.php"; ?>


<main class="login-page">

    <div class="login-decoration decoration-one"></div>
    <div class="login-decoration decoration-two"></div>

    <div class="login-container">

        <div class="login-card">

            <!-- HEADER -->
            <div class="login-header">
                <div class="login-icon">
                    <i class="fa-solid fa-user"></i>
                </div>
                <h2>Welcome Back</h2>
                <p>Sign in to continue to GlowCare</p>
            </div>


            <!-- LOGIN REQUIRED -->
            <?php if ($message === 'login_required'): ?>
                <div class="login-alert login-alert-info">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <div>
                        <strong>Login Required</strong>
                        <span>Please login to access your cart.</span>
                    </div>
                </div>
            <?php endif; ?>


            <!-- ACCOUNT CREATED -->
            <?php if ($success === '1'): ?>
                <div class="login-alert login-alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <div>
                        <strong>Account Created</strong>
                        <span>Your account was created successfully. Please login.</span>
                    </div>
                </div>
            <?php endif; ?>


            <!-- LOGIN FAILED -->
            <?php if ($sessionError !== '' || $error === '1'): ?>
                <div class="login-alert login-alert-error" id="loginError">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>
                        <strong>Login Failed</strong>
                        <span>
                            <?= htmlspecialchars(
                                $sessionError !== ''
                                    ? $sessionError
                                    : 'Please check your email and password.',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>


            <!-- FORM -->
            <form
                action="php/login_process.php"
                method="POST"
                id="loginForm"
                autocomplete="on"
                novalidate
            >

                <?= csrf_field(); ?>


                <!-- EMAIL -->
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fa-regular fa-envelope"></i>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            autocomplete="email"
                            maxlength="100"
                            value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>
                    <small class="field-error" id="emailError"></small>
                </div>


                <!-- PASSWORD -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            minlength="8"
                            maxlength="100"
                            required
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            class="password-toggle"
                            aria-label="Show password"
                            title="Show password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    <small class="field-error" id="passwordError"></small>
                </div>


                <!-- SUBMIT -->
                <button type="submit" class="login-btn" id="loginButton">
                    <span class="button-content">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        Login to Account
                    </span>
                </button>

            </form>


            <!-- REGISTER LINK -->
            <div class="register-text">
                Don't have an account?
                <a href="register.php">Create Account</a>
            </div>


            <!-- DIVIDER -->
            <div class="divider">
                <span>OR</span>
            </div>


            <!-- GOOGLE -->
            <a href="google-login.php" class="google-btn">
                <i class="fa-brands fa-google"></i>
                <span>Continue with Google</span>
            </a>


            <!-- SECURITY NOTE -->
            <div class="login-security">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Your information is securely protected</span>
            </div>

        </div>

    </div>

</main>


<script>
document.addEventListener("DOMContentLoaded", function () {

    const form          = document.getElementById("loginForm");
    const email         = document.getElementById("email");
    const password      = document.getElementById("password");
    const toggle        = document.getElementById("togglePassword");
    const button        = document.getElementById("loginButton");
    const emailError    = document.getElementById("emailError");
    const passwordError = document.getElementById("passwordError");


    /* SHOW / HIDE PASSWORD */
    if (toggle) {
        toggle.addEventListener("click", function () {

            const icon = toggle.querySelector("i");

            if (password.type === "password") {
                password.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
                toggle.setAttribute("aria-label", "Hide password");
                toggle.setAttribute("title", "Hide password");
            } else {
                password.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
                toggle.setAttribute("aria-label", "Show password");
                toggle.setAttribute("title", "Show password");
            }
        });
    }


    /* VALIDATION ON SUBMIT */
    if (form) {
        form.addEventListener("submit", function (event) {

            let valid = true;

            emailError.textContent = '';
            passwordError.textContent = '';
            email.classList.remove("input-invalid");
            password.classList.remove("input-invalid");

            if (email.value.trim() === '') {
                emailError.textContent = "Please enter your email address.";
                email.classList.add("input-invalid");
                valid = false;
            } else if (!email.checkValidity()) {
                emailError.textContent = "Please enter a valid email address.";
                email.classList.add("input-invalid");
                valid = false;
            }

            if (password.value === '') {
                passwordError.textContent = "Please enter your password.";
                password.classList.add("input-invalid");
                valid = false;
            } else if (password.value.length < 8) {
                passwordError.textContent = "Password must contain at least 8 characters.";
                password.classList.add("input-invalid");
                valid = false;
            }

            if (!valid) {
                event.preventDefault();
                return;
            }

            button.disabled = true;
            button.innerHTML =
                '<span class="button-content">' +
                '<i class="fa-solid fa-spinner fa-spin"></i>' +
                ' Logging in...' +
                '</span>';
        });
    }


    /* CLEAR ERRORS ON INPUT */
    email.addEventListener("input", function () {
        email.classList.remove("input-invalid");
        emailError.textContent = '';
    });

    password.addEventListener("input", function () {
        password.classList.remove("input-invalid");
        passwordError.textContent = '';
    });

});
</script>

</body>
</html>