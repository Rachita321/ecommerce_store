<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "products";
$pageTitle = "Add Product";

include "../php/db.php";

$message = "";

/* =====================================
   GET ACTIVE CATEGORIES
===================================== */
$categories = mysqli_query(
    $conn,
    "SELECT id, name
     FROM categories
     WHERE status = 'Active'
     ORDER BY name ASC"
);

/* =====================================
   ADD PRODUCT
===================================== */
if (isset($_POST['add_product'])) {

    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $benefits = trim($_POST['benefits'] ?? '');
    $ingredients = trim($_POST['ingredients'] ?? '');
    $howToUse = trim($_POST['how_to_use'] ?? '');

    $productType = $_POST['product_type'] ?? 'simple';

    $price = (float)($_POST['price'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $lowStock = (int)($_POST['low_stock'] ?? 5);

    $status = $_POST['status'] ?? 'Active';
    $featured = $_POST['featured'] ?? 'No';

    /* VALIDATION */
    if ($name === '') {
        $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Product name is required.</div></div>";
    } elseif ($categoryId <= 0) {
        $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Please select a category.</div></div>";
    } elseif ($price < 0) {
        $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Price cannot be negative.</div></div>";
    } elseif ($discount < 0 || $discount > 100) {
        $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Discount must be between 0% and 100%.</div></div>";
    } elseif ($stock < 0) {
        $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Stock cannot be negative.</div></div>";
    } else {

        $variants = $_POST['variants'] ?? [];

        if ($productType === 'variant' && (!is_array($variants) || count($variants) === 0)) {
            $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>Please add at least one product variant.</div></div>";
        } else {
            $image = '';
            
            // Handle Main Image
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['image']['error'] === UPLOAD_ERR_OK && $_FILES['image']['size'] <= 2 * 1024 * 1024) {
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    $fileType = mime_content_type($_FILES['image']['tmp_name']);
                    
                    if (in_array($fileType, $allowedTypes, true)) {
                        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                        $newImage = "product_" . time() . "_" . bin2hex(random_bytes(5)) . "." . $extension;
                        $uploadPath = "../images/" . $newImage;
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                            $image = $newImage;
                        }
                    }
                }
            }

            if ($message === '') {
                mysqli_begin_transaction($conn);
                try {
                    if ($productType === 'variant') {
                        $productPrice = 0; $productStock = 0; $productLowStock = 5; $productDiscount = 0;
                    } else {
                        $productPrice = $price; $productStock = $stock; $productLowStock = $lowStock; $productDiscount = $discount;
                    }

                    $insertProduct = mysqli_prepare($conn,
                        "INSERT INTO products (sku, name, price, stock, low_stock, category_id, description, benefits, ingredients, how_to_use, image, status, featured)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param($insertProduct, "ssdiiisssssss",
                        $sku, $name, $productPrice, $productStock, $productLowStock, $categoryId, $description, $benefits, $ingredients, $howToUse, $image, $status, $featured
                    );

                    if (!mysqli_stmt_execute($insertProduct)) throw new Exception("Unable to save product.");
                    $productId = mysqli_insert_id($conn);

                    // Handle Multiple Gallery Images
                    if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {
                        $galleryFiles = $_FILES['gallery_images'];
                        $fileCount = count($galleryFiles['name']);

                        for ($i = 0; $i < $fileCount; $i++) {
                            if ($galleryFiles['error'][$i] !== UPLOAD_ERR_OK || $galleryFiles['size'][$i] > 2 * 1024 * 1024) continue;
                            
                            $tmpName = $galleryFiles['tmp_name'][$i];
                            if (!in_array(mime_content_type($tmpName), ['image/jpeg', 'image/png', 'image/webp'], true)) continue;

                            $ext = strtolower(pathinfo($galleryFiles['name'][$i], PATHINFO_EXTENSION));
                            $galleryImgName = "gallery_" . time() . "_" . bin2hex(random_bytes(5)) . "." . $ext;

                            if (move_uploaded_file($tmpName, "../images/" . $galleryImgName)) {
                                $insertGallery = mysqli_prepare($conn, "INSERT INTO product_images (product_id, image, sort_order, created_at) VALUES (?, ?, ?, NOW())");
                                mysqli_stmt_bind_param($insertGallery, "isi", $productId, $galleryImgName, $i);
                                mysqli_stmt_execute($insertGallery);
                            }
                        }
                    }

                    // Handle Variants
                    if ($productType === 'variant') {
                        foreach ($variants as $variantIndex => $variant) {
                            $vSku = trim($variant['sku'] ?? '');
                            $vSize = trim($variant['size'] ?? '');
                            $vColor = trim($variant['color'] ?? '');
                            $vPrice = (float)($variant['price'] ?? 0);
                            $vDiscount = (float)($variant['discount'] ?? 0);
                            $vStock = (int)($variant['stock'] ?? 0);
                            $vLowStock = (int)($variant['low_stock'] ?? 5);
                            $vStatus = $variant['status'] ?? 'Active';

                            $insertVariant = mysqli_prepare($conn,
                                "INSERT INTO product_variants (product_id, sku, size, color, price, discount, stock, low_stock, status)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                            );

                            mysqli_stmt_bind_param($insertVariant, "isssddiis",
                                $productId, $vSku, $vSize, $vColor, $vPrice, $vDiscount, $vStock, $vLowStock, $vStatus
                            );

                            if (!mysqli_stmt_execute($insertVariant)) throw new Exception("Unable to save product variant.");
                            $variantId = mysqli_insert_id($conn);

                            if (isset($_FILES['variant_images']['name'][$variantIndex])) {
                                $files = $_FILES['variant_images'];
                                $fileCount = count($files['name'][$variantIndex]);

                                for ($i = 0; $i < $fileCount; $i++) {
                                    if ($files['error'][$variantIndex][$i] !== UPLOAD_ERR_OK || $files['size'][$variantIndex][$i] > 2 * 1024 * 1024) continue;
                                    
                                    $tmpName = $files['tmp_name'][$variantIndex][$i];
                                    if (!in_array(mime_content_type($tmpName), ['image/jpeg', 'image/png', 'image/webp'], true)) continue;

                                    $ext = strtolower(pathinfo($files['name'][$variantIndex][$i], PATHINFO_EXTENSION));
                                    $vImage = "variant_" . time() . "_" . bin2hex(random_bytes(5)) . "." . $ext;

                                    if (move_uploaded_file($tmpName, "../images/" . $vImage)) {
                                        $insertImage = mysqli_prepare($conn, "INSERT INTO variant_images (variant_id, image, sort_order) VALUES (?, ?, ?)");
                                        mysqli_stmt_bind_param($insertImage, "isi", $variantId, $vImage, $i);
                                        mysqli_stmt_execute($insertImage);
                                    }
                                }
                            }
                        }
                    }

                    mysqli_commit($conn);
                    header("Location: products.php?success=added");
                    exit();

                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    if (!empty($image) && file_exists("../images/" . $image)) unlink("../images/" . $image);
                    $message = "<div class='ep-alert ep-alert-danger'><i class='bi bi-exclamation-circle-fill'></i><div>" . htmlspecialchars($e->getMessage()) . "</div></div>";
                }
            }
        }
    }
}

include "includes/header.php";
?>

<link rel="stylesheet" href="css/edit_product.css">
<link rel="stylesheet" href="css/add_product.css">

<div class="admin-layout">

    <?php include "includes/sidebar.php"; ?>

    <main class="admin-main">

        <?php include "includes/topbar.php"; ?>

        <div class="edit-product-page">

            <!-- PAGE HEADER -->
            <div class="ep-page-header">
                <div>
                    <div class="ep-breadcrumb">
                        <a href="products.php">Products</a>
                        <i class="bi bi-chevron-right"></i>
                        <span>Add Product</span>
                    </div>
                    <h1>Add New Product</h1>
                    <p class="ep-page-subtitle">Create a new product, set pricing, upload images, and add variants.</p>
                </div>

                <div class="ep-header-actions">
                    <a href="products.php" class="ep-btn ep-btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Products
                    </a>
                </div>
            </div>

            <!-- ALERTS -->
            <?= $message ?>

            <form method="POST" enctype="multipart/form-data" id="productForm" class="ep-form">

                <div class="ep-form-grid">

                    <!-- LEFT COLUMN -->
                    <div class="ep-form-col">

                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-box-seam"></i></div>
                                <div>
                                    <h2>Product Information</h2>
                                    <p>Basic information about your product.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-field">
                                    <label for="name">Product Name <span>*</span></label>
                                    <input type="text" id="name" name="name" placeholder="Enter product name" required>
                                </div>

                                <div class="ep-row">
                                    <div class="ep-field">
                                        <label for="sku">SKU</label>
                                        <input type="text" id="sku" name="sku" placeholder="Example: GC-FW-001">
                                    </div>
                                    <div class="ep-field">
                                        <label for="category_id">Category <span>*</span></label>
                                        <select id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php while ($category = mysqli_fetch_assoc($categories)) { ?>
                                                <option value="<?= (int)$category['id']; ?>"><?= htmlspecialchars($category['name']); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="ep-field">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" rows="5" placeholder="Enter product description"></textarea>
                                </div>

                            </div>
                        </section>

                        <!-- Product Type -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-ui-checks"></i></div>
                                <div>
                                    <h2>Product Type</h2>
                                    <p>Choose whether this product has variants.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-status-options">
                                    <label class="ep-status-option selected">
                                        <input type="radio" name="product_type" value="simple" checked>
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Simple Product</strong>
                                            <small>Single price and stock.</small>
                                        </div>
                                    </label>
                                    <label class="ep-status-option">
                                        <input type="radio" name="product_type" value="variant">
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Product with Variants</strong>
                                            <small>Different sizes or colors.</small>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </section>

                        <!-- Simple Pricing & Inventory (Only shown if simple product) -->
                        <div id="simpleProductSection">
                            <section class="ep-card">
                                <div class="ep-card-header">
                                    <div class="ep-card-icon"><i class="bi bi-tag"></i></div>
                                    <div>
                                        <h2>Pricing & Inventory</h2>
                                        <p>Set the product price and stock.</p>
                                    </div>
                                </div>
                                <div class="ep-card-body">
                                    <div class="ep-row">
                                        <div class="ep-field">
                                            <label for="price">Price <span>*</span></label>
                                            <div class="ep-input-prefix">
                                                <span>NPR</span>
                                                <input type="number" id="price" name="price" min="0" step="0.01" value="0">
                                            </div>
                                        </div>
                                        <div class="ep-field">
                                            <label for="discount">Discount (%)</label>
                                            <div class="ep-input-suffix">
                                                <input type="number" id="discount" name="discount" min="0" max="100" step="0.01" value="0">
                                                <span>%</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ep-row" style="margin-top: 15px;">
                                        <div class="ep-field">
                                            <label for="stock">Stock Quantity <span>*</span></label>
                                            <input type="number" id="stock" name="stock" min="0" value="0">
                                        </div>
                                        <div class="ep-field">
                                            <label for="low_stock">Low Stock Limit</label>
                                            <input type="number" id="low_stock" name="low_stock" min="1" value="5">
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <!-- Variants Section -->
                        <div id="variantProductSection" style="display:none;">
                            <section class="ep-card">
                                <div class="ep-card-header">
                                    <div class="ep-card-icon"><i class="bi bi-palette"></i></div>
                                    <div>
                                        <h2>Product Variants</h2>
                                        <p>Add colors, sizes, and prices.</p>
                                    </div>
                                </div>
                                <div class="ep-card-body">
                                    <div id="variantsContainer"></div>
                                    <button type="button" id="addVariantBtn" class="ep-btn ep-btn-add-variant" style="margin-top:20px;">
                                        <i class="bi bi-plus-circle"></i> Add Variant
                                    </button>
                                </div>
                            </section>
                        </div>

                        <!-- Product Details -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-stars"></i></div>
                                <div>
                                    <h2>Product Details</h2>
                                    <p>Info customers see on the product page.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-field">
                                    <label for="benefits">Benefits</label>
                                    <textarea id="benefits" name="benefits" rows="4" placeholder="Enter product benefits"></textarea>
                                </div>
                                <div class="ep-field">
                                    <label for="ingredients">Ingredients</label>
                                    <textarea id="ingredients" name="ingredients" rows="4" placeholder="Enter product ingredients"></textarea>
                                </div>
                                <div class="ep-field">
                                    <label for="how_to_use">How to Use</label>
                                    <textarea id="how_to_use" name="how_to_use" rows="4" placeholder="Explain how customers should use this product"></textarea>
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- RIGHT COLUMN -->
                    <div class="ep-form-col">

                        <!-- Main Image -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-image"></i></div>
                                <div>
                                    <h2>Main Image</h2>
                                    <p>Primary product image.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-image-area">
                                    <label for="image" class="ep-upload-btn" style="margin-top:0;">
                                        <i class="bi bi-cloud-arrow-up"></i> Choose Main Image
                                    </label>
                                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" hidden>
                                    <p class="ep-help">JPG, JPEG, PNG or WEBP. Max 2 MB.</p>
                                </div>
                            </div>
                        </section>

                        <!-- Multiple Gallery Images -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-images"></i></div>
                                <div>
                                    <h2>Gallery Images</h2>
                                    <p>Upload multiple images for the product gallery.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-image-area">
                                    <label for="gallery_images" class="ep-upload-btn" style="margin-top:0;">
                                        <i class="bi bi-images"></i> Choose Multiple Images
                                    </label>
                                    <input type="file" id="gallery_images" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple hidden>
                                    <p class="ep-help">You can select multiple images at once. Max 2 MB each.</p>
                                </div>
                            </div>
                        </section>

                        <!-- Status -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-toggle-on"></i></div>
                                <div>
                                    <h2>Product Status</h2>
                                    <p>Control product visibility.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-status-options">
                                    <label class="ep-status-option selected">
                                        <input type="radio" name="status" value="Active" checked>
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Active</strong>
                                            <small>Product is visible to customers.</small>
                                        </div>
                                    </label>
                                    <label class="ep-status-option">
                                        <input type="radio" name="status" value="Inactive">
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Inactive</strong>
                                            <small>Product is hidden from customers.</small>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </section>

                        <!-- Featured -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-star"></i></div>
                                <div>
                                    <h2>Featured Product</h2>
                                    <p>Highlight this product on the homepage.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <select name="featured" class="ep-select-full">
                                    <option value="No">No</option>
                                    <option value="Yes">Yes</option>
                                </select>
                            </div>
                        </section>

                    </div>

                </div>

                <div class="ep-form-actions">
                    <a href="products.php" class="ep-btn ep-btn-cancel">Cancel</a>
                    <button type="submit" name="add_product" class="ep-btn ep-btn-save">
                        <i class="bi bi-check2-circle"></i> Add Product
                    </button>
                </div>

            </form>

        </div>

    </main>

</div>

<script>
let variantIndex = 0;

const simpleSection = document.getElementById("simpleProductSection");
const variantSection = document.getElementById("variantProductSection");

document.querySelectorAll('input[name="product_type"]').forEach(function(radio) {
    radio.addEventListener("change", function() {
        document.querySelectorAll('.ep-status-option').forEach(item => {
            if(item.querySelector('input[name="product_type"]')) item.classList.remove("selected");
        });
        this.closest('.ep-status-option').classList.add("selected");

        if (this.value === "variant") {
            simpleSection.style.display = "none";
            variantSection.style.display = "block";
            if (document.querySelectorAll(".variant-card").length === 0) {
                addVariant();
            }
        } else {
            simpleSection.style.display = "block";
            variantSection.style.display = "none";
        }
    });
});

document.querySelectorAll('input[name="status"]').forEach(function(radio) {
    radio.addEventListener("change", function() {
        document.querySelectorAll('.ep-status-option').forEach(item => {
            if(item.querySelector('input[name="status"]')) item.classList.remove("selected");
        });
        this.closest('.ep-status-option').classList.add("selected");
    });
});

function addVariant() {
    const container = document.getElementById("variantsContainer");
    const card = document.createElement("div");
    card.className = "ep-variant-item"; // Matches the edit product styling

    card.innerHTML = `
        <div class="ep-variant-header" style="display:flex; justify-content:space-between; margin-bottom:10px;">
            <strong>New Variant</strong>
            <button type="button" class="ep-variant-delete" onclick="removeVariant(this)" style="border:none; background:none; color:#c62828;">
                <i class="bi bi-trash3"></i> Remove
            </button>
        </div>

        <div class="ep-variant-fields" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <input type="text" name="variants[${variantIndex}][sku]" placeholder="SKU" class="v-sku">
            <input type="text" name="variants[${variantIndex}][size]" placeholder="Size" class="v-size">
            <input type="text" name="variants[${variantIndex}][color]" placeholder="Color" class="v-color">
            <input type="number" name="variants[${variantIndex}][price]" placeholder="Price" min="0" step="0.01" value="0" required>
            <input type="number" name="variants[${variantIndex}][discount]" placeholder="Disc %" min="0" max="100" value="0">
            <input type="number" name="variants[${variantIndex}][stock]" placeholder="Stock" min="0" value="0" required>
            <input type="number" name="variants[${variantIndex}][low_stock]" placeholder="Low" min="0" value="5">
            <select name="variants[${variantIndex}][status]">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>

        <div style="margin-top:10px;">
            <label style="font-size:12px; color:#666;">Variant Images</label>
            <input type="file" name="variant_images[${variantIndex}][]" accept=".jpg,.jpeg,.png,.webp" multiple>
        </div>
    `;

    container.appendChild(card);
    variantIndex++;
}

function removeVariant(button) {
    button.closest(".ep-variant-item").remove();
}

document.getElementById("addVariantBtn").addEventListener("click", addVariant);
</script>

<?php include "includes/footer.php"; ?>