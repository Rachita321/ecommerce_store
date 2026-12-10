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
   GET STAFF INFORMATION
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, password, role, status
     FROM staff
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $staff_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$staff || $staff['role'] !== 'delivery_partner') {
    header("Location: ../dashboard.php");
    exit();
}


/* =========================================================
   FORM SUBMISSION
========================================================= */

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    /* -----------------------------------------------------
       REQUIRED FIELDS
    ----------------------------------------------------- */

    if (
        $current_password === '' ||
        $new_password === '' ||
        $confirm_password === ''
    ) {

        $error_message = "Please fill in all password fields.";

    }

    /* -----------------------------------------------------
       VERIFY CURRENT PASSWORD
    ----------------------------------------------------- */

    elseif (!password_verify($current_password, $staff['password'])) {

        $error_message = "Your current password is incorrect.";

    }

    /* -----------------------------------------------------
       PASSWORD LENGTH
    ----------------------------------------------------- */

    elseif (strlen($new_password) < 8) {

        $error_message = "New password must be at least 8 characters long.";

    }

    /* -----------------------------------------------------
       PASSWORD MATCH
    ----------------------------------------------------- */

    elseif ($new_password !== $confirm_password) {

        $error_message = "New password and confirmation password do not match.";

    }

    /* -----------------------------------------------------
       PREVENT SAME PASSWORD
    ----------------------------------------------------- */

    elseif (password_verify($new_password, $staff['password'])) {

        $error_message =
            "Your new password must be different from your current password.";

    }

    /* =====================================================
       UPDATE PASSWORD
    ====================================================== */

    else {

        $hashed_password = password_hash(
            $new_password,
            PASSWORD_DEFAULT
        );

        $update_stmt = mysqli_prepare(
            $conn,
            "UPDATE staff
             SET password = ?
             WHERE id = ?
               AND role = 'delivery_partner'
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $update_stmt,
            "si",
            $hashed_password,
            $staff_id
        );

        if (mysqli_stmt_execute($update_stmt)) {

            mysqli_stmt_close($update_stmt);

            header(
                "Location: profile.php?success=" .
                urlencode("Your password has been changed successfully.")
            );

            exit();

        } else {

            mysqli_stmt_close($update_stmt);

            $error_message =
                "Unable to change your password. Please try again.";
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

    <title>Change Password | GlowCare Delivery</title>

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

    <!-- CSS -->
    <link
        rel="stylesheet"
        href="../css/change_password.css"
    >

</head>

<body>

<div class="password-page">


    <!-- =====================================================
         TOP BAR
    ====================================================== -->

    <header class="password-topbar">

        <a
            href="profile.php"
            class="back-btn"
        >
            <i class="bi bi-arrow-left"></i>
            <span>Back to Profile</span>
        </a>


        <div class="topbar-title">

            <i class="bi bi-shield-lock"></i>

            <span>Change Password</span>

        </div>


        <div class="topbar-role">

            <i class="bi bi-truck"></i>

            Delivery Partner

        </div>

    </header>


    <!-- =====================================================
         MAIN
    ====================================================== -->

    <main class="password-container">


        <!-- PAGE HEADING -->

        <div class="page-heading">

            <span class="heading-small">
                ACCOUNT SECURITY
            </span>

            <h1>Change Password</h1>

            <p>
                Update your password to keep your delivery account secure.
            </p>

        </div>


        <!-- =================================================
             PASSWORD CARD
        ================================================== -->

        <section class="password-card">


            <!-- CARD HEADER -->

            <div class="card-header">

                <div class="card-title-icon">

                    <i class="bi bi-lock"></i>

                </div>

                <div>

                    <h2>Update Your Password</h2>

                    <p>
                        Enter your current password before creating a new one.
                    </p>

                </div>

            </div>


            <!-- ERROR -->

            <?php if ($error_message !== ''): ?>

                <div class="alert-message">

                    <i class="bi bi-exclamation-circle-fill"></i>

                    <span>
                        <?= htmlspecialchars($error_message); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- FORM -->

            <form
                method="POST"
                action=""
                id="passwordForm"
            >


                <!-- CURRENT PASSWORD -->

                <div class="form-group">

                    <label for="current_password">

                        <i class="bi bi-key"></i>

                        Current Password

                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            name="current_password"
                            id="current_password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your current password"
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="current_password"
                            aria-label="Show password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                </div>


                <!-- NEW PASSWORD -->

                <div class="form-group">

                    <label for="new_password">

                        <i class="bi bi-lock"></i>

                        New Password

                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            name="new_password"
                            id="new_password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Enter your new password"
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="new_password"
                            aria-label="Show password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                    <div class="password-rule">

                        <i class="bi bi-info-circle"></i>

                        Password must contain at least 8 characters.

                    </div>

                </div>


                <!-- CONFIRM PASSWORD -->

                <div class="form-group">

                    <label for="confirm_password">

                        <i class="bi bi-check2-circle"></i>

                        Confirm New Password

                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm_password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Re-enter your new password"
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="confirm_password"
                            aria-label="Show password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                    <div
                        class="match-message"
                        id="matchMessage"
                    ></div>

                </div>


                <!-- BUTTONS -->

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

                        <i class="bi bi-shield-check"></i>

                        Change Password

                    </button>

                </div>

            </form>

        </section>


        <!-- =================================================
             SECURITY INFORMATION
        ================================================== -->

        <section class="security-card">

            <div class="security-icon">

                <i class="bi bi-shield-check"></i>

            </div>

            <div class="security-text">

                <h3>Keep Your Account Safe</h3>

                <ul>

                    <li>
                        Use a password that is at least 8 characters long.
                    </li>

                    <li>
                        Do not share your password with anyone.
                    </li>

                    <li>
                        Avoid using passwords you use on other accounts.
                    </li>

                </ul>

            </div>

        </section>


    </main>

</div>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>

/* =========================================================
   SHOW / HIDE PASSWORD
========================================================= */

document.querySelectorAll(".toggle-password").forEach(function(button) {

    button.addEventListener("click", function() {

        const targetId = this.getAttribute("data-target");
        const input = document.getElementById(targetId);
        const icon = this.querySelector("i");

        if (input.type === "password") {

            input.type = "text";

            icon.classList.remove("bi-eye");
            icon.classList.add("bi-eye-slash");

            this.setAttribute("aria-label", "Hide password");

        } else {

            input.type = "password";

            icon.classList.remove("bi-eye-slash");
            icon.classList.add("bi-eye");

            this.setAttribute("aria-label", "Show password");
        }

    });

});


/* =========================================================
   PASSWORD MATCH CHECK
========================================================= */

const newPassword =
    document.getElementById("new_password");

const confirmPassword =
    document.getElementById("confirm_password");

const matchMessage =
    document.getElementById("matchMessage");


function checkPasswordMatch() {

    if (confirmPassword.value === '') {

        matchMessage.textContent = "";

        matchMessage.className = "match-message";

        return;
    }


    if (newPassword.value === confirmPassword.value) {

        matchMessage.innerHTML =
            '<i class="bi bi-check-circle"></i> Passwords match.';

        matchMessage.className =
            "match-message match-success";

    } else {

        matchMessage.innerHTML =
            '<i class="bi bi-x-circle"></i> Passwords do not match.';

        matchMessage.className =
            "match-message match-error";
    }
}


newPassword.addEventListener(
    "input",
    checkPasswordMatch
);

confirmPassword.addEventListener(
    "input",
    checkPasswordMatch
);


/* =========================================================
   FORM VALIDATION
========================================================= */

document.getElementById("passwordForm").addEventListener(
    "submit",
    function(event) {

        if (
            newPassword.value !==
            confirmPassword.value
        ) {

            event.preventDefault();

            alert(
                "New password and confirmation password do not match."
            );

            confirmPassword.focus();

            return;
        }


        if (newPassword.value.length < 8) {

            event.preventDefault();

            alert(
                "New password must be at least 8 characters long."
            );

            newPassword.focus();
        }

    }
);

</script>


</body>
</html>