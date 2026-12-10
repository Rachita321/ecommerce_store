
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
   GET STAFF ID
========================================================= */

$staffId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$staffId || $staffId < 1) {
    header("Location: staff.php");
    exit();
}


/* =========================================================
   VARIABLES
========================================================= */

$errors = [];

$name = '';
$email = '';
$phone = '';
$role = 'staff';
$status = 'Active';
$currentProfileImage = '';


/* =========================================================
   LOAD STAFF MEMBER
========================================================= */

$loadSql = "
    SELECT
        id,
        name,
        email,
        phone,
        role,
        status,
        profile_image
    FROM staff
    WHERE id = ?
    LIMIT 1
";

$loadStmt = mysqli_prepare($conn, $loadSql);

if (!$loadStmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $loadStmt,
    "i",
    $staffId
);

mysqli_stmt_execute($loadStmt);

$loadResult = mysqli_stmt_get_result($loadStmt);

if (
    !$loadResult ||
    mysqli_num_rows($loadResult) === 0
) {
    mysqli_stmt_close($loadStmt);

    header("Location: staff.php");
    exit();
}

$staff = mysqli_fetch_assoc($loadResult);

mysqli_stmt_close($loadStmt);


/* =========================================================
   FILL VARIABLES
========================================================= */

$name = $staff['name'] ?? '';
$email = $staff['email'] ?? '';
$phone = $staff['phone'] ?? '';
$role = $staff['role'] ?? 'staff';
$status = $staff['status'] ?? 'Active';
$currentProfileImage = trim(
    (string)($staff['profile_image'] ?? '')
);


/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $role = $_POST['role'] ?? 'staff';
    $status = $_POST['status'] ?? 'Active';

    $removeProfileImage =
        isset($_POST['remove_profile_image']) &&
        $_POST['remove_profile_image'] === '1';


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($name === '') {

        $errors[] =
            "Please enter the staff member's name.";

    } elseif (strlen($name) > 100) {

        $errors[] =
            "Name must not exceed 100 characters.";
    }


    if ($email === '') {

        $errors[] =
            "Please enter an email address.";

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $errors[] =
            "Please enter a valid email address.";

    } elseif (strlen($email) > 150) {

        $errors[] =
            "Email address must not exceed 150 characters.";
    }


    if ($phone !== '') {

        if (
            !preg_match(
                '/^[0-9+\-\s()]{7,20}$/',
                $phone
            )
        ) {

            $errors[] =
                "Please enter a valid phone number.";
        }
    }


    /* =====================================================
       PASSWORD VALIDATION
    ===================================================== */

    if ($password !== '') {

        if (strlen($password) < 8) {

            $errors[] =
                "New password must be at least 8 characters.";
        }

        if ($password !== $confirmPassword) {

            $errors[] =
                "New passwords do not match.";
        }
    }


    /* =====================================================
       ROLE VALIDATION
    ===================================================== */

    $allowedRoles = [
        'staff',
        'delivery_partner'
    ];

    if (
        !in_array(
            $role,
            $allowedRoles,
            true
        )
    ) {

        $errors[] =
            "Invalid staff role selected.";
    }


    /* =====================================================
       STATUS VALIDATION
    ===================================================== */

    $allowedStatuses = [
        'Active',
        'Inactive'
    ];

    if (
        !in_array(
            $status,
            $allowedStatuses,
            true
        )
    ) {

        $errors[] =
            "Invalid status selected.";
    }


    /* =====================================================
       CHECK DUPLICATE EMAIL
    ===================================================== */

    if (empty($errors)) {

        $checkSql = "
            SELECT id
            FROM staff
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ";

        $checkStmt = mysqli_prepare(
            $conn,
            $checkSql
        );

        if (!$checkStmt) {

            $errors[] =
                "Database error while checking email.";

        } else {

            mysqli_stmt_bind_param(
                $checkStmt,
                "si",
                $email,
                $staffId
            );

            mysqli_stmt_execute(
                $checkStmt
            );

            $checkResult =
                mysqli_stmt_get_result(
                    $checkStmt
                );

            if (
                $checkResult &&
                mysqli_num_rows(
                    $checkResult
                ) > 0
            ) {

                $errors[] =
                    "This email address is already registered by another staff member.";
            }

            mysqli_stmt_close(
                $checkStmt
            );
        }
    }


    /* =====================================================
       PROFILE IMAGE
    ===================================================== */

    $newFileName = null;

    $uploadDirectory =
        __DIR__ . "/../uploads/staff/";

    if (
        empty($errors) &&
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error']
            !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES['profile_image']['error']
            !== UPLOAD_ERR_OK
        ) {

            $errors[] =
                "There was a problem uploading the profile picture.";

        } else {

            $fileTmp =
                $_FILES['profile_image']['tmp_name'];

            $fileName =
                $_FILES['profile_image']['name'];

            $fileSize =
                (int)$_FILES['profile_image']['size'];

            $extension =
                strtolower(
                    pathinfo(
                        $fileName,
                        PATHINFO_EXTENSION
                    )
                );


            /* Allowed extensions */

            $allowedExtensions = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];


            if (
                !in_array(
                    $extension,
                    $allowedExtensions,
                    true
                )
            ) {

                $errors[] =
                    "Only JPG, JPEG, PNG and WEBP images are allowed.";
            }


            /* Maximum 2MB */

            if (
                $fileSize >
                2 * 1024 * 1024
            ) {

                $errors[] =
                    "Profile image must be smaller than 2MB.";
            }


            /* Actual image validation */

            if (empty($errors)) {

                $imageInfo =
                    @getimagesize($fileTmp);

                if ($imageInfo === false) {

                    $errors[] =
                        "The uploaded file is not a valid image.";
                }
            }


            /* Generate safe filename */

            if (empty($errors)) {

                $newFileName =
                    'staff_' .
                    time() .
                    '_' .
                    bin2hex(
                        random_bytes(5)
                    ) .
                    '.' .
                    $extension;
            }
        }
    }


    /* =====================================================
       CREATE UPLOAD DIRECTORY
    ===================================================== */

    if (
        empty($errors) &&
        $newFileName !== null
    ) {

        if (!is_dir($uploadDirectory)) {

            if (
                !mkdir(
                    $uploadDirectory,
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
       UPDATE STAFF
    ===================================================== */

    if (empty($errors)) {

        /*
         * Determine which profile image
         * should be stored.
         */

        $profileImageToStore =
            $currentProfileImage;


        /*
         * If a new image was selected,
         * store its filename.
         */

        if ($newFileName !== null) {

            $profileImageToStore =
                $newFileName;

        } elseif ($removeProfileImage) {

            $profileImageToStore = null;
        }


        /* =================================================
           UPDATE WITH PASSWORD
        ================================================= */

        if ($password !== '') {

            $hashedPassword =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

            $updateSql = "
                UPDATE staff
                SET
                    name = ?,
                    email = ?,
                    password = ?,
                    phone = ?,
                    role = ?,
                    status = ?,
                    profile_image = ?
                WHERE id = ?
            ";

            $updateStmt =
                mysqli_prepare(
                    $conn,
                    $updateSql
                );

            if (!$updateStmt) {

                $errors[] =
                    "Database error while updating staff account.";

            } else {

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "sssssssi",
                    $name,
                    $email,
                    $hashedPassword,
                    $phone,
                    $role,
                    $status,
                    $profileImageToStore,
                    $staffId
                );

                $updateSuccess =
                    mysqli_stmt_execute(
                        $updateStmt
                    );
            }


        /* =================================================
           UPDATE WITHOUT PASSWORD
        ================================================= */

        } else {

            $updateSql = "
                UPDATE staff
                SET
                    name = ?,
                    email = ?,
                    phone = ?,
                    role = ?,
                    status = ?,
                    profile_image = ?
                WHERE id = ?
            ";

            $updateStmt =
                mysqli_prepare(
                    $conn,
                    $updateSql
                );

            if (!$updateStmt) {

                $errors[] =
                    "Database error while updating staff account.";

            } else {

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "ssssssi",
                    $name,
                    $email,
                    $phone,
                    $role,
                    $status,
                    $profileImageToStore,
                    $staffId
                );

                $updateSuccess =
                    mysqli_stmt_execute(
                        $updateStmt
                    );
            }
        }


        /* =================================================
           HANDLE DATABASE UPDATE
        ================================================= */

        if (
            empty($errors) &&
            isset($updateSuccess) &&
            $updateSuccess
        ) {

            mysqli_stmt_close(
                $updateStmt
            );


            /* =============================================
               MOVE NEW IMAGE
            ============================================= */

            if ($newFileName !== null) {

                $destination =
                    $uploadDirectory .
                    $newFileName;


                if (
                    !move_uploaded_file(
                        $_FILES['profile_image']['tmp_name'],
                        $destination
                    )
                ) {

                    /*
                     * Roll back the profile image
                     * value if upload fails.
                     */

                    if ($password !== '') {

                        $rollbackSql = "
                            UPDATE staff
                            SET
                                profile_image = ?
                            WHERE id = ?
                        ";

                        $rollbackStmt =
                            mysqli_prepare(
                                $conn,
                                $rollbackSql
                            );

                        if ($rollbackStmt) {

                            mysqli_stmt_bind_param(
                                $rollbackStmt,
                                "si",
                                $currentProfileImage,
                                $staffId
                            );

                            mysqli_stmt_execute(
                                $rollbackStmt
                            );

                            mysqli_stmt_close(
                                $rollbackStmt
                            );
                        }

                    } else {

                        $rollbackSql = "
                            UPDATE staff
                            SET
                                profile_image = ?
                            WHERE id = ?
                        ";

                        $rollbackStmt =
                            mysqli_prepare(
                                $conn,
                                $rollbackSql
                            );

                        if ($rollbackStmt) {

                            mysqli_stmt_bind_param(
                                $rollbackStmt,
                                "si",
                                $currentProfileImage,
                                $staffId
                            );

                            mysqli_stmt_execute(
                                $rollbackStmt
                            );

                            mysqli_stmt_close(
                                $rollbackStmt
                            );
                        }
                    }


                    if (
                        file_exists(
                            $destination
                        )
                    ) {
                        unlink($destination);
                    }


                    $errors[] =
                        "Staff information was updated, but the new profile picture could not be uploaded.";

                } else {

                    /*
                     * Delete the old image only after
                     * the new image has been uploaded.
                     */

                    if (
                        $currentProfileImage !== '' &&
                        $currentProfileImage !== $newFileName
                    ) {

                        $oldFile =
                            basename(
                                $currentProfileImage
                            );

                        $oldPath =
                            $uploadDirectory .
                            $oldFile;

                        if (
                            file_exists($oldPath)
                        ) {
                            unlink($oldPath);
                        }
                    }
                }
            }


            /* =============================================
               REMOVE OLD IMAGE
            ============================================= */

            if (
                empty($errors) &&
                $removeProfileImage &&
                $newFileName === null &&
                $currentProfileImage !== ''
            ) {

                $oldFile =
                    basename(
                        $currentProfileImage
                    );

                $oldPath =
                    $uploadDirectory .
                    $oldFile;

                if (
                    file_exists($oldPath)
                ) {
                    unlink($oldPath);
                }
            }


            /* =============================================
               SUCCESS
            ============================================= */

            if (empty($errors)) {

                header(
                    "Location: staff.php?updated=1"
                );

                exit();
            }


        } elseif (
            empty($errors)
        ) {

            $errors[] =
                "Could not update staff account.";
        }


        if (
            isset($updateStmt) &&
            $updateStmt
        ) {

            @mysqli_stmt_close(
                $updateStmt
            );
        }
    }
}


/* =========================================================
   CURRENT IMAGE PATH
========================================================= */

$imagePath = '';

if ($currentProfileImage !== '') {

    $imageFile =
        basename(
            $currentProfileImage
        );

    $serverPath =
        __DIR__ .
        "/../uploads/staff/" .
        $imageFile;

    if (
        file_exists($serverPath)
    ) {

        $imagePath =
            "../uploads/staff/" .
            rawurlencode(
                $imageFile
            );
    }
}


/* =========================================================
   ESCAPE HELPER
========================================================= */

function editStaffEscape($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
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
        Edit Staff | GlowCare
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
                Inter,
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

            background:
                #ffffff;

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

            width:
                100%;

            max-width:
                850px;

            margin:
                0 auto;

            padding:
                40px 20px;
        }


        /* =================================================
           PAGE TITLE
        ================================================= */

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

            font-size:
                14px;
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


        .errors li {
            margin-bottom: 4px;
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

            color:
                #37474f;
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

            line-height:
                1.5;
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
                22px;

            padding:
                20px;

            background:
                #f8fbf8;

            border:
                1px solid #e1e8e2;

            border-radius:
                12px;
        }


        .preview-wrapper {

            flex-shrink:
                0;

            position:
                relative;
        }


        .image-preview {

            width:
                100px;

            height:
                100px;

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


        .image-default {

            width:
                100px;

            height:
                100px;

            border-radius:
                50%;

            background:
                #e8f5e9;

            border:
                3px solid #c8e6c9;

            color:
                #2e7d32;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-size:
                42px;
        }


        .image-upload {

            flex:
                1;
        }


        .remove-image {

            display:
                flex;

            align-items:
                center;

            gap:
                7px;

            margin-top:
                10px;

            font-size:
                12px;

            color:
                #c62828;

            cursor:
                pointer;
        }


        .remove-image input {

            width:
                auto;

            margin:
                0;
        }


        /* =================================================
           PASSWORD SECTION
        ================================================= */

        .password-section {

            grid-column:
                1 / -1;

            padding:
                18px;

            border:
                1px solid #e1e8e2;

            background:
                #fafdfb;

            border-radius:
                12px;
        }


        .password-section-title {

            display:
                flex;

            align-items:
                center;

            gap:
                8px;

            color:
                #1b5e20;

            font-size:
                14px;

            font-weight:
                700;

            margin-bottom:
                15px;
        }


        .password-grid {

            display:
                grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap:
                20px;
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
            .image-section,
            .password-section {

                grid-column:
                    auto;
            }


            .password-grid {

                grid-template-columns:
                    1fr;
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

        <i class="bi bi-person-gear"></i>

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

            <i class="bi bi-pencil-square"></i>

            Edit Staff Member

        </h1>

        <p>
            Update the GlowCare staff member's account information.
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
                            <?= editStaffEscape($error); ?>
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


                <!-- =====================================
                     NAME
                ====================================== -->

                <div class="form-group full">

                    <label for="name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= editStaffEscape($name); ?>"
                        placeholder="Enter full name"
                        maxlength="100"
                        required
                    >

                </div>


                <!-- =====================================
                     EMAIL
                ====================================== -->

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= editStaffEscape($email); ?>"
                        placeholder="staff@example.com"
                        maxlength="150"
                        required
                    >

                </div>


                <!-- =====================================
                     PHONE
                ====================================== -->

                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= editStaffEscape($phone); ?>"
                        placeholder="98XXXXXXXX"
                        maxlength="20"
                    >

                </div>


                <!-- =====================================
                     ROLE
                ====================================== -->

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


                <!-- =====================================
                     STATUS
                ====================================== -->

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


                <!-- =====================================
                     PROFILE IMAGE
                ====================================== -->

                <div class="image-section">


                    <div class="preview-wrapper">

                        <?php if ($imagePath !== ''): ?>

                            <img
                                src="<?= editStaffEscape($imagePath); ?>"
                                id="imagePreview"
                                class="image-preview"
                                alt="Staff profile"
                                onerror="
                                    this.style.display='none';
                                    document.getElementById('defaultPreview').style.display='flex';
                                "
                            >

                            <div
                                id="defaultPreview"
                                class="image-default"
                                style="display:none;"
                            >

                                <i class="bi bi-person"></i>

                            </div>

                        <?php else: ?>

                            <div
                                id="defaultPreview"
                                class="image-default"
                            >

                                <i class="bi bi-person"></i>

                            </div>

                            <img
                                src=""
                                id="imagePreview"
                                class="image-preview"
                                alt="Profile preview"
                                style="display:none;"
                            >

                        <?php endif; ?>

                    </div>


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
                                Choose a new image to replace the current profile picture.
                                JPG, JPEG, PNG or WEBP. Maximum 2MB.
                            </span>

                        </div>


                        <?php if ($currentProfileImage !== ''): ?>

                            <label class="remove-image">

                                <input
                                    type="checkbox"
                                    name="remove_profile_image"
                                    value="1"
                                    id="removeProfileImage"
                                >

                                <span>
                                    Remove current profile picture
                                </span>

                            </label>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- =====================================
                     PASSWORD
                ====================================== -->

                <div class="password-section">

                    <div class="password-section-title">

                        <i class="bi bi-shield-lock"></i>

                        Change Password

                    </div>


                    <div class="password-grid">


                        <div class="form-group">

                            <label for="password">
                                New Password
                            </label>

                            <div class="password-wrapper">

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Leave blank to keep current password"
                                    autocomplete="new-password"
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
                                Leave blank if you do not want to change the password.
                            </span>

                        </div>


                        <div class="form-group">

                            <label for="confirm_password">
                                Confirm New Password
                            </label>

                            <div class="password-wrapper">

                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    placeholder="Re-enter new password"
                                    autocomplete="new-password"
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    onclick="togglePassword('confirm_password', this)"
                                >

                                    <i class="bi bi-eye"></i>

                                </button>

                            </div>

                            <span class="hint">
                                Required only when changing the password.
                            </span>

                        </div>


                    </div>

                </div>


            </div>


            <!-- =====================================
                 ACTIONS
            ====================================== -->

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

                    <i class="bi bi-check-lg"></i>

                    Save Changes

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

const imageInput =
    document.getElementById(
        'profile_image'
    );

const imagePreview =
    document.getElementById(
        'imagePreview'
    );

const defaultPreview =
    document.getElementById(
        'defaultPreview'
    );

const removeCheckbox =
    document.getElementById(
        'removeProfileImage'
    );


if (imageInput) {

    imageInput.addEventListener(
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

                    if (imagePreview) {

                        imagePreview.src =
                            e.target.result;

                        imagePreview.style.display =
                            'block';
                    }


                    if (defaultPreview) {

                        defaultPreview.style.display =
                            'none';
                    }


                    if (removeCheckbox) {

                        removeCheckbox.checked =
                            false;
                    }
                };


            reader.readAsDataURL(file);
        }
    );
}


/* =========================================================
   REMOVE IMAGE
========================================================= */

if (removeCheckbox) {

    removeCheckbox.addEventListener(
        'change',
        function() {

            if (
                this.checked &&
                imageInput
            ) {

                imageInput.value = '';

                if (imagePreview) {
                    imagePreview.style.display =
                        'none';
                }

                if (defaultPreview) {
                    defaultPreview.style.display =
                        'flex';
                }
            }
        }
    );
}

</script>


</body>

</html>