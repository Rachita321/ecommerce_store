<?php

session_start();

/* =========================================================
   ADMIN LOGIN CHECK
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "staff";
$pageTitle = "Edit Staff / Delivery Partner";

include "../php/db.php";


/* =========================================================
   GET ACCOUNT ID
========================================================= */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: delivery_partners.php");
    exit();
}


/* =========================================================
   GET ACCOUNT
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        name,
        email,
        phone,
        role,
        status,
        profile_image
     FROM staff
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$staff) {
    die("Staff or delivery partner account not found.");
}


/* =========================================================
   FORM VARIABLES
========================================================= */

$name = $staff['name'];
$email = $staff['email'];
$phone = $staff['phone'] ?? '';
$role = $staff['role'];
$status = $staff['status'];
$profile_image = $staff['profile_image'] ?? '';

$error = "";


/* =========================================================
   UPDATE ACCOUNT
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? '';
    $new_password = $_POST['password'] ?? '';

    $remove_profile_image =
        isset($_POST['remove_profile_image']) &&
        $_POST['remove_profile_image'] === '1';


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($name === '') {

        $error = "Please enter the full name.";

    } elseif ($email === '') {

        $error = "Please enter an email address.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (!in_array($role, ['staff', 'delivery_partner'], true)) {

        $error = "Invalid account role.";

    } elseif (!in_array($status, ['Active', 'Inactive'], true)) {

        $error = "Invalid account status.";

    } elseif ($phone !== '' &&
        !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)
    ) {

        $error = "Please enter a valid phone number.";

    } elseif ($new_password !== '' && strlen($new_password) < 8) {

        $error = "New password must be at least 8 characters.";
    }


    /* =====================================================
       CHECK DUPLICATE EMAIL
    ===================================================== */

    if ($error === '') {

        $check_stmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM staff
             WHERE email = ?
             AND id != ?
             LIMIT 1"
        );

        if (!$check_stmt) {

            $error = "Database error while checking email.";

        } else {

            mysqli_stmt_bind_param(
                $check_stmt,
                "si",
                $email,
                $id
            );

            mysqli_stmt_execute($check_stmt);

            $check_result =
                mysqli_stmt_get_result($check_stmt);

            if (
                $check_result &&
                mysqli_num_rows($check_result) > 0
            ) {
                $error =
                    "Another account already uses this email.";
            }

            mysqli_stmt_close($check_stmt);
        }
    }


    /* =====================================================
       PROFILE IMAGE
    ===================================================== */

    $new_file_name = $profile_image;
    $new_uploaded_file = false;

    $upload_directory =
        __DIR__ . "/../uploads/staff/";


    if (
        $error === '' &&
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES['profile_image']['error'] !==
            UPLOAD_ERR_OK
        ) {

            $error =
                "There was a problem uploading the profile picture.";

        } else {

            $file_tmp =
                $_FILES['profile_image']['tmp_name'];

            $file_name =
                $_FILES['profile_image']['name'];

            $file_size =
                (int)$_FILES['profile_image']['size'];

            $extension =
                strtolower(
                    pathinfo(
                        $file_name,
                        PATHINFO_EXTENSION
                    )
                );


            /* Allowed extensions */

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

                $error =
                    "Only JPG, JPEG, PNG and WEBP images are allowed.";
            }


            /* Maximum 2MB */

            if (
                $error === '' &&
                $file_size > 2 * 1024 * 1024
            ) {

                $error =
                    "Profile image must be smaller than 2MB.";
            }


            /* Actual image check */

            if ($error === '') {

                $image_info =
                    @getimagesize($file_tmp);

                if ($image_info === false) {

                    $error =
                        "The uploaded file is not a valid image.";
                }
            }


            /* Generate secure filename */

            if ($error === '') {

                $new_file_name =
                    'staff_' .
                    time() .
                    '_' .
                    bin2hex(random_bytes(5)) .
                    '.' .
                    $extension;

                $new_uploaded_file = true;
            }
        }
    }


    /* =====================================================
       CREATE UPLOAD DIRECTORY
    ===================================================== */

    if (
        $error === '' &&
        $new_uploaded_file
    ) {

        if (!is_dir($upload_directory)) {

            if (
                !mkdir(
                    $upload_directory,
                    0755,
                    true
                )
            ) {

                $error =
                    "Could not create the staff image folder.";
            }
        }
    }


    /* =====================================================
       UPDATE DATABASE
    ===================================================== */

    if ($error === '') {

        if ($new_password !== '') {

            $hashed_password =
                password_hash(
                    $new_password,
                    PASSWORD_DEFAULT
                );


            $update_stmt = mysqli_prepare(
                $conn,
                "UPDATE staff
                 SET
                    name = ?,
                    email = ?,
                    phone = ?,
                    role = ?,
                    status = ?,
                    password = ?,
                    profile_image = ?
                 WHERE id = ?"
            );


            if (!$update_stmt) {

                $error =
                    "Database error: " .
                    mysqli_error($conn);

            } else {

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "sssssssi",
                    $name,
                    $email,
                    $phone,
                    $role,
                    $status,
                    $hashed_password,
                    $new_file_name,
                    $id
                );
            }

        } else {

            $update_stmt = mysqli_prepare(
                $conn,
                "UPDATE staff
                 SET
                    name = ?,
                    email = ?,
                    phone = ?,
                    role = ?,
                    status = ?,
                    profile_image = ?
                 WHERE id = ?"
            );


            if (!$update_stmt) {

                $error =
                    "Database error: " .
                    mysqli_error($conn);

            } else {

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "ssssssi",
                    $name,
                    $email,
                    $phone,
                    $role,
                    $status,
                    $new_file_name,
                    $id
                );
            }
        }
    }


    /* =====================================================
       EXECUTE UPDATE
    ===================================================== */

    if (
        $error === '' &&
        isset($update_stmt)
    ) {

        if (
            mysqli_stmt_execute(
                $update_stmt
            )
        ) {

            mysqli_stmt_close($update_stmt);


            /* =============================================
               MOVE NEW IMAGE
            ============================================= */

            if ($new_uploaded_file) {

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
                     * Roll back the image change
                     * if upload fails.
                     */

                    $rollback_stmt =
                        mysqli_prepare(
                            $conn,
                            "UPDATE staff
                             SET profile_image = ?
                             WHERE id = ?"
                        );

                    if ($rollback_stmt) {

                        mysqli_stmt_bind_param(
                            $rollback_stmt,
                            "si",
                            $profile_image,
                            $id
                        );

                        mysqli_stmt_execute(
                            $rollback_stmt
                        );

                        mysqli_stmt_close(
                            $rollback_stmt
                        );
                    }


                    /*
                     * Remove newly generated file
                     * if it exists.
                     */

                    if (
                        file_exists($destination)
                    ) {
                        @unlink($destination);
                    }


                    $error =
                        "Account was updated, but the new profile picture could not be uploaded.";

                } else {

                    /*
                     * Delete old profile image
                     * after successful replacement.
                     */

                    if (
                        $profile_image !== '' &&
                        $profile_image !== $new_file_name
                    ) {

                        $old_image =
                            $upload_directory .
                            basename($profile_image);

                        if (
                            file_exists($old_image)
                        ) {
                            @unlink($old_image);
                        }
                    }
                }
            }


            /* =============================================
               REMOVE PROFILE IMAGE
            ============================================= */

            if (
                $error === '' &&
                !$new_uploaded_file &&
                $remove_profile_image &&
                $profile_image !== ''
            ) {

                $old_image =
                    $upload_directory .
                    basename($profile_image);


                if (
                    file_exists($old_image)
                ) {
                    @unlink($old_image);
                }


                $empty_image = '';

                $remove_stmt = mysqli_prepare(
                    $conn,
                    "UPDATE staff
                     SET profile_image = ?
                     WHERE id = ?"
                );

                if ($remove_stmt) {

                    mysqli_stmt_bind_param(
                        $remove_stmt,
                        "si",
                        $empty_image,
                        $id
                    );

                    mysqli_stmt_execute(
                        $remove_stmt
                    );

                    mysqli_stmt_close(
                        $remove_stmt
                    );
                }
            }


            if ($error === '') {

                header(
                    "Location: delivery_partners.php?success=updated"
                );

                exit();
            }

        } else {

            $error =
                "Could not update account: " .
                mysqli_stmt_error($update_stmt);

            mysqli_stmt_close($update_stmt);
        }
    }
}


/* =========================================================
   PROFILE IMAGE URL
========================================================= */

$profile_image_url =
    "../uploads/staff/" .
    rawurlencode(basename($profile_image));


if ($profile_image === '') {

    $profile_image_url =
        "../images/default-user.png";
}


/* =========================================================
   HEADER
========================================================= */

include "includes/header.php";

?>

<link
    rel="stylesheet"
    href="css/staff_form.css"
>

<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>


    <div class="content">


        <!-- =================================================
             PAGE HEADER
        ================================================== -->

        <div class="page-header">

            <div>

                <h1>
                    Edit Staff / Delivery Partner
                </h1>

                <p>
                    Update account information
                </p>

            </div>


            <a
                href="delivery_partners.php"
                class="back-btn"
            >

                <i class="bi bi-arrow-left"></i>

                Back

            </a>

        </div>


        <!-- =================================================
             ERROR
        ================================================== -->

        <?php if ($error !== ''): ?>

            <div class="alert error">

                <i class="bi bi-exclamation-circle"></i>

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             FORM CARD
        ================================================== -->

        <div class="form-card">

            <form
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- =================================================
                     PROFILE IMAGE
                ================================================== -->

                <div class="profile-image-section">

                    <div class="profile-preview-wrapper">

                        <img
                            src="<?= htmlspecialchars(
                                $profile_image_url,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            id="imagePreview"
                            class="profile-preview"
                            alt="Profile picture"
                        >

                    </div>


                    <div class="profile-upload">

                        <label for="profile_image">

                            Profile Picture

                        </label>

                        <input
                            type="file"
                            id="profile_image"
                            name="profile_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <small>
                            JPG, JPEG, PNG or WEBP.
                            Maximum 2MB.
                        </small>


                        <?php if ($profile_image !== ''): ?>

                            <label class="remove-image">

                                <input
                                    type="checkbox"
                                    name="remove_profile_image"
                                    value="1"
                                    id="remove_profile_image"
                                >

                                Remove current profile picture

                            </label>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- =================================================
                     NAME
                ================================================== -->

                <div class="form-group">

                    <label for="name">

                        Full Name
                        <span>*</span>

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


                <!-- =================================================
                     EMAIL
                ================================================== -->

                <div class="form-group">

                    <label for="email">

                        Email Address
                        <span>*</span>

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
                        placeholder="example@email.com"
                        required
                    >

                </div>


                <!-- =================================================
                     PHONE
                ================================================== -->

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


                <!-- =================================================
                     ROLE
                ================================================== -->

                <div class="form-group">

                    <label for="role">

                        Account Role
                        <span>*</span>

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
                            Staff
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


                <!-- =================================================
                     STATUS
                ================================================== -->

                <div class="form-group">

                    <label for="status">

                        Account Status
                        <span>*</span>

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


                <!-- =================================================
                     PASSWORD
                ================================================== -->

                <div class="form-group">

                    <label for="password">

                        New Password

                    </label>

                    <div class="password-field">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Leave blank to keep current password"
                        >

                        <button
                            type="button"
                            onclick="togglePassword(
                                'password',
                                this
                            )"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                    <small>
                        Leave this empty if you do not want
                        to change the password.
                    </small>

                </div>


                <!-- =================================================
                     BUTTONS
                ================================================== -->

                <div class="form-actions">

                    <a
                        href="delivery_partners.php"
                        class="cancel-btn"
                    >

                        Cancel

                    </a>


                    <button
                        type="submit"
                        class="save-btn"
                    >

                        <i class="bi bi-check-circle"></i>

                        Save Changes

                    </button>

                </div>


            </form>

        </div>


    </div>

</div>


<script>

/* =========================================================
   PASSWORD SHOW / HIDE
========================================================= */

function togglePassword(fieldId, button) {

    const field =
        document.getElementById(fieldId);

    const icon =
        button.querySelector("i");


    if (field.type === "password") {

        field.type = "text";

        icon.classList.remove(
            "bi-eye"
        );

        icon.classList.add(
            "bi-eye-slash"
        );

    } else {

        field.type = "password";

        icon.classList.remove(
            "bi-eye-slash"
        );

        icon.classList.add(
            "bi-eye"
        );
    }
}


/* =========================================================
   IMAGE PREVIEW
========================================================= */

const imageInput =
    document.getElementById(
        "profile_image"
    );

const imagePreview =
    document.getElementById(
        "imagePreview"
    );


imageInput.addEventListener(
    "change",
    function () {

        const file =
            this.files[0];

        if (!file) {
            return;
        }


        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];


        if (
            !allowedTypes.includes(
                file.type
            )
        ) {

            alert(
                "Please select a JPG, JPEG, PNG or WEBP image."
            );

            this.value = "";

            return;
        }


        if (
            file.size >
            2 * 1024 * 1024
        ) {

            alert(
                "Profile picture must be smaller than 2MB."
            );

            this.value = "";

            return;
        }


        const reader =
            new FileReader();


        reader.onload =
            function (event) {

                imagePreview.src =
                    event.target.result;

            };


        reader.readAsDataURL(file);


        /* Uncheck remove image */

        const removeCheckbox =
            document.getElementById(
                "remove_profile_image"
            );

        if (removeCheckbox) {
            removeCheckbox.checked = false;
        }
    }
);


/* =========================================================
   REMOVE IMAGE CHECKBOX
========================================================= */

const removeCheckbox =
    document.getElementById(
        "remove_profile_image"
    );


if (removeCheckbox) {

    removeCheckbox.addEventListener(
        "change",
        function () {

            if (this.checked) {

                imagePreview.src =
                    "../images/default-user.png";

                imageInput.value = "";

            }
        }
    );
}

</script>


<?php include "includes/footer.php"; ?>