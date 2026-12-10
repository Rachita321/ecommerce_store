<?php

session_start();

/* =========================================================
   ADMIN LOGIN CHECK
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/* =========================================================
   PAGE SETTINGS
========================================================= */

$page = "staff";
$pageTitle = "Add Staff / Delivery Partner";


/* =========================================================
   DATABASE
========================================================= */

include "../php/db.php";


/* =========================================================
   FORM VARIABLES
========================================================= */

$name = "";
$email = "";
$phone = "";
$role = "staff";

$error = "";
$success = "";


/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $role = $_POST["role"] ?? "staff";


    /* =====================================================
       VALIDATION
    ===================================================== */

    if (
        $name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === "" ||
        $role === ""
    ) {

        $error = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (!in_array($role, ["staff", "delivery_partner"], true)) {

        $error = "Invalid account role.";

    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";
    }


    /* =====================================================
       PHONE VALIDATION
    ===================================================== */

    if ($error === "" && $phone !== "") {

        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {

            $error = "Please enter a valid phone number.";
        }
    }


    /* =====================================================
       PROFILE IMAGE VARIABLES
    ===================================================== */

    $new_file_name = null;

    $upload_directory = __DIR__ . "/../uploads/staff/";


    /* =====================================================
       CHECK EMAIL
    ===================================================== */

    if ($error === "") {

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

            $error = "Could not check email: " . mysqli_error($conn);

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

                $error =
                    "An account with this email already exists.";
            }

            mysqli_stmt_close($check_stmt);
        }
    }


    /* =====================================================
       PROFILE IMAGE VALIDATION
    ===================================================== */

    if (
        $error === "" &&
        isset($_FILES["profile_image"]) &&
        $_FILES["profile_image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if (
            $_FILES["profile_image"]["error"] !==
            UPLOAD_ERR_OK
        ) {

            $error =
                "There was a problem uploading the profile picture.";

        } else {

            $file_tmp =
                $_FILES["profile_image"]["tmp_name"];

            $file_name =
                $_FILES["profile_image"]["name"];

            $file_size =
                (int) $_FILES["profile_image"]["size"];

            $extension =
                strtolower(
                    pathinfo(
                        $file_name,
                        PATHINFO_EXTENSION
                    )
                );


            /* =================================================
               ALLOWED EXTENSIONS
            ================================================= */

            $allowed_extensions = [
                "jpg",
                "jpeg",
                "png",
                "webp"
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


            /* =================================================
               MAXIMUM SIZE
            ================================================= */

            if (
                $error === "" &&
                $file_size > 2 * 1024 * 1024
            ) {

                $error =
                    "Profile image must be smaller than 2MB.";
            }


            /* =================================================
               CHECK ACTUAL IMAGE
            ================================================= */

            if ($error === "") {

                $image_info =
                    @getimagesize($file_tmp);

                if ($image_info === false) {

                    $error =
                        "The uploaded file is not a valid image.";
                }
            }


            /* =================================================
               GENERATE UNIQUE FILE NAME
            ================================================= */

            if ($error === "") {

                $new_file_name =
                    "staff_" .
                    time() .
                    "_" .
                    bin2hex(random_bytes(5)) .
                    "." .
                    $extension;
            }
        }
    }


    /* =====================================================
       CREATE UPLOAD DIRECTORY
    ===================================================== */

    if (
        $error === "" &&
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

                $error =
                    "Could not create the staff image folder.";
            }
        }
    }


    /* =====================================================
       INSERT STAFF ACCOUNT
    ===================================================== */

    if ($error === "") {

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
            (?, ?, ?, ?, ?, 'Active', ?)
        ";


        $stmt = mysqli_prepare(
            $conn,
            $insert_sql
        );


        if (!$stmt) {

            $error =
                "Database error: " .
                mysqli_error($conn);

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "ssssss",
                $name,
                $email,
                $hashed_password,
                $phone,
                $role,
                $new_file_name
            );


            /* =================================================
               EXECUTE INSERT
            ================================================= */

            if (mysqli_stmt_execute($stmt)) {

                $created_id =
                    mysqli_insert_id($conn);


                /* =================================================
                   MOVE PROFILE IMAGE
                ================================================= */

                if ($new_file_name !== null) {

                    $destination =
                        $upload_directory .
                        $new_file_name;


                    if (
                        !move_uploaded_file(
                            $_FILES["profile_image"]["tmp_name"],
                            $destination
                        )
                    ) {

                        /* -----------------------------------------
                           Delete database record if image failed
                        ----------------------------------------- */

                        $delete_stmt =
                            mysqli_prepare(
                                $conn,
                                "DELETE FROM staff WHERE id = ?"
                            );


                        if ($delete_stmt) {

                            mysqli_stmt_bind_param(
                                $delete_stmt,
                                "i",
                                $created_id
                            );

                            mysqli_stmt_execute(
                                $delete_stmt
                            );

                            mysqli_stmt_close(
                                $delete_stmt
                            );
                        }


                        $error =
                            "Staff account could not be created because the profile picture could not be uploaded.";
                    }
                }


                /* =================================================
                   SUCCESS
                ================================================= */

                if ($error === "") {

                    mysqli_stmt_close($stmt);

                    header(
                        "Location: delivery_partners.php?success=added"
                    );

                    exit();
                }

            } else {

                $error =
                    "Could not create account: " .
                    mysqli_stmt_error($stmt);
            }


            mysqli_stmt_close($stmt);
        }
    }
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
                    Add Staff / Delivery Partner
                </h1>

                <p>
                    Create a new GlowCare staff account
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

        <?php if ($error !== ""): ?>

            <div class="alert error">

                <i class="bi bi-exclamation-circle"></i>

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    "UTF-8"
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
                     PROFILE PICTURE
                ================================================== -->

                <div class="profile-upload-section">

                    <div class="profile-preview-wrapper">

                        <img
                            src="../images/default-user.png"
                            id="imagePreview"
                            class="profile-preview"
                            alt="Profile Preview"
                        >

                    </div>


                    <div class="profile-upload-content">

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
                            "UTF-8"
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
                            "UTF-8"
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
                            "UTF-8"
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
                            <?= $role === "staff"
                                ? "selected"
                                : ""; ?>
                        >
                            Staff
                        </option>


                        <option
                            value="delivery_partner"
                            <?= $role === "delivery_partner"
                                ? "selected"
                                : ""; ?>
                        >
                            Delivery Partner
                        </option>

                    </select>

                </div>


                <!-- =================================================
                     PASSWORD
                ================================================== -->

                <div class="form-group">

                    <label for="password">

                        Password

                        <span>*</span>

                    </label>


                    <div class="password-field">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimum 8 characters"
                            required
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

                </div>


                <!-- =================================================
                     CONFIRM PASSWORD
                ================================================== -->

                <div class="form-group">

                    <label for="confirm_password">

                        Confirm Password

                        <span>*</span>

                    </label>


                    <div class="password-field">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter password"
                            required
                        >


                        <button
                            type="button"
                            onclick="togglePassword(
                                'confirm_password',
                                this
                            )"
                        >

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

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

                        <i class="bi bi-person-plus"></i>

                        Create Account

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
   PROFILE IMAGE PREVIEW
========================================================= */

const profileImage =
    document.getElementById(
        "profile_image"
    );

const imagePreview =
    document.getElementById(
        "imagePreview"
    );


if (profileImage) {

    profileImage.addEventListener(
        "change",
        function(event) {

            const file =
                event.target.files[0];


            if (!file) {
                return;
            }


            /* -----------------------------------------
               Allowed image types
            ----------------------------------------- */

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

                event.target.value = "";

                imagePreview.src =
                    "../images/default-user.png";

                return;
            }


            /* -----------------------------------------
               Maximum 2MB
            ----------------------------------------- */

            if (
                file.size >
                2 * 1024 * 1024
            ) {

                alert(
                    "Profile picture must be smaller than 2MB."
                );

                event.target.value = "";

                imagePreview.src =
                    "../images/default-user.png";

                return;
            }


            /* -----------------------------------------
               Preview
            ----------------------------------------- */

            const reader =
                new FileReader();


            reader.onload =
                function(e) {

                    imagePreview.src =
                        e.target.result;
                };


            reader.readAsDataURL(file);

        }
    );
}

</script>


<?php include "includes/footer.php"; ?>