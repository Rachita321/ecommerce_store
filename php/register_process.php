<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/db.php';


/* =====================================================
   HELPER: REDIRECT WITH ERROR
===================================================== */

function registrationError($message)
{
    $_SESSION['register_error'] = $message;

    header("Location: ../register.php");
    exit();
}


/* =====================================================
   DATABASE CONNECTION
===================================================== */

if (!isset($conn) || !$conn) {
    registrationError("Database connection failed. Please try again.");
}


/* =====================================================
   POST REQUEST ONLY
===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: ../register.php");
    exit();

}


/* =====================================================
   CSRF PROTECTION
===================================================== */

verify_csrf();


/* =====================================================
   GET FORM DATA
===================================================== */

$firstName = trim($_POST['first_name'] ?? '');
$lastName  = trim($_POST['last_name'] ?? '');

$name = trim($firstName . ' ' . $lastName);

$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$province = trim($_POST['province'] ?? '');
$city     = trim($_POST['city'] ?? '');
$address  = trim($_POST['address'] ?? '');

$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$terms = $_POST['terms'] ?? '';


/* =====================================================
   REQUIRED FIELDS
===================================================== */

if (
    $firstName === '' ||
    $lastName === '' ||
    $email === '' ||
    $phone === '' ||
    $province === '' ||
    $city === '' ||
    $address === '' ||
    $password === '' ||
    $confirmPassword === ''
) {

    registrationError(
        "Please complete all required fields."
    );

}


/* =====================================================
   NAME VALIDATION
===================================================== */

if (!preg_match("/^[a-zA-Z\s]+$/", $firstName)) {

    registrationError(
        "First name can contain letters only."
    );

}

if (!preg_match("/^[a-zA-Z\s]+$/", $lastName)) {

    registrationError(
        "Last name can contain letters only."
    );

}


/* =====================================================
   EMAIL VALIDATION
===================================================== */

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    registrationError(
        "Please enter a valid email address."
    );

}


/* =====================================================
   PHONE VALIDATION
   Nepal mobile number: 10 digits starting with 97, 98
   or 96
===================================================== */

if (!preg_match('/^9[678][0-9]{8}$/', $phone)) {

    registrationError(
        "Please enter a valid 10-digit Nepal phone number."
    );

}


/* =====================================================
   PASSWORD LENGTH
===================================================== */

if (strlen($password) < 8) {

    registrationError(
        "Password must contain at least 8 characters."
    );

}


/* =====================================================
   PASSWORD MATCH
===================================================== */

if ($password !== $confirmPassword) {

    registrationError(
        "Passwords do not match."
    );

}


/* =====================================================
   TERMS
===================================================== */

if ($terms !== 'accepted') {

    registrationError(
        "Please accept the Terms and Privacy Policy."
    );

}


/* =====================================================
   CHECK DUPLICATE EMAIL
===================================================== */

$check = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);

if (!$check) {

    registrationError(
        "Database error while checking your email."
    );

}

mysqli_stmt_bind_param(
    $check,
    "s",
    $email
);

if (!mysqli_stmt_execute($check)) {

    mysqli_stmt_close($check);

    registrationError(
        "Database error while checking your email."
    );

}

mysqli_stmt_store_result($check);


if (mysqli_stmt_num_rows($check) > 0) {

    mysqli_stmt_close($check);

    registrationError(
        "This email address is already registered."
    );

}

mysqli_stmt_close($check);


/* =====================================================
   PROFILE IMAGE
===================================================== */

$imageName = '';
$uploadDirectory = __DIR__ . '/../uploads/';


if (
    isset($_FILES['profile_picture']) &&
    $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
) {

    /* Upload error */

    if (
        $_FILES['profile_picture']['error']
        !== UPLOAD_ERR_OK
    ) {

        registrationError(
            "There was a problem uploading the profile picture."
        );

    }


    /* Maximum size: 2 MB */

    if (
        $_FILES['profile_picture']['size']
        > 2 * 1024 * 1024
    ) {

        registrationError(
            "Profile picture must be smaller than 2 MB."
        );

    }


    /* Allowed extensions */

    $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $extension = strtolower(
        pathinfo(
            $_FILES['profile_picture']['name'],
            PATHINFO_EXTENSION
        )
    );


    if (
        !in_array(
            $extension,
            $allowedExtensions,
            true
        )
    ) {

        registrationError(
            "Please upload a JPG, JPEG, PNG, or WebP image."
        );

    }


    /* Check actual image */

    $imageInfo = getimagesize(
        $_FILES['profile_picture']['tmp_name']
    );


    if ($imageInfo === false) {

        registrationError(
            "The uploaded file is not a valid image."
        );

    }


    /* Create uploads directory */

    if (!is_dir($uploadDirectory)) {

        if (!mkdir($uploadDirectory, 0755, true)) {

            registrationError(
                "Unable to create the uploads folder."
            );

        }

    }


    /* Generate unique filename */

    try {

        $randomNumber = random_int(
            1000,
            9999
        );

    } catch (Exception $e) {

        $randomNumber = mt_rand(
            1000,
            9999
        );

    }


    $imageName =
        'profile_' .
        time() .
        '_' .
        $randomNumber .
        '.' .
        $extension;


    $destination =
        $uploadDirectory .
        $imageName;


    /* Move image */

    if (
        !move_uploaded_file(
            $_FILES['profile_picture']['tmp_name'],
            $destination
        )
    ) {

        registrationError(
            "Unable to save the profile picture."
        );

    }

}


/* =====================================================
   HASH PASSWORD
===================================================== */

$passwordHash = password_hash(
    $password,
    PASSWORD_DEFAULT
);


if ($passwordHash === false) {

    if ($imageName !== '') {

        $imagePath =
            $uploadDirectory .
            $imageName;

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

    }

    registrationError(
        "Unable to secure your password."
    );

}


/* =====================================================
   INSERT USER
===================================================== */

$sql = "
    INSERT INTO users
    (
        name,
        email,
        phone,
        password,
        profile_image,
        province,
        city,
        address
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
";


$insert = mysqli_prepare(
    $conn,
    $sql
);


if (!$insert) {

    if ($imageName !== '') {

        $imagePath =
            $uploadDirectory .
            $imageName;

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

    }

    registrationError(
        "Database error while creating your account."
    );

}


/* =====================================================
   BIND DATA
===================================================== */

mysqli_stmt_bind_param(
    $insert,
    "ssssssss",
    $name,
    $email,
    $phone,
    $passwordHash,
    $imageName,
    $province,
    $city,
    $address
);


/* =====================================================
   EXECUTE
===================================================== */

if (!mysqli_stmt_execute($insert)) {

    $error =
        mysqli_stmt_error($insert);

    mysqli_stmt_close($insert);


    /* Delete uploaded image */

    if ($imageName !== '') {

        $imagePath =
            $uploadDirectory .
            $imageName;

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

    }


    /* Handle duplicate email */

    if (
        stripos(
            $error,
            'Duplicate'
        ) !== false
    ) {

        registrationError(
            "This email address is already registered."
        );

    }


    registrationError(
        "Registration failed. Please try again."
    );

}


/* =====================================================
   GET NEW USER ID
===================================================== */

$newUserId = mysqli_insert_id($conn);

mysqli_stmt_close($insert);


/* =====================================================
   REGENERATE SESSION ID (prevents fixation)
===================================================== */

session_regenerate_id(true);


/* =====================================================
   STORE SESSION
===================================================== */

$_SESSION['user_id'] =
    $newUserId;

$_SESSION['user_name'] =
    $name;

$_SESSION['user_email'] =
    $email;


/* =====================================================
   SUCCESS
===================================================== */

header(
    "Location: ../profile.php?welcome=1"
);

exit();

?>