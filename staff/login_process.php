<?php

session_start();

include "../php/db.php";


/* =========================================================
   ONLY POST
========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}


/* =========================================================
   RATE LIMITING
========================================================= */

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts']     = 0;
    $_SESSION['login_lock_until']   = 0;
}

if ($_SESSION['login_lock_until'] > time()) {
    $wait = $_SESSION['login_lock_until'] - time();
    $_SESSION['login_error'] = "Too many failed attempts. Try again in {$wait} seconds.";
    header("Location: login.php");
    exit();
}


/* =========================================================
   GET FORM DATA
========================================================= */

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';


/* =========================================================
   VALIDATION
========================================================= */

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = "Please enter your email and password.";
    header("Location: login.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['login_error'] = "Please enter a valid email address.";
    header("Location: login.php");
    exit();
}


/* =========================================================
   FIND STAFF ACCOUNT
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, password, phone, role, status, profile_image
     FROM staff WHERE email = ? LIMIT 1"
);

if (!$stmt) {
    $_SESSION['login_error'] = "A database error occurred.";
    header("Location: login.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff  = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   ACCOUNT NOT FOUND
========================================================= */

if (!$staff) {

    $_SESSION['login_attempts']++;

    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['login_lock_until'] = time() + 300;
        $_SESSION['login_attempts']   = 0;
        $_SESSION['login_error']      = "Too many failed attempts. Please wait 5 minutes.";
    } else {
        $_SESSION['login_error'] = "Invalid email or password.";
    }

    header("Location: login.php");
    exit();
}


/* =========================================================
   PASSWORD
========================================================= */

if (!password_verify($password, $staff['password'])) {

    $_SESSION['login_attempts']++;

    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['login_lock_until'] = time() + 300;
        $_SESSION['login_attempts']   = 0;
        $_SESSION['login_error']      = "Too many failed attempts. Please wait 5 minutes.";
    } else {
        $_SESSION['login_error'] = "Invalid email or password.";
    }

    header("Location: login.php");
    exit();
}


/* =========================================================
   STATUS
========================================================= */

if ($staff['status'] !== 'Active') {
    $_SESSION['login_error'] = "Your account is inactive. Please contact the administrator.";
    header("Location: login.php");
    exit();
}


/* =========================================================
   ROLE
========================================================= */

if (!in_array($staff['role'], ['staff', 'delivery_partner'], true)) {
    $_SESSION['login_error'] = "Your account has an invalid role.";
    header("Location: login.php");
    exit();
}


/* =========================================================
   SUCCESSFUL LOGIN
========================================================= */

$_SESSION['login_attempts']   = 0;
$_SESSION['login_lock_until'] = 0;

session_regenerate_id(true);

$_SESSION['staff_id']            = (int)$staff['id'];
$_SESSION['staff_name']          = $staff['name'];
$_SESSION['staff_email']         = $staff['email'];
$_SESSION['staff_phone']         = $staff['phone'];
$_SESSION['staff_role']          = $staff['role'];
$_SESSION['staff_status']        = $staff['status'];
$_SESSION['staff_profile_image'] = $staff['profile_image'];

if ($staff['role'] === 'delivery_partner') {
    header("Location: delivery/dashboard.php");
    exit();
}

header("Location: dashboard.php");
exit();