<?php

session_start();

/* =========================================
   ADMIN AUTHENTICATION
========================================= */

if (!isset($_SESSION['admin_id'])) {

    header("Location: Adminlogin.php");
    exit();

}


/* =========================================
   DATABASE
========================================= */

include "../php/db.php";


/* =========================================
   PAGE INFORMATION
========================================= */

$page = "categories";
$pageTitle = "Add Category";


/* =========================================
   VARIABLES
========================================= */

$error = "";
$success = "";

$name = "";
$description = "";
$status = "Active";


/* =========================================
   ADD CATEGORY
========================================= */

if (isset($_POST['add_category'])) {


    /* -----------------------------------------
       GET FORM VALUES
    ----------------------------------------- */

    $name = trim($_POST['name'] ?? '');

    $description = trim(
        $_POST['description'] ?? ''
    );

    $status = $_POST['status'] ?? 'Active';


    /* -----------------------------------------
       VALIDATE STATUS
    ----------------------------------------- */

    $allowedStatuses = [
        'Active',
        'Hidden'
    ];

    if (!in_array($status, $allowedStatuses, true)) {

        $status = "Active";

    }


    /* -----------------------------------------
       BASIC VALIDATION
    ----------------------------------------- */

    if ($name === '') {

        $error = "Please enter a category name.";

    }

    elseif (mb_strlen($name) > 100) {

        $error = "Category name cannot exceed 100 characters.";

    }


    /* -----------------------------------------
       CHECK DUPLICATE CATEGORY
    ----------------------------------------- */

    if ($error === "") {


        $check = mysqli_prepare(
            $conn,
            "
            SELECT id
            FROM categories
            WHERE LOWER(name) = LOWER(?)
            LIMIT 1
            "
        );


        if (!$check) {

            $error = "Unable to check category name.";

        }

        else {

            mysqli_stmt_bind_param(
                $check,
                "s",
                $name
            );


            mysqli_stmt_execute($check);


            $checkResult =
                mysqli_stmt_get_result($check);


            if (
                $checkResult &&
                mysqli_num_rows($checkResult) > 0
            ) {

                $error =
                    "This category already exists.";

            }


            mysqli_stmt_close($check);

        }

    }


    /* =========================================
       IMAGE UPLOAD
    ========================================= */

    $image = "";


    if ($error === "") {


        if (
            !isset($_FILES['image']) ||
            $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE
        ) {

            $error =
                "Please select a category image.";

        }

        elseif (
            $_FILES['image']['error']
            !== UPLOAD_ERR_OK
        ) {

            $error =
                "There was a problem uploading the category image.";

        }

        else {


            $fileName =
                $_FILES['image']['name'];

            $tmpName =
                $_FILES['image']['tmp_name'];

            $fileSize =
                (int)$_FILES['image']['size'];


            /* -----------------------------------------
               ALLOWED FILE TYPES
            ----------------------------------------- */

            $allowedExtensions = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];


            $allowedMimeTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];


            $extension = strtolower(
                pathinfo(
                    $fileName,
                    PATHINFO_EXTENSION
                )
            );


            /* -----------------------------------------
               FILE SIZE
            ----------------------------------------- */

            if ($fileSize > 2 * 1024 * 1024) {

                $error =
                    "Category image must be less than 2 MB.";

            }


            /* -----------------------------------------
               EXTENSION CHECK
            ----------------------------------------- */

            elseif (
                !in_array(
                    $extension,
                    $allowedExtensions,
                    true
                )
            ) {

                $error =
                    "Only JPG, JPEG, PNG and WEBP images are allowed.";

            }


            else {


                /* -----------------------------------------
                   MIME TYPE CHECK
                ----------------------------------------- */

                $finfo =
                    finfo_open(FILEINFO_MIME_TYPE);


                $mimeType =
                    finfo_file(
                        $finfo,
                        $tmpName
                    );


                finfo_close($finfo);


                if (
                    !in_array(
                        $mimeType,
                        $allowedMimeTypes,
                        true
                    )
                ) {

                    $error =
                        "Invalid category image file.";

                }

                else {


                    /* -----------------------------------------
                       UPLOAD DIRECTORY
                    ----------------------------------------- */

                    $uploadDirectory =
                        "../uploads/categories/";


                    if (
                        !is_dir(
                            $uploadDirectory
                        )
                    ) {

                        if (
                            !mkdir(
                                $uploadDirectory,
                                0755,
                                true
                            )
                        ) {

                            $error =
                                "Unable to create category image folder.";

                        }

                    }


                    /* -----------------------------------------
                       GENERATE SAFE UNIQUE FILE NAME
                    ----------------------------------------- */

                    if ($error === "") {


                        try {

                            $randomName =
                                bin2hex(
                                    random_bytes(8)
                                );

                        }

                        catch (Exception $e) {

                            $randomName =
                                uniqid();

                        }


                        $image =
                            "category_" .
                            time() .
                            "_" .
                            $randomName .
                            "." .
                            $extension;


                        $uploadPath =
                            $uploadDirectory .
                            $image;


                        /* -----------------------------------------
                           MOVE IMAGE
                        ----------------------------------------- */

                        if (
                            !move_uploaded_file(
                                $tmpName,
                                $uploadPath
                            )
                        ) {

                            $error =
                                "Unable to save the category image.";

                            $image = "";

                        }

                    }

                }

            }

        }

    }


    /* =========================================
       INSERT CATEGORY
    ========================================= */

    if ($error === "") {


        $insert = mysqli_prepare(
            $conn,
            "
            INSERT INTO categories
            (
                name,
                description,
                image,
                status
            )
            VALUES (?, ?, ?, ?)
            "
        );


        if (!$insert) {

            $error =
                "Unable to prepare category registration.";

        }

        else {


            mysqli_stmt_bind_param(
                $insert,
                "ssss",
                $name,
                $description,
                $image,
                $status
            );


            if (
                mysqli_stmt_execute($insert)
            ) {


                mysqli_stmt_close($insert);


                /* -----------------------------------------
                   SUCCESS
                ----------------------------------------- */

                header(
                    "Location: Categories.php?success=1"
                );

                exit();

            }

            else {


                $error =
                    "Unable to add category. Please try again.";


                /* -----------------------------------------
                   DELETE IMAGE IF DATABASE INSERT FAILED
                ----------------------------------------- */

                if ($image !== "") {


                    $uploadedFile =
                        "../uploads/categories/" .
                        $image;


                    if (
                        file_exists(
                            $uploadedFile
                        )
                    ) {

                        unlink(
                            $uploadedFile
                        );

                    }

                }


                mysqli_stmt_close($insert);

            }

        }

    }

}

?>


<?php include "includes/header.php"; ?>


<link
    rel="stylesheet"
    href="css/add_category.css"
>


<?php include "includes/sidebar.php"; ?>


<div class="main">


    <?php include "includes/topbar.php"; ?>


    <div class="content">


        <!-- =====================================
             PAGE HEADER
        ====================================== -->

        <div class="category-page-header">


            <div class="header-left">


                <div class="header-icon">

                    <i class="bi bi-grid"></i>

                </div>


                <div>

                    <h1>
                        Add Category
                    </h1>

                    <p>
                        Create a new category for your GlowCare store.
                    </p>

                </div>


            </div>


            <a
                href="Categories.php"
                class="back-link"
            >

                <i class="bi bi-arrow-left"></i>

                Back to Categories

            </a>


        </div>



        <!-- =====================================
             FORM CARD
        ====================================== -->

        <div class="category-form-card">


            <?php if ($error !== ""): ?>

                <div class="alert error">

                    <i class="bi bi-exclamation-circle"></i>

                    <span>
                        <?= htmlspecialchars($error) ?>
                    </span>

                </div>

            <?php endif; ?>



            <!-- =================================
                 FORM
            ================================== -->

            <form
                method="POST"
                enctype="multipart/form-data"
                class="category-form"
            >


                <!-- =================================
                     NAME + STATUS
                ================================== -->

                <div class="form-row">


                    <!-- Category Name -->

                    <div class="form-group">


                        <label for="name">

                            Category Name

                            <span>*</span>

                        </label>


                        <div class="input-wrapper">

                            <i class="bi bi-tag"></i>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Enter category name"
                                maxlength="100"
                                value="<?= htmlspecialchars($name) ?>"
                                required
                            >

                        </div>


                        <small>
                            Example: Skincare, Haircare, Makeup
                        </small>


                    </div>



                    <!-- Status -->

                    <div class="form-group">


                        <label for="status">

                            Status

                            <span>*</span>

                        </label>


                        <div class="input-wrapper select-wrapper">

                            <i class="bi bi-toggle-on"></i>


                            <select
                                id="status"
                                name="status"
                            >


                                <option
                                    value="Active"
                                    <?= $status === "Active"
                                        ? "selected"
                                        : "" ?>
                                >

                                    Active

                                </option>


                                <option
                                    value="Hidden"
                                    <?= $status === "Hidden"
                                        ? "selected"
                                        : "" ?>
                                >

                                    Hidden

                                </option>


                            </select>


                        </div>


                        <small>
                            Hidden categories will not normally be shown to customers.
                        </small>


                    </div>


                </div>



                <!-- =================================
                     DESCRIPTION
                ================================== -->

                <div class="form-group">


                    <label for="description">

                        Description

                    </label>


                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        maxlength="500"
                        placeholder="Enter a short description for this category..."
                    ><?= htmlspecialchars($description) ?></textarea>


                    <div class="textarea-footer">

                        <small>
                            Briefly describe this category.
                        </small>


                        <span id="charCount">
                            0 / 500
                        </span>

                    </div>


                </div>



                <!-- =================================
                     IMAGE SECTION
                ================================== -->

                <div class="form-group image-section">


                    <label>

                        Category Image

                        <span>*</span>

                    </label>


                    <div class="image-upload-area">


                        <!-- Preview -->

                        <div
                            class="image-preview"
                            id="imagePreview"
                        >

                            <div
                                class="preview-placeholder"
                                id="previewPlaceholder"
                            >

                                <i class="bi bi-image"></i>

                                <span>
                                    Image Preview
                                </span>

                            </div>


                            <img
                                id="previewImage"
                                src=""
                                alt="Category Preview"
                            >

                        </div>



                        <!-- Upload -->

                        <div class="upload-content">


                            <h3>
                                Upload Category Image
                            </h3>


                            <p>
                                Choose an image that represents this category.
                            </p>


                            <label
                                for="image"
                                class="choose-image-btn"
                            >

                                <i class="bi bi-cloud-arrow-up"></i>

                                Choose Image

                            </label>


                            <input
                                type="file"
                                id="image"
                                name="image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                hidden
                                required
                            >


                            <div class="file-info">

                                <i class="bi bi-info-circle"></i>

                                JPG, PNG or WEBP

                                <span>•</span>

                                Maximum 2 MB

                            </div>


                            <div
                                class="selected-file"
                                id="selectedFile"
                            ></div>


                        </div>


                    </div>


                </div>



                <!-- =================================
                     BUTTONS
                ================================== -->

                <div class="form-actions">


                    <a
                        href="Categories.php"
                        class="cancel-btn"
                    >

                        <i class="bi bi-x-lg"></i>

                        Cancel

                    </a>


                    <button
                        type="submit"
                        name="add_category"
                        class="save-btn"
                    >

                        <i class="bi bi-plus-circle"></i>

                        Add Category

                    </button>


                </div>


            </form>


        </div>


    </div>


</div>



<script>

/* =========================================
   IMAGE PREVIEW
========================================= */

const imageInput =
    document.getElementById("image");

const previewImage =
    document.getElementById("previewImage");

const previewPlaceholder =
    document.getElementById("previewPlaceholder");

const selectedFile =
    document.getElementById("selectedFile");


imageInput.addEventListener(
    "change",
    function () {


        const file =
            this.files[0];


        if (!file) {

            previewImage.style.display =
                "none";

            previewPlaceholder.style.display =
                "flex";

            selectedFile.textContent =
                "";

            return;

        }


        /* -------------------------------------
           File Size Check
        ------------------------------------- */

        if (
            file.size >
            2 * 1024 * 1024
        ) {

            alert(
                "The image must be less than 2 MB."
            );

            this.value = "";

            previewImage.style.display =
                "none";

            previewPlaceholder.style.display =
                "flex";

            selectedFile.textContent =
                "";

            return;

        }


        /* -------------------------------------
           Preview
        ------------------------------------- */

        const reader =
            new FileReader();


        reader.onload =
            function (event) {

                previewImage.src =
                    event.target.result;

                previewImage.style.display =
                    "block";

                previewPlaceholder.style.display =
                    "none";

            };


        reader.readAsDataURL(file);


        /* -------------------------------------
           File Name
        ------------------------------------- */

        selectedFile.textContent =
            file.name;

    }
);


/* =========================================
   DESCRIPTION CHARACTER COUNT
========================================= */

const description =
    document.getElementById("description");

const charCount =
    document.getElementById("charCount");


function updateCharacterCount() {

    const length =
        description.value.length;


    charCount.textContent =
        length + " / 500";

}


description.addEventListener(
    "input",
    updateCharacterCount
);


updateCharacterCount();

</script>



<?php include "includes/footer.php"; ?>