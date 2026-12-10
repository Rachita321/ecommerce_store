<?php

/* =========================================================
   GLOWCARE — EDIT PROFILE
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];


/* =========================================================
   LOAD USER
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM users WHERE id = ? LIMIT 1"
);

if (!$stmt) {
    header('Location: profile.php');
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);

$user = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}


/* =========================================================
   FORM MESSAGES
========================================================= */

$successMessage = '';
$errorMessage   = '';


/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();


    /* -----------------------------------------------------
       PERSONAL
    ----------------------------------------------------- */

    $name     = trim($_POST['name']     ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $birthday = trim($_POST['birthday'] ?? '');
    $gender   = trim($_POST['gender']   ?? '');


    /* -----------------------------------------------------
       ADDRESS
    ----------------------------------------------------- */

    $province = trim($_POST['province'] ?? '');
    $city     = trim($_POST['city']     ?? '');
    $address  = trim($_POST['address']  ?? '');


    /* -----------------------------------------------------
       PASSWORD
    ----------------------------------------------------- */

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password']     ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    /* -----------------------------------------------------
       VALIDATION
    ----------------------------------------------------- */

    if ($name === '') {
        $errorMessage = 'Please enter your full name.';
    } elseif (mb_strlen($name) > 100) {
        $errorMessage = 'Name must be 100 characters or fewer.';
    } elseif ($phone === '') {
        $errorMessage = 'Please enter your phone number.';
    } elseif (mb_strlen($phone) > 20) {
        $errorMessage = 'Phone number is too long.';
    } elseif ($birthday !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $birthday);
        if (!$date || $date->format('Y-m-d') !== $birthday) {
            $errorMessage = 'Please enter a valid birthday.';
        }
    } elseif ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $errorMessage = 'Please select a valid gender.';
    }


    /* -----------------------------------------------------
       PASSWORD VALIDATION
    ----------------------------------------------------- */

    if ($errorMessage === '' && $newPassword !== '') {

        if ($currentPassword === '') {
            $errorMessage = 'Please enter your current password.';
        } elseif (mb_strlen($newPassword) < 8) {
            $errorMessage = 'New password must be at least 8 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMessage = 'New password and confirmation do not match.';
        }
    }


    /* -----------------------------------------------------
       PROFILE IMAGE UPLOAD
    ----------------------------------------------------- */

    $profileImage = basename(trim((string) ($user['profile_image'] ?? '')));

    if (
        $errorMessage === '' &&
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['profile_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errorMessage = 'There was a problem uploading the profile picture.';

        } elseif ($file['size'] > 5 * 1024 * 1024) {

            $errorMessage = 'Profile picture must be smaller than 5 MB.';

        } else {

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!isset($allowedTypes[$mimeType])) {

                $errorMessage = 'Only JPG, PNG, and WEBP images are allowed.';

            } else {

                $extension       = $allowedTypes[$mimeType];
                $uploadDirectory = __DIR__ . '/uploads/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                $newFileName = 'profile_'
                    . $userId . '_'
                    . bin2hex(random_bytes(8)) . '.'
                    . $extension;

                $destination = $uploadDirectory . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $destination)) {

                    /* Delete old profile image */

                    if (
                        $profileImage !== '' &&
                        $profileImage !== 'default-user.png'
                    ) {

                        $oldPath = $uploadDirectory . $profileImage;

                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    $profileImage = $newFileName;

                } else {

                    $errorMessage = 'Unable to save the profile picture.';
                }
            }
        }
    }


    /* -----------------------------------------------------
       UPDATE USER
    ----------------------------------------------------- */

    if ($errorMessage === '') {

        $birthdayValue = $birthday !== '' ? $birthday : null;
        $genderValue   = $gender   !== '' ? $gender   : null;
        $provinceValue = $province !== '' ? $province : null;
        $cityValue     = $city     !== '' ? $city     : null;
        $addressValue  = $address  !== '' ? $address  : null;

        $updateSql = "
            UPDATE users
            SET
                name = ?,
                phone = ?,
                birthday = ?,
                gender = ?,
                province = ?,
                city = ?,
                address = ?,
                profile_image = ?
            WHERE id = ?
        ";

        $updateStmt = mysqli_prepare($conn, $updateSql);

        if (!$updateStmt) {

            $errorMessage = 'Unable to prepare profile update.';

        } else {

            mysqli_stmt_bind_param(
                $updateStmt,
                'ssssssssi',
                $name,
                $phone,
                $birthdayValue,
                $genderValue,
                $provinceValue,
                $cityValue,
                $addressValue,
                $profileImage,
                $userId
            );

            if (!mysqli_stmt_execute($updateStmt)) {
                $errorMessage = 'Unable to update your profile.';
            }

            mysqli_stmt_close($updateStmt);
        }
    }


    /* -----------------------------------------------------
       UPDATE PASSWORD
    ----------------------------------------------------- */

    if ($errorMessage === '' && $newPassword !== '') {

        $passwordHash = (string) ($user['password'] ?? '');

        if ($passwordHash === '') {

            $errorMessage = 'Password information could not be found.';

        } elseif (!password_verify($currentPassword, $passwordHash)) {

            $errorMessage = 'Your current password is incorrect.';

        } else {

            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $passwordStmt = mysqli_prepare(
                $conn,
                "UPDATE users SET password = ? WHERE id = ?"
            );

            if (!$passwordStmt) {

                $errorMessage = 'Unable to prepare password update.';

            } else {

                mysqli_stmt_bind_param(
                    $passwordStmt,
                    'si',
                    $newPasswordHash,
                    $userId
                );

                if (!mysqli_stmt_execute($passwordStmt)) {
                    $errorMessage = 'Unable to change your password.';
                }

                mysqli_stmt_close($passwordStmt);
            }
        }
    }


    /* -----------------------------------------------------
       SUCCESS
    ----------------------------------------------------- */

    if ($errorMessage === '') {
        header('Location: profile.php?updated=1');
        exit();
    }


    /* -----------------------------------------------------
       RE-READ USER SO THE FORM SHOWS LATEST VALUES
    ----------------------------------------------------- */

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
    }
}


/* =========================================================
   PROFILE IMAGE PATH
========================================================= */

$imageFile = basename(trim((string) ($user['profile_image'] ?? '')));

$image = profileImagePath($imageFile);

?>
<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Profile | GlowCare</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/edit_profile.css">

</head>

<body>

<?php include 'includes/header.php'; ?>


<main class="edit-profile-page">


    <!-- PAGE HEADER -->
    <section class="edit-profile-header">
        <div class="edit-header-icon">
            <i class="fa-solid fa-user-pen"></i>
        </div>
        <div>
            <p class="edit-kicker">ACCOUNT SETTINGS</p>
            <h1>Edit Profile</h1>
            <p>Manage your personal information, address, profile picture, and password in one place.</p>
        </div>
    </section>


    <!-- ERROR -->
    <?php if ($errorMessage !== ''): ?>
        <div class="edit-alert error-alert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= e($errorMessage); ?></span>
        </div>
    <?php endif; ?>


    <!-- FORM -->
    <form
        method="POST"
        enctype="multipart/form-data"
        class="edit-profile-form"
        id="editProfileForm"
    >

        <?= csrf_field(); ?>


        <!-- PERSONAL INFORMATION -->
        <section class="edit-section">

            <div class="section-heading">
                <div class="section-icon">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div>
                    <h2>Personal Information</h2>
                    <p>Keep your basic account information up to date.</p>
                </div>
            </div>


            <div class="profile-picture-area">

                <div class="profile-preview">
                    <img
                        src="<?= e($image); ?>"
                        alt="Profile picture"
                        id="profilePreview"
                        onerror="this.onerror=null;this.src='images/default-user.png';"
                    >
                </div>

                <div class="profile-upload-content">
                    <h3>Profile Picture</h3>
                    <p>JPG, PNG or WEBP. Maximum 5 MB.</p>

                    <label for="profile_image" class="upload-btn">
                        <i class="fa-solid fa-camera"></i>
                        Choose Picture
                    </label>

                    <input
                        type="file"
                        name="profile_image"
                        id="profile_image"
                        accept="image/jpeg,image/png,image/webp"
                        hidden
                    >
                </div>
            </div>


            <div class="edit-grid">

                <div class="form-group">
                    <label for="name"><i class="fa-solid fa-user"></i> Full Name</label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="<?= e($user['name'] ?? ''); ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email"><i class="fa-solid fa-envelope"></i> Email</label>
                    <input
                        type="email"
                        id="email"
                        value="<?= e($user['email'] ?? ''); ?>"
                        readonly
                    >
                    <small>Email cannot be changed here.</small>
                </div>

                <div class="form-group">
                    <label for="phone"><i class="fa-solid fa-phone"></i> Phone Number</label>
                    <input
                        type="tel"
                        name="phone"
                        id="phone"
                        value="<?= e($user['phone'] ?? ''); ?>"
                        maxlength="20"
                    >
                </div>

                <div class="form-group">
                    <label for="birthday"><i class="fa-solid fa-cake-candles"></i> Birthday</label>
                    <input
                        type="date"
                        name="birthday"
                        id="birthday"
                        value="<?= e($user['birthday'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="gender"><i class="fa-solid fa-venus-mars"></i> Gender</label>
                    <select name="gender" id="gender">
                        <option value="">Select Gender</option>
                        <option value="Male"   <?= (($user['gender'] ?? '') === 'Male')   ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?= (($user['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
                        <option value="Other"  <?= (($user['gender'] ?? '') === 'Other')  ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

            </div>

        </section>


        <!-- ADDRESS -->
        <section class="edit-section">

            <div class="section-heading">
                <div class="section-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
                <div>
                    <h2>Address Information</h2>
                    <p>Your delivery address for GlowCare orders.</p>
                </div>
            </div>

            <div class="edit-grid">

                <div class="form-group">
                    <label for="province"><i class="fa-solid fa-map"></i> Province</label>
                    <select name="province" id="province">
                        <option value="">Select Province</option>
                        <?php
                        $provinces = [
                            'Koshi', 'Madhesh', 'Bagmati', 'Gandaki',
                            'Lumbini', 'Karnali', 'Sudurpashchim'
                        ];
                        foreach ($provinces as $p):
                        ?>
                            <option
                                value="<?= e($p); ?>"
                                <?= (($user['province'] ?? '') === $p) ? 'selected' : ''; ?>
                            >
                                <?= e($p); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="city"><i class="fa-solid fa-city"></i> City</label>
                    <input
                        type="text"
                        name="city"
                        id="city"
                        value="<?= e($user['city'] ?? ''); ?>"
                        maxlength="100"
                    >
                </div>

                <div class="form-group full-width">
                    <label for="address"><i class="fa-solid fa-house"></i> Full Address</label>
                    <textarea
                        name="address"
                        id="address"
                        rows="4"
                        maxlength="255"
                    ><?= e($user['address'] ?? ''); ?></textarea>
                </div>

            </div>

        </section>


        <!-- PASSWORD -->
        <section class="edit-section password-section">

            <div class="section-heading">
                <div class="section-icon password-icon">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div>
                    <h2>Change Password</h2>
                    <p>Leave these fields empty if you do not want to change your password.</p>
                </div>
            </div>


            <div class="password-notice">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Use at least 8 characters for a stronger password.</span>
            </div>


            <div class="edit-grid">

                <div class="form-group">
                    <label for="current_password"><i class="fa-solid fa-key"></i> Current Password</label>
                    <div class="password-input">
                        <input
                            type="password"
                            name="current_password"
                            id="current_password"
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-target="current_password"
                            aria-label="Show password"
                        >
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>


                <div class="form-group">
                    <label for="new_password"><i class="fa-solid fa-lock"></i> New Password</label>
                    <div class="password-input">
                        <input
                            type="password"
                            name="new_password"
                            id="new_password"
                            minlength="8"
                            autocomplete="new-password"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-target="new_password"
                            aria-label="Show password"
                        >
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>


                <div class="form-group full-width">
                    <label for="confirm_password"><i class="fa-solid fa-circle-check"></i> Confirm New Password</label>
                    <div class="password-input">
                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm_password"
                            minlength="8"
                            autocomplete="new-password"
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-target="confirm_password"
                            aria-label="Show password"
                        >
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

            </div>

        </section>


        <!-- ACTIONS -->
        <div class="edit-actions">

            <a href="profile.php" class="cancel-btn">
                <i class="fa-solid fa-arrow-left"></i> Cancel
            </a>

            <button type="submit" class="save-btn">
                <i class="fa-solid fa-floppy-disk"></i> Save Changes
            </button>

        </div>

    </form>

</main>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* =========================================================
   PROFILE IMAGE PREVIEW
========================================================= */
const imageInput = document.getElementById('profile_image');
const profilePreview = document.getElementById('profilePreview');

if (imageInput && profilePreview) {
    imageInput.addEventListener('change', function () {

        const file = this.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            alert('Please select a valid image.');
            this.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Profile picture must be smaller than 5 MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (event) {
            profilePreview.src = event.target.result;
        };
        reader.readAsDataURL(file);
    });
}


/* =========================================================
   SHOW / HIDE PASSWORD
========================================================= */
document.querySelectorAll('.password-toggle').forEach(function (button) {
    button.addEventListener('click', function () {

        const targetId = this.dataset.target;
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');

        if (!input) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});


/* =========================================================
   PASSWORD VALIDATION ON SUBMIT
========================================================= */
const editForm = document.getElementById('editProfileForm');

if (editForm) {
    editForm.addEventListener('submit', function (event) {

        const newPassword     = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const currentPassword = document.getElementById('current_password').value;

        if (newPassword !== '') {

            if (currentPassword === '') {
                event.preventDefault();
                alert('Please enter your current password.');
                return;
            }

            if (newPassword.length < 8) {
                event.preventDefault();
                alert('New password must be at least 8 characters long.');
                return;
            }

            if (newPassword !== confirmPassword) {
                event.preventDefault();
                alert('New password and confirmation do not match.');
                return;
            }
        }
    });
}
</script>

</body>
</html>