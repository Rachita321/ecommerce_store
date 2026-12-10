<?php

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/php/db.php';

verify_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.php');
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$subject  = trim($_POST['subject'] ?? '');
$message  = trim($_POST['message'] ?? '');

if (
    $fullname === '' ||
    $email === '' ||
    $subject === '' ||
    $message === ''
) {
    die("Please fill in all required fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Please enter a valid email address.");
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO contact_messages (full_name, email, phone, subject, message)
     VALUES (?, ?, ?, ?, ?)"
);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "sssss",
    $fullname,
    $email,
    $phone,
    $subject,
    $message
);

if (mysqli_stmt_execute($stmt)) {

    echo "<script>
            alert('Thank you! Your message has been sent.');
            window.location='contact.php';
          </script>";

} else {

    echo "<script>
            alert('Something went wrong!');
            window.history.back();
          </script>";
}

mysqli_stmt_close($stmt);