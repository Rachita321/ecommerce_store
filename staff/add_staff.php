<?php
session_start();

/* =========================================================
   STAFF LOGIN CHECK
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   ONLY NORMAL STAFF
========================================================= */

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'staff'
) {

    if (
        isset($_SESSION['staff_role']) &&
        $_SESSION['staff_role'] === 'delivery_partner'
    ) {
        header("Location: delivery/dashboard.php");
        exit();
    }

    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require_once "../php/db.php";


/* =========================================================
   VARIABLES
========================================================= */

$errors = [];

$name = '';
$email = '';
$phone = '';
$role = 'staff';
$status = 'Active';


/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'staff';
    $status = $_POST['status'] ?? 'Active';


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($name === '') {
        $errors[] = "Please enter the staff member's name.";
    }

    if ($email === '') {
        $errors[] = "Please enter an email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($phone !== '') {

        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = "Please enter a valid phone number.";
        }
    }

    if ($password === '') {
        $errors[] = "Please enter a password.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }


    /* =====================================================
       ROLE VALIDATION
    ===================================================== */

    $allowed_roles = [
        'staff',
        'delivery_partner'
    ];

    if (!in_array($role, $allowed_roles, true)) {
        $errors[] = "Invalid staff role selected.";
    }


    /* =====================================================
       STATUS VALIDATION
    ===================================================== */

    $allowed_statuses = [
        'Active',
        'Inactive'
    ];

    if (!in_array($status, $allowed_statuses, true)) {
        $errors[] = "Invalid status selected.";
    }


    /* =====================================================
       CHECK EMAIL
    ===================================================== */

    if (empty($errors)) {

        $check_sql = "
            SELECT id
            FROM staff
            WHERE email = ?
            LIMIT 1
        ";

        $check_stmt = mysqli_prepare(
            $conn,
            $check_sql
        );

        if (!$check_stmt) {

            $errors[] = "Database error while checking email.";

        } else {

            mysqli_stmt_bind_param(
                $check_stmt,
                "s",
                $email
            );

            mysqli_stmt_execute($check_stmt);

            $check_result =
                mysqli_stmt_get_result($check_stmt);

            if (
                $check_result &&
                mysqli_num_rows($check_result) > 0
            ) {
                $errors[] =
                    "This email address is already registered.";
            }

            mysqli_stmt_close($check_stmt);
        }
    }


    /* =====================================================
       PROFILE IMAGE
    ===================================================== */

    $new_file_name = null;

    if (
        empty($errors) &&
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {

            $errors[] =
                "There was a problem uploading the profile picture.";

        } else {

            $file_tmp =
                $_FILES['profile_image']['tmp_name'];

            $file_name =
                $_FILES['profile_image']['name'];

            $file_size =
                (int) $_FILES['profile_image']['size'];

            $extension =
                strtolower(
                    pathinfo(
                        $file_name,
                        PATHINFO_EXTENSION
                    )
                );


            /* Allowed image types */

            $allowed_extensions = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];


            if (
                !in_array(
                    $extension,
                    $allowed_extensions,
                    true
                )
            ) {

                $errors[] =
                    "Only JPG, JPEG, PNG and WEBP images are allowed.";
            }


            /* Maximum 2MB */

            if ($file_size > 2 * 1024 * 1024) {

                $errors[] =
                    "Profile image must be smaller than 2MB.";
            }


            /* Check actual image */

            if (empty($errors)) {

                $image_info =
                    @getimagesize($file_tmp);

                if ($image_info === false) {

                    $errors[] =
                        "The uploaded file is not a valid image.";
                }
            }


            /* Generate filename */

            if (empty($errors)) {

                $new_file_name =
                    'staff_' .
                    time() .
                    '_' .
                    bin2hex(random_bytes(5)) .
                    '.' .
                    $extension;
            }
        }
    }


    /* =====================================================
       CREATE UPLOAD DIRECTORY
    ===================================================== */

    $upload_directory =
        __DIR__ . "/../uploads/staff/";


    if (
        empty($errors) &&
        $new_file_name !== null
    ) {

        if (!is_dir($upload_directory)) {

            if (
                !mkdir(
                    $upload_directory,
                    0755,
                    true
                )
            ) {

                $errors[] =
                    "Could not create the staff image folder.";
            }
        }
    }


    /* =====================================================
       INSERT STAFF
    ===================================================== */

    if (empty($errors)) {

        $hashed_password =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );


        $insert_sql = "
            INSERT INTO staff
            (
                name,
                email,
                password,
                phone,
                role,
                status,
                profile_image
            )
            VALUES
            (?, ?, ?, ?, ?, ?, ?)
        ";


        $insert_stmt =
            mysqli_prepare(
                $conn,
                $insert_sql
            );


        if (!$insert_stmt) {

            $errors[] =
                "Database error while creating staff account.";

        } else {

            mysqli_stmt_bind_param(
                $insert_stmt,
                "sssssss",
                $name,
                $email,
                $hashed_password,
                $phone,
                $role,
                $status,
                $new_file_name
            );


            if (
                mysqli_stmt_execute(
                    $insert_stmt
                )
            ) {

                /* =========================================
                   MOVE IMAGE AFTER DATABASE INSERT
                ========================================= */

                if ($new_file_name !== null) {

                    $destination =
                        $upload_directory .
                        $new_file_name;


                    if (
                        !move_uploaded_file(
                            $_FILES['profile_image']['tmp_name'],
                            $destination
                        )
                    ) {

                        /*
                         * Remove database record if
                         * image upload fails.
                         */

                        $created_id =
                            mysqli_insert_id($conn);

                        mysqli_query(
                            $conn,
                            "DELETE FROM staff WHERE id = " .
                            (int)$created_id
                        );

                        $errors[] =
                            "Staff account could not be created because the profile picture could not be uploaded.";
                    }
                }


                if (empty($errors)) {

                    mysqli_stmt_close(
                        $insert_stmt
                    );

                    header(
                        "Location: staff.php?added=1"
                    );

                    exit();
                }

            } else {

                $errors[] =
                    "Could not create staff account: " .
                    mysqli_stmt_error($insert_stmt);
            }


            mysqli_stmt_close(
                $insert_stmt
            );
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Add Staff | GlowCare
    </title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            font-family:
                Arial,
                sans-serif;

            background:
                #f5f8f5;

            color:
                #37474f;
        }


        /* =================================================
           TOPBAR
        ================================================= */

        .topbar {

            min-height:
                72px;

       background: #155e52;
    color: #fff;

            border-bottom:
                1px solid #e1e8e2;

            display:
                flex;

            align-items:
                center;

            justify-content:
                space-between;

            padding:
                0 30px;
        }


        .brand {

            display:
                flex;

            align-items:
                center;

            gap:
                10px;

            color:
                #1b5e20;

            font-size:
                22px;

            font-weight:
                700;
        }


        .brand i {
            font-size: 25px;
        }


        .top-actions {

            display:
                flex;

            align-items:
                center;

            gap:
                18px;
        }


        .top-actions a {

            text-decoration:
                none;

            font-size:
                14px;

            font-weight:
                600;
        }


        .back {
            color:
                #2e7d32;
        }


        .logout {
            color:
                #c62828;
        }


        /* =================================================
           CONTAINER
        ================================================= */

        .container {

            max-width:
                850px;

            margin:
                0 auto;

            padding:
                40px 20px;
        }


        .page-title {

            margin-bottom:
                25px;
        }


        .page-title h1 {

            margin:
                0 0 8px;

            color:
                #1b5e20;

            font-size:
                30px;
        }


        .page-title p {

            margin:
                0;

            color:
                #78909c;
        }


        /* =================================================
           CARD
        ================================================= */

        .card {

            background:
                #ffffff;

            border:
                1px solid #e1e8e2;

            border-radius:
                16px;

            padding:
                30px;

            box-shadow:
                0 6px 25px
                rgba(0,0,0,.05);
        }


        /* =================================================
           ERROR
        ================================================= */

        .errors {

            background:
                #ffebee;

            border:
                1px solid #ffcdd2;

            color:
                #c62828;

            border-radius:
                10px;

            padding:
                15px 18px;

            margin-bottom:
                25px;
        }


        .errors ul {

            margin:
                8px 0 0;

            padding-left:
                20px;
        }


        /* =================================================
           FORM
        ================================================= */

        .form-grid {

            display:
                grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap:
                20px;
        }


        .form-group {

            display:
                flex;

            flex-direction:
                column;

            gap:
                7px;
        }


        .form-group.full {
            grid-column:
                1 / -1;
        }


        label {

            font-size:
                13px;

            font-weight:
                700;

            color:
                #455a64;
        }


        input,
        select {

            width:
                100%;

            padding:
                12px 14px;

            border:
                1px solid #cfd8dc;

            border-radius:
                9px;

            font-size:
                14px;

            outline:
                none;

            background:
                #ffffff;
        }


        input:focus,
        select:focus {

            border-color:
                #43a047;

            box-shadow:
                0 0 0 3px
                rgba(67,160,71,.12);
        }


        .hint {

            font-size:
                12px;

            color:
                #90a4ae;
        }


        /* =================================================
           PASSWORD
        ================================================= */

        .password-wrapper {

            position:
                relative;
        }


        .password-wrapper input {

            padding-right:
                45px;
        }


        .password-toggle {

            position:
                absolute;

            right:
                12px;

            top:
                50%;

            transform:
                translateY(-50%);

            border:
                0;

            background:
                transparent;

            color:
                #78909c;

            cursor:
                pointer;

            font-size:
                18px;
        }


        /* =================================================
           PROFILE IMAGE
        ================================================= */

        .image-section {

            grid-column:
                1 / -1;

            display:
                flex;

            align-items:
                center;

            gap:
                20px;

            padding:
                20px;

            background:
                #f8fbf8;

            border:
                1px solid #e1e8e2;

            border-radius:
                12px;
        }


        .image-preview {

            width:
                90px;

            height:
                90px;

            border-radius:
                50%;

            object-fit:
                cover;

            background:
                #e8f5e9;

            border:
                3px solid #c8e6c9;

            display:
                block;
        }


        .image-upload {

            flex:
                1;
        }


        /* =================================================
           BUTTONS
        ================================================= */

        .actions {

            display:
                flex;

            justify-content:
                flex-end;

            gap:
                12px;

            margin-top:
                30px;
        }


        .btn {

            display:
                inline-flex;

            align-items:
                center;

            justify-content:
                center;

            gap:
                7px;

            padding:
                11px 18px;

            border-radius:
                9px;

            text-decoration:
                none;

            font-size:
                14px;

            font-weight:
                700;

            border:
                none;

            cursor:
                pointer;
        }


        .btn-primary {

            background:
                #2e7d32;

            color:
                #ffffff;
        }


        .btn-primary:hover {
            background:
                #1b5e20;
        }


        .btn-secondary {

            background:
                #eceff1;

            color:
                #455a64;
        }


        .btn-secondary:hover {
            background:
                #cfd8dc;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 700px) {

            .topbar {

                padding:
                    15px;

                flex-direction:
                    column;

                align-items:
                    flex-start;

                gap:
                    12px;
            }


            .top-actions {

                width:
                    100%;

                justify-content:
                    space-between;

                flex-wrap:
                    wrap;
            }


            .form-grid {

                grid-template-columns:
                    1fr;
            }


            .form-group.full,
            .image-section {

                grid-column:
                    auto;
            }


            .image-section {

                flex-direction:
                    column;

                align-items:
                    flex-start;
            }


            .actions {

                flex-direction:
                    column;
            }


            .btn {

                width:
                    100%;
            }
        }

    </style>

</head>


<body>


<!-- =====================================================
     TOPBAR
====================================================== -->

<div class="topbar">

    <div class="brand">

        <i class="bi bi-leaf"></i>

        GlowCare Staff

    </div>


    <div class="top-actions">

        <a
            href="staff.php"
            class="back"
        >

            <i class="bi bi-arrow-left"></i>

            Back to Staff

        </a>


        <a
            href="dashboard.php"
            class="back"
        >

            <i class="bi bi-grid"></i>

            Dashboard

        </a>


        <a
            href="logout.php"
            class="logout"
        >

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>

    </div>

</div>


<!-- =====================================================
     MAIN
====================================================== -->

<div class="container">


    <div class="page-title">

        <h1>

            <i class="bi bi-person-plus"></i>

            Add Staff Member

        </h1>

        <p>
            Create a new authorized GlowCare staff account.
        </p>

    </div>


    <div class="card">


        <?php if (!empty($errors)): ?>

            <div class="errors">

                <strong>
                    Please fix the following:
                </strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            enctype="multipart/form-data"
        >


            <div class="form-grid">


                <!-- NAME -->

                <div class="form-group full">

                    <label for="name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= htmlspecialchars(
                            $name,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        placeholder="Enter full name"
                        required
                    >

                </div>


                <!-- EMAIL -->

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        placeholder="staff@example.com"
                        required
                    >

                </div>


                <!-- PHONE -->

                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= htmlspecialchars(
                            $phone,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        placeholder="98XXXXXXXX"
                    >

                </div>


                <!-- PASSWORD -->

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 8 characters"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword('password', this)"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                    <span class="hint">
                        Use at least 8 characters.
                    </span>

                </div>


                <!-- CONFIRM PASSWORD -->

                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            onclick="togglePassword('confirm_password', this)"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>


                <!-- ROLE -->

                <div class="form-group">

                    <label for="role">
                        Role
                    </label>

                    <select
                        id="role"
                        name="role"
                        required
                    >

                        <option
                            value="staff"
                            <?= $role === 'staff'
                                ? 'selected'
                                : ''; ?>
                        >
                            Normal Staff
                        </option>

                        <option
                            value="delivery_partner"
                            <?= $role === 'delivery_partner'
                                ? 'selected'
                                : ''; ?>
                        >
                            Delivery Partner
                        </option>

                    </select>

                </div>


                <!-- STATUS -->

                <div class="form-group">

                    <label for="status">
                        Account Status
                    </label>

                    <select
                        id="status"
                        name="status"
                        required
                    >

                        <option
                            value="Active"
                            <?= $status === 'Active'
                                ? 'selected'
                                : ''; ?>
                        >
                            Active
                        </option>

                        <option
                            value="Inactive"
                            <?= $status === 'Inactive'
                                ? 'selected'
                                : ''; ?>
                        >
                            Inactive
                        </option>

                    </select>

                </div>


                <!-- PROFILE IMAGE -->

                <div class="image-section">

                    <img
                        src="../images/default-user.png"
                        id="imagePreview"
                        class="image-preview"
                        alt="Profile preview"
                    >


                    <div class="image-upload">

                        <div class="form-group">

                            <label for="profile_image">
                                Profile Picture
                            </label>

                            <input
                                type="file"
                                id="profile_image"
                                name="profile_image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            >

                            <span class="hint">
                                JPG, JPEG, PNG or WEBP. Maximum 2MB.
                            </span>

                        </div>

                    </div>

                </div>


            </div>


            <!-- ACTIONS -->

            <div class="actions">

                <a
                    href="staff.php"
                    class="btn btn-secondary"
                >

                    <i class="bi bi-x-lg"></i>

                    Cancel

                </a>


                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    <i class="bi bi-person-plus-fill"></i>

                    Add Staff

                </button>

            </div>


        </form>

    </div>

</div>


<script>

/* =========================================================
   PASSWORD SHOW / HIDE
========================================================= */

function togglePassword(
    inputId,
    button
) {

    const input =
        document.getElementById(inputId);

    const icon =
        button.querySelector('i');


    if (input.type === 'password') {

        input.type = 'text';

        icon.classList.remove(
            'bi-eye'
        );

        icon.classList.add(
            'bi-eye-slash'
        );

    } else {

        input.type = 'password';

        icon.classList.remove(
            'bi-eye-slash'
        );

        icon.classList.add(
            'bi-eye'
        );
    }
}


/* =========================================================
   IMAGE PREVIEW
========================================================= */

document
    .getElementById('profile_image')
    .addEventListener(
        'change',
        function(event) {

            const file =
                event.target.files[0];

            if (!file) {
                return;
            }

            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (
                !allowedTypes.includes(
                    file.type
                )
            ) {

                alert(
                    'Please select a JPG, JPEG, PNG or WEBP image.'
                );

                event.target.value = '';

                return;
            }


            if (
                file.size >
                2 * 1024 * 1024
            ) {

                alert(
                    'Profile picture must be smaller than 2MB.'
                );

                event.target.value = '';

                return;
            }


            const reader =
                new FileReader();


            reader.onload =
                function(e) {

                    document
                        .getElementById(
                            'imagePreview'
                        )
                        .src =
                        e.target.result;
                };


            reader.readAsDataURL(file);
        }
    );

</script>


</body>

</html>