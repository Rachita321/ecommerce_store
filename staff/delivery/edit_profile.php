<?php
session_start();

/* =========================================================
   DELIVERY PARTNER AUTHENTICATION
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit();
}

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'delivery_partner'
) {
    header("Location: ../dashboard.php");
    exit();
}

include "../../php/db.php";

$staff_id = (int) $_SESSION['staff_id'];

/* =========================================================
   GET CURRENT STAFF INFORMATION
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
        profile_image,
        created_at
     FROM staff
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $staff_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$staff) {
    session_unset();
    session_destroy();

    header("Location: ../login.php");
    exit();
}

/* =========================================================
   SECURITY CHECK
========================================================= */

if ($staff['role'] !== 'delivery_partner') {
    header("Location: ../dashboard.php");
    exit();
}


/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $errors = [];

    /* -----------------------------------------------------
       NAME VALIDATION
    ----------------------------------------------------- */

    if ($name === '') {

        $errors[] = "Name is required.";

    } elseif (mb_strlen($name) < 2) {

        $errors[] = "Name must contain at least 2 characters.";

    } elseif (mb_strlen($name) > 100) {

        $errors[] = "Name cannot exceed 100 characters.";
    }


    /* -----------------------------------------------------
       PHONE VALIDATION
    ----------------------------------------------------- */

    if ($phone !== '') {

        /*
         * Allows:
         * 9800000000
         * 9812345678
         * +9779812345678
         * spaces, hyphens and parentheses
         */
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = "Please enter a valid phone number.";
        }
    }


    /* =====================================================
       PROFILE IMAGE VALIDATION
    ====================================================== */

    $new_image_name = null;
    $uploaded_new_image = false;

    if (
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $image = $_FILES['profile_image'];

        /* -------------------------------------------------
           UPLOAD ERROR
        ------------------------------------------------- */

        if ($image['error'] !== UPLOAD_ERR_OK) {

            $errors[] = "There was a problem uploading the profile image.";

        } else {

            /* -------------------------------------------------
               MAXIMUM SIZE: 2 MB
            ------------------------------------------------- */

            $max_size = 2 * 1024 * 1024;

            if ($image['size'] > $max_size) {

                $errors[] = "Profile image must be 2 MB or smaller.";

            } else {

                /* -------------------------------------------------
                   CHECK REAL MIME TYPE
                ------------------------------------------------- */

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $image['tmp_name']);
                finfo_close($finfo);

                $allowed_types = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowed_types[$mime_type])) {

                    $errors[] = "Only JPG, PNG, and WEBP images are allowed.";

                } else {

                    /* -------------------------------------------------
                       VERIFY ACTUAL IMAGE
                    ------------------------------------------------- */

                    $image_info = @getimagesize($image['tmp_name']);

                    if ($image_info === false) {

                        $errors[] = "The uploaded file is not a valid image.";

                    } else {

                        /*
                         * Create a unique filename.
                         */
                        $extension = $allowed_types[$mime_type];

                        $new_image_name =
                            'staff_' .
                            time() .
                            '_' .
                            bin2hex(random_bytes(6)) .
                            '.' .
                            $extension;

                        $upload_directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'images';

                        if (!is_dir($upload_directory)) {

                            $errors[] = "Image upload directory does not exist.";

                        } elseif (!is_writable($upload_directory)) {

                            $errors[] = "Image upload directory is not writable.";

                        } else {

                            $destination =
                                $upload_directory .
                                DIRECTORY_SEPARATOR .
                                $new_image_name;

                            if (!move_uploaded_file(
                                $image['tmp_name'],
                                $destination
                            )) {

                                $errors[] =
                                    "The profile image could not be saved.";

                            } else {

                                $uploaded_new_image = true;
                            }
                        }
                    }
                }
            }
        }
    }


    /* =====================================================
       UPDATE DATABASE
    ====================================================== */

    if (empty($errors)) {

        $old_image = trim($staff['profile_image'] ?? '');

        if ($uploaded_new_image) {

            /*
             * Update name, phone and new image.
             */
            $update_stmt = mysqli_prepare(
                $conn,
                "UPDATE staff
                 SET name = ?,
                     phone = ?,
                     profile_image = ?
                 WHERE id = ?
                   AND role = 'delivery_partner'
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $update_stmt,
                "sssi",
                $name,
                $phone,
                $new_image_name,
                $staff_id
            );

        } else {

            /*
             * Keep existing image.
             */
            $update_stmt = mysqli_prepare(
                $conn,
                "UPDATE staff
                 SET name = ?,
                     phone = ?
                 WHERE id = ?
                   AND role = 'delivery_partner'
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $update_stmt,
                "ssi",
                $name,
                $phone,
                $staff_id
            );
        }


        if (mysqli_stmt_execute($update_stmt)) {

            mysqli_stmt_close($update_stmt);

            /*
             * Delete the old profile image only after
             * database update succeeds.
             */
            if (
                $uploaded_new_image &&
                $old_image !== '' &&
                $old_image !== $new_image_name
            ) {

                $old_image_path =
                    dirname(__DIR__, 2) .
                    DIRECTORY_SEPARATOR .
                    'images' .
                    DIRECTORY_SEPARATOR .
                    basename($old_image);

                if (
                    is_file($old_image_path) &&
                    is_writable($old_image_path)
                ) {
                    @unlink($old_image_path);
                }
            }


            /* -------------------------------------------------
               UPDATE SESSION NAME
            ------------------------------------------------- */

            $_SESSION['staff_name'] = $name;


            /* -------------------------------------------------
               SUCCESS
            ------------------------------------------------- */

            header(
                "Location: profile.php?success=" .
                urlencode("Your profile has been updated successfully.")
            );

            exit();

        } else {

            mysqli_stmt_close($update_stmt);

            /*
             * If database update fails after a new image was
             * uploaded, remove the unused new image.
             */
            if ($uploaded_new_image && $new_image_name !== null) {

                $new_image_path =
                    dirname(__DIR__, 2) .
                    DIRECTORY_SEPARATOR .
                    'images' .
                    DIRECTORY_SEPARATOR .
                    basename($new_image_name);

                if (is_file($new_image_path)) {
                    @unlink($new_image_path);
                }
            }

            $errors[] = "Unable to update your profile. Please try again.";
        }
    }


    /* =====================================================
       SHOW ERROR
    ====================================================== */

    if (!empty($errors)) {

        $error_message = implode(" ", $errors);

    }

} else {

    $name = $staff['name'] ?? '';
    $phone = $staff['phone'] ?? '';
}


/* =========================================================
   CURRENT PROFILE IMAGE
========================================================= */

$current_image = trim($staff['profile_image'] ?? '');

if ($current_image !== '') {

    $profile_image_url =
        "../../images/" .
        rawurlencode($current_image);

} else {

    $profile_image_url =
        "https://ui-avatars.com/api/?name=" .
        urlencode($staff['name']) .
        "&background=2e7d32&color=ffffff&size=300";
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

    <title>Edit Profile | GlowCare Delivery</title>

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Poppins -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Edit Profile CSS -->
    <link
        rel="stylesheet"
        href="../css/edit_profile.css"
    >

</head>

<body>

<div class="edit-profile-page">


    <!-- =====================================================
         TOP BAR
    ====================================================== -->

    <header class="profile-topbar">

        <a
            href="profile.php"
            class="back-btn"
        >
            <i class="bi bi-arrow-left"></i>
            <span>Back to Profile</span>
        </a>


        <div class="topbar-title">

            <i class="bi bi-pencil-square"></i>

            <span>Edit Profile</span>

        </div>


        <div class="topbar-role">

            <i class="bi bi-truck"></i>

            Delivery Partner

        </div>

    </header>


    <!-- =====================================================
         MAIN
    ====================================================== -->

    <main class="edit-container">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <span class="heading-small">
                ACCOUNT SETTINGS
            </span>

            <h1>Edit Profile</h1>

            <p>
                Update your personal information and profile image.
            </p>

        </div>


        <!-- =================================================
             ERROR MESSAGE
        ================================================== -->

        <?php if (!empty($error_message)): ?>

            <div class="alert-message alert-error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($error_message); ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             EDIT CARD
        ================================================== -->

        <section class="edit-card">


            <!-- CARD HEADER -->

            <div class="card-header">

                <div class="card-title-icon">

                    <i class="bi bi-person-gear"></i>

                </div>

                <div>

                    <h2>Personal Information</h2>

                    <p>
                        Keep your delivery partner information up to date.
                    </p>

                </div>

            </div>


            <!-- FORM -->

            <form
                action=""
                method="POST"
                enctype="multipart/form-data"
                id="editProfileForm"
            >


                <!-- =================================================
                     PROFILE IMAGE
                ================================================== -->

                <div class="image-section">

                    <div class="image-preview-wrapper">

                        <img
                            src="<?= htmlspecialchars($profile_image_url); ?>"
                            alt="Profile Image"
                            id="profilePreview"
                            class="profile-preview"
                            onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($staff['name']); ?>&background=2e7d32&color=ffffff&size=300';"
                        >

                    </div>


                    <div class="image-controls">

                        <h3>Profile Image</h3>

                        <p>
                            JPG, PNG or WEBP. Maximum size 2 MB.
                        </p>

                        <label
                            for="profile_image"
                            class="upload-btn"
                        >

                            <i class="bi bi-camera"></i>

                            Choose Image

                        </label>

                        <input
                            type="file"
                            name="profile_image"
                            id="profile_image"
                            accept="image/jpeg,image/png,image/webp"
                            hidden
                        >

                        <span
                            id="fileName"
                            class="file-name"
                        >
                            No new image selected
                        </span>

                    </div>

                </div>


                <!-- =================================================
                     NAME
                ================================================== -->

                <div class="form-group">

                    <label for="name">

                        <i class="bi bi-person"></i>

                        Full Name

                    </label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="<?= htmlspecialchars($name ?? ''); ?>"
                        maxlength="100"
                        required
                        autocomplete="name"
                    >

                    <small>
                        Enter your full name.
                    </small>

                </div>


                <!-- =================================================
                     PHONE
                ================================================== -->

                <div class="form-group">

                    <label for="phone">

                        <i class="bi bi-telephone"></i>

                        Phone Number

                    </label>

                    <input
                        type="text"
                        name="phone"
                        id="phone"
                        value="<?= htmlspecialchars($phone ?? ''); ?>"
                        maxlength="20"
                        autocomplete="tel"
                        placeholder="Enter your phone number"
                    >

                    <small>
                        Enter a valid phone number.
                    </small>

                </div>


                <!-- =================================================
                     EMAIL READ ONLY
                ================================================== -->

                <div class="form-group">

                    <label for="email">

                        <i class="bi bi-envelope"></i>

                        Email Address

                    </label>

                    <input
                        type="email"
                        id="email"
                        value="<?= htmlspecialchars($staff['email'] ?? ''); ?>"
                        readonly
                        class="readonly-input"
                    >

                    <small>
                        Email address cannot be changed from this page.
                    </small>

                </div>


                <!-- =================================================
                     ROLE READ ONLY
                ================================================== -->

                <div class="form-group">

                    <label for="role">

                        <i class="bi bi-person-badge"></i>

                        Account Role

                    </label>

                    <input
                        type="text"
                        id="role"
                        value="Delivery Partner"
                        readonly
                        class="readonly-input"
                    >

                </div>


                <!-- =================================================
                     BUTTONS
                ================================================== -->

                <div class="form-actions">

                    <a
                        href="profile.php"
                        class="cancel-btn"
                    >
                        <i class="bi bi-x-lg"></i>
                        Cancel
                    </a>


                    <button
                        type="submit"
                        class="save-btn"
                    >

                        <i class="bi bi-check-lg"></i>

                        Save Changes

                    </button>

                </div>

            </form>

        </section>


        <!-- =================================================
             SECURITY CARD
        ================================================== -->

        <div class="security-note">

            <div class="security-icon">

                <i class="bi bi-shield-check"></i>

            </div>

            <div>

                <strong>Want to change your password?</strong>

                <p>
                    Password changes are handled separately for
                    better account security.
                </p>

            </div>

            <a href="change_password.php">

                Change Password

                <i class="bi bi-arrow-right"></i>

            </a>

        </div>

    </main>

</div>


<!-- =========================================================
     IMAGE PREVIEW
========================================================= -->

<script>

const imageInput = document.getElementById("profile_image");
const imagePreview = document.getElementById("profilePreview");
const fileName = document.getElementById("fileName");

imageInput.addEventListener("change", function () {

    const file = this.files[0];

    if (!file) {

        fileName.textContent = "No new image selected";

        return;
    }


    /* Maximum 2 MB */

    const maxSize = 2 * 1024 * 1024;

    if (file.size > maxSize) {

        alert("Profile image must be 2 MB or smaller.");

        this.value = "";

        fileName.textContent = "No new image selected";

        return;
    }


    /* Allowed image types */

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type)) {

        alert("Only JPG, PNG, and WEBP images are allowed.");

        this.value = "";

        fileName.textContent = "No new image selected";

        return;
    }


    fileName.textContent = file.name;


    /* Preview */

    const reader = new FileReader();

    reader.onload = function (event) {

        imagePreview.src = event.target.result;

    };

    reader.readAsDataURL(file);

});

</script>


</body>
</html>