<?php

session_start();

/* =====================================
   ADMIN AUTHENTICATION
===================================== */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/* =====================================
   PAGE SETTINGS
===================================== */

$page = "categories";
$pageTitle = "Edit Category";

include "../php/db.php";


/* =====================================
   CHECK DATABASE CONNECTION
===================================== */

if (!isset($conn) || !$conn) {
    die("Database connection failed.");
}


/* =====================================
   CHECK CATEGORY ID
===================================== */

if (
    !isset($_GET['id']) ||
    !filter_var($_GET['id'], FILTER_VALIDATE_INT)
) {
    header("Location: categories.php");
    exit();
}

$id = (int) $_GET['id'];


/* =====================================
   GET CATEGORY
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, description, image, status
     FROM categories
     WHERE id = ?"
);

if (!$stmt) {
    die("Database query failed.");
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);

    header("Location: categories.php");
    exit();
}

$category = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =====================================
   VARIABLES
===================================== */

$message = "";

$name = $category['name'];
$description = $category['description'] ?? '';
$status = $category['status'] ?? 'Active';


/* =====================================
   UPDATE CATEGORY
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {

    /* ---------------------------------
       GET FORM DATA
    --------------------------------- */

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Active';


    /* ---------------------------------
       VALIDATE CATEGORY NAME
    --------------------------------- */

    if ($name === '') {

        $message = "
            <div class='error-message'>
                Category name is required.
            </div>
        ";

    } elseif (mb_strlen($name) > 100) {

        $message = "
            <div class='error-message'>
                Category name must not exceed 100 characters.
            </div>
        ";

    } else {

        /* ---------------------------------
           VALIDATE STATUS
        --------------------------------- */

        if (!in_array($status, ['Active', 'Hidden'], true)) {
            $status = 'Active';
        }


        /* ---------------------------------
           KEEP CURRENT IMAGE
        --------------------------------- */

        $oldImage = $category['image'];
        $newImage = $oldImage;
        $uploadedNewImage = false;
        $newImagePath = null;


        /* =================================
           IMAGE UPLOAD
        ================================= */

        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            /* ---------------------------------
               CHECK UPLOAD ERROR
            --------------------------------- */

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                $message = "
                    <div class='error-message'>
                        Image upload failed. Please try again.
                    </div>
                ";

            } else {

                $tmpName = $_FILES['image']['tmp_name'];
                $originalName = $_FILES['image']['name'];
                $fileSize = $_FILES['image']['size'];


                /* ---------------------------------
                   CHECK FILE SIZE
                   Maximum: 5 MB
                --------------------------------- */

                $maxFileSize = 5 * 1024 * 1024;

                if ($fileSize > $maxFileSize) {

                    $message = "
                        <div class='error-message'>
                            Image size must not exceed 5 MB.
                        </div>
                    ";

                } elseif (!is_uploaded_file($tmpName)) {

                    $message = "
                        <div class='error-message'>
                            Invalid uploaded file.
                        </div>
                    ";

                } else {

                    /* ---------------------------------
                       CHECK MIME TYPE
                    --------------------------------- */

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);

                    if ($finfo === false) {

                        $message = "
                            <div class='error-message'>
                                Unable to validate image type.
                            </div>
                        ";

                    } else {

                        $fileType = finfo_file(
                            $finfo,
                            $tmpName
                        );

                        finfo_close($finfo);


                        if (!isset($allowedTypes[$fileType])) {

                            $message = "
                                <div class='error-message'>
                                    Only JPG, PNG and WEBP images are allowed.
                                </div>
                            ";

                        } else {

                            /* ---------------------------------
                               CHECK IMAGE CONTENT
                            --------------------------------- */

                            $imageInfo = @getimagesize($tmpName);

                            if ($imageInfo === false) {

                                $message = "
                                    <div class='error-message'>
                                        The uploaded file is not a valid image.
                                    </div>
                                ";

                            } else {

                                /* ---------------------------------
                                   CREATE UPLOAD DIRECTORY
                                --------------------------------- */

                                $uploadDirectory =
                                    __DIR__ .
                                    "/../uploads/categories/";

                                if (!is_dir($uploadDirectory)) {

                                    if (
                                        !mkdir(
                                            $uploadDirectory,
                                            0755,
                                            true
                                        )
                                    ) {

                                        $message = "
                                            <div class='error-message'>
                                                Unable to create image upload directory.
                                            </div>
                                        ";
                                    }
                                }


                                /* ---------------------------------
                                   UPLOAD NEW IMAGE
                                --------------------------------- */

                                if ($message === '') {

                                    $extension =
                                        $allowedTypes[$fileType];

                                    $newImage =
                                        time() .
                                        "_" .
                                        bin2hex(random_bytes(8)) .
                                        "." .
                                        $extension;

                                    $newImagePath =
                                        $uploadDirectory .
                                        $newImage;


                                    if (
                                        move_uploaded_file(
                                            $tmpName,
                                            $newImagePath
                                        )
                                    ) {

                                        $uploadedNewImage = true;

                                    } else {

                                        $message = "
                                            <div class='error-message'>
                                                Failed to upload the image.
                                            </div>
                                        ";
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }


        /* =================================
           UPDATE DATABASE
        ================================= */

        if ($message === '') {

            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE categories
                 SET
                    name = ?,
                    description = ?,
                    image = ?,
                    status = ?
                 WHERE id = ?"
            );


            if (!$updateStmt) {

                /* Delete newly uploaded image
                   if query preparation fails */

                if (
                    $uploadedNewImage &&
                    $newImagePath !== null &&
                    file_exists($newImagePath)
                ) {
                    unlink($newImagePath);
                }

                $message = "
                    <div class='error-message'>
                        Unable to prepare database update.
                    </div>
                ";

            } else {

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "ssssi",
                    $name,
                    $description,
                    $newImage,
                    $status,
                    $id
                );


                /* ---------------------------------
                   EXECUTE UPDATE
                --------------------------------- */

                if (mysqli_stmt_execute($updateStmt)) {

                    mysqli_stmt_close($updateStmt);


                    /* ---------------------------------
                       DELETE OLD IMAGE ONLY AFTER
                       DATABASE UPDATE SUCCEEDS
                    --------------------------------- */

                    if (
                        $uploadedNewImage &&
                        !empty($oldImage)
                    ) {

                        $oldImagePath =
                            __DIR__ .
                            "/../uploads/categories/" .
                            basename($oldImage);

                        if (
                            file_exists($oldImagePath) &&
                            is_file($oldImagePath)
                        ) {

                            unlink($oldImagePath);
                        }
                    }


                    /* ---------------------------------
                       SUCCESS
                    --------------------------------- */

                    header("Location: categories.php?updated=1");
                    exit();

                } else {

                    mysqli_stmt_close($updateStmt);


                    /* ---------------------------------
                       DELETE NEW IMAGE IF DB UPDATE
                       FAILED
                    --------------------------------- */

                    if (
                        $uploadedNewImage &&
                        $newImagePath !== null &&
                        file_exists($newImagePath)
                    ) {

                        unlink($newImagePath);
                    }


                    $message = "
                        <div class='error-message'>
                            Unable to update category.
                            Please try again.
                        </div>
                    ";
                }
            }
        }
    }
}


/* =====================================
   ADMIN HEADER
===================================== */

include "includes/header.php";
?>

<link
    rel="stylesheet"
    href="css/category_form.css"
>

<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>


    <div class="content">

        <div class="form-card">

            <h2>Edit Category</h2>


            <!-- MESSAGE -->

            <?php if (!empty($message)): ?>

                <?= $message ?>

            <?php endif; ?>


            <!-- FORM -->

            <form
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- =================================
                     CATEGORY NAME
                ================================== -->

                <label for="name">
                    Category Name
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
                    maxlength="100"
                    required
                >


                <!-- =================================
                     DESCRIPTION
                ================================== -->

                <label for="description">
                    Description
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="5"
                ><?= htmlspecialchars(
                    $description,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?></textarea>


                <!-- =================================
                     CURRENT IMAGE
                ================================== -->

                <?php if (!empty($category['image'])): ?>

                    <label>
                        Current Image
                    </label>


                    <div class="current-image">

                        <img
                            src="../uploads/categories/<?= htmlspecialchars(
                                $category['image'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            alt="<?= htmlspecialchars(
                                $category['name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            onerror="this.style.display='none';"
                        >

                    </div>

                <?php endif; ?>


                <!-- =================================
                     CHANGE IMAGE
                ================================== -->

                <label for="image">
                    Change Image
                </label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small>
                    JPG, PNG or WEBP. Maximum size: 5 MB.
                </small>


                <!-- =================================
                     STATUS
                ================================== -->

                <label for="status">
                    Status
                </label>

                <select
                    id="status"
                    name="status"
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
                        value="Hidden"
                        <?= $status === 'Hidden'
                            ? 'selected'
                            : ''; ?>
                    >
                        Hidden
                    </option>

                </select>


                <!-- =================================
                     BUTTONS
                ================================== -->

                <div class="buttons">

                    <button
                        type="submit"
                        name="update"
                    >
                        Update Category
                    </button>


                    <a href="categories.php">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>