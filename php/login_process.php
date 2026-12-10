<?php

/* =========================================================
   GLOWCARE — LOGIN PROCESSING
========================================================= */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/db.php';


/* =========================================================
   DATABASE CHECK
========================================================= */

if (!isset($conn) || !$conn) {
    $_SESSION['login_error'] = 'Database connection failed. Please try again.';
    header('Location: ../login.php');
    exit();
}


/* =========================================================
   ONLY ACCEPT POST
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}


/* =========================================================
   CSRF PROTECTION
========================================================= */

verify_csrf();


/* =========================================================
   COLLECT INPUT
========================================================= */

$email    = trim($_POST['email']    ?? '');
$password = (string) ($_POST['password'] ?? '');


/* =========================================================
   PRESERVE EMAIL (so user doesn't retype on error)
========================================================= */

$_SESSION['login_old_email'] = $email;


/* =========================================================
   VALIDATION
========================================================= */

if ($email === '' || $password === '') {

    $_SESSION['login_error'] = 'Please enter your email and password.';
    header('Location: ../login.php?error=1');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $_SESSION['login_error'] = 'Please enter a valid email address.';
    header('Location: ../login.php?error=1');
    exit();
}

if (mb_strlen($password) < 8) {

    $_SESSION['login_error'] = 'Invalid email or password.';
    header('Location: ../login.php?error=1');
    exit();
}


/* =========================================================
   RATE LIMITING (basic)
   Prevent brute-force: block after 5 failures in 15 minutes.
========================================================= */

$maxAttempts   = 5;
$lockoutTime   = 15 * 60; // 15 minutes

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_first_attempt'] = time();
}

/* Reset counter if the time window passed */
if (time() - $_SESSION['login_first_attempt'] > $lockoutTime) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_first_attempt'] = time();
}

if ($_SESSION['login_attempts'] >= $maxAttempts) {

    $_SESSION['login_error'] =
        'Too many failed login attempts. Please try again in 15 minutes.';

    header('Location: ../login.php?error=1');
    exit();
}


/* =========================================================
   FETCH USER BY EMAIL
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, password, profile_image
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {

    $_SESSION['login_error'] = 'Database error. Please try again.';
    header('Location: ../login.php?error=1');
    exit();
}

mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user   = $result ? mysqli_fetch_assoc($result) : null;

mysqli_stmt_close($stmt);


/* =========================================================
   VERIFY CREDENTIALS
========================================================= */

$loginSuccess = false;

if ($user) {

    $storedHash = (string) ($user['password'] ?? '');

    if (
        $storedHash !== '' &&
        password_verify($password, $storedHash)
    ) {
        $loginSuccess = true;
    }
}


/* =========================================================
   HANDLE FAILURE
========================================================= */

if (!$loginSuccess) {

    $_SESSION['login_attempts']++;

    $_SESSION['login_error'] = 'Invalid email or password.';
    header('Location: ../login.php?error=1');
    exit();
}


/* =========================================================
   REHASH PASSWORD IF NEEDED
   (cost upgrades / algorithm changes)
========================================================= */

if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {

    $newHash = password_hash($password, PASSWORD_DEFAULT);

    $update = mysqli_prepare(
        $conn,
        "UPDATE users SET password = ? WHERE id = ?"
    );

    if ($update) {
        $userId = (int) $user['id'];
        mysqli_stmt_bind_param($update, 'si', $newHash, $userId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
    }
}


/* =========================================================
   SUCCESS
========================================================= */

/* Prevent session fixation */
session_regenerate_id(true);

/* Clear login attempts */
unset($_SESSION['login_attempts']);
unset($_SESSION['login_first_attempt']);
unset($_SESSION['login_old_email']);
unset($_SESSION['login_error']);

/* Store user in session */
$_SESSION['user_id']    = (int) $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['user_email'] = $user['email'];


/* =========================================================
   REDIRECT
   If a redirect target was stored before login, go there.
   Otherwise, go to the homepage.
========================================================= */

$redirect = $_SESSION['redirect_after_login'] ?? '';

unset($_SESSION['redirect_after_login']);

if ($redirect !== '' && is_string($redirect)) {

    /* Block external redirects (open redirect protection) */

    $isExternal = (
        str_starts_with($redirect, 'http://') ||
        str_starts_with($redirect, 'https://') ||
        str_starts_with($redirect, '//')
    );

    if (!$isExternal && !str_contains($redirect, "\r") && !str_contains($redirect, "\n")) {
        header('Location: ../' . ltrim($redirect, '/'));
        exit();
    }
}

header('Location: ../index.php');
exit();