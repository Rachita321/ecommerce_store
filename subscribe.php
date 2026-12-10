<?php

/* =========================================================
   GLOWCARE — NEWSLETTER SUBSCRIPTION
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   METHOD CHECK
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}


/* =========================================================
   CSRF VERIFICATION
========================================================= */

verify_csrf();


/* =========================================================
   EMAIL VALIDATION
========================================================= */

$email = trim($_POST['email'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: index.php?subscribe=invalid");
    exit();
}


/* =========================================================
   CHECK IF ALREADY SUBSCRIBED
========================================================= */

$check = mysqli_prepare(
    $conn,
    "SELECT id FROM newsletter_subscribers WHERE email = ? LIMIT 1"
);

if (!$check) {
    header("Location: index.php?subscribe=error");
    exit();
}

mysqli_stmt_bind_param($check, 's', $email);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

$already_subscribed = mysqli_stmt_num_rows($check) > 0;

mysqli_stmt_close($check);


if ($already_subscribed) {
    header("Location: index.php?subscribe=exists");
    exit();
}


/* =========================================================
   INSERT SUBSCRIPTION
========================================================= */

$insert = mysqli_prepare(
    $conn,
    "INSERT INTO newsletter_subscribers (email) VALUES (?)"
);

if (!$insert) {
    header("Location: index.php?subscribe=error");
    exit();
}

mysqli_stmt_bind_param($insert, 's', $email);

if (mysqli_stmt_execute($insert)) {

    mysqli_stmt_close($insert);

    header("Location: index.php?subscribe=success");
    exit();
}

mysqli_stmt_close($insert);

header("Location: index.php?subscribe=error");
exit();