<?php

session_start();

/* =========================================================
   ADMIN AUTHENTICATION
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "products";
$pageTitle = "Manage Products";

include "../php/db.php";


/* =========================================================
   SEARCH
========================================================= */

$search = trim($_GET['search'] ?? '');


/* =========================================================
   PRODUCT QUERY
========================================================= */

if ($search !== '') {

    $sql = "
        SELECT
            products.*,
            categories.name AS category_name

        FROM products

        LEFT JOIN categories
            ON products.category_id = categories.id

        WHERE
            products.name LIKE ?
            OR categories.name LIKE ?
            OR CAST(products.id AS CHAR) LIKE ?

        ORDER BY products.id DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Database query preparation failed: " . mysqli_error($conn));
    }

    $searchPattern = "%" . $search . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $searchPattern,
        $searchPattern,
        $searchPattern
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {

    $sql = "
        SELECT
            products.*,
            categories.name AS category_name

        FROM products

        LEFT JOIN categories
            ON products.category_id = categories.id

        ORDER BY products.id DESC
    ";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        die("Database query failed: " . mysqli_error($conn));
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

    <title>Manage Products | GlowCare</title>


    <!-- Admin CSS -->
    <link
        rel="stylesheet"
        href="css/admin.css"
    >

    <!-- Products CSS -->
    <link
        rel="stylesheet"
        href="css/products.css"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

</head>


<body>


<div class="admin-container">


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <?php include "includes/sidebar.php"; ?>


    <!-- =====================================================
         MAIN CONTENT
    ====================================================== -->

    <div class="main">


        <!-- =================================================
             ADMIN HEADER
        ================================================== -->

        <?php include "includes/header.php"; ?>


        <!-- =================================================
             CONTENT
        ================================================== -->

        <div class="content">

            <div class="container">


                <!-- =================================================
                     PAGE HEADER
                ================================================== -->

                <div class="page-header">

                    <div>

                        <h1>
                            <i class="bi bi-bag"></i>
                            Manage Products
                        </h1>

                        <p class="page-description">
                            Manage all products available in your GlowCare store.
                        </p>

                    </div>


                    <a
                        href="add_product.php"
                        class="add-btn"
                    >
                        <i class="bi bi-plus-circle"></i>
                        Add Product
                    </a>

                </div>


                <!-- =================================================
                     SEARCH BAR
                ================================================== -->

                <div class="product-search-box">

                    <form
                        method="GET"
                        action="products.php"
                        class="product-search-form"
                    >

                        <div class="search-input-wrapper">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                name="search"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Search product name, category or ID..."
                                autocomplete="off"
                            >

                        </div>


                        <button
                            type="submit"
                            class="search-btn"
                        >
                            <i class="bi bi-search"></i>
                            Search
                        </button>


                        <?php if ($search !== ''): ?>

                            <a
                                href="products.php"
                                class="clear-search-btn"
                            >
                                <i class="bi bi-x-circle"></i>
                                Clear
                            </a>

                        <?php endif; ?>

                    </form>


                    <?php if ($search !== ''): ?>

                        <div class="search-result-text">

                            <i class="bi bi-info-circle"></i>

                            Search results for:

                            <strong>
                                "<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                     PRODUCTS TABLE
                ================================================== -->

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    ID
                                </th>

                                <th>
                                    Image
                                </th>

                                <th>
                                    Product
                                </th>

                                <th>
                                    Category
                                </th>

                                <th>
                                    Price
                                </th>

                                <th>
                                    Stock
                                </th>

                                <th>
                                    Action
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (mysqli_num_rows($result) > 0): ?>


                            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                <?php

                                /* =================================================
                                   PRODUCT VALUES
                                ================================================== */

                                $productId = (int)($row['id'] ?? 0);

                                $productName =
                                    $row['name'] ?? 'Unnamed Product';

                                $categoryName =
                                    $row['category_name'] ?? 'No Category';

                                $image =
                                    trim($row['image'] ?? '');

                                $price =
                                    (float)($row['price'] ?? 0);

                                $discount =
                                    (float)($row['discount'] ?? 0);

                                $stock =
                                    (int)($row['stock'] ?? 0);

                                $lowStock =
                                    (int)($row['low_stock'] ?? 5);


                                /* =================================================
                                   DISCOUNT CALCULATION
                                ================================================== */

                                if ($discount > 0 && $discount <= 100) {

                                    $discountedPrice =
                                        $price - ($price * $discount / 100);

                                } else {

                                    $discountedPrice =
                                        $price;

                                    $discount = 0;
                                }


                                /* =================================================
                                   STOCK STATUS
                                ================================================== */

                                if ($stock <= 0) {

                                    $stockClass = "out-stock";
                                    $stockText = "Out of Stock";

                                } elseif ($stock <= $lowStock) {

                                    $stockClass = "low-stock";
                                    $stockText = $stock . " Left";

                                } else {

                                    $stockClass = "in-stock";
                                    $stockText = $stock;
                                }

                                ?>


                                <tr>


                                    <!-- =================================================
                                         ID
                                    ================================================== -->

                                    <td>

                                        <?= $productId; ?>

                                    </td>


                                    <!-- =================================================
                                         IMAGE
                                    ================================================== -->

                                    <td>

                                        <?php if ($image !== ''): ?>

                                            <img
                                                src="../images/<?= htmlspecialchars(
                                                    $image,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>"
                                                class="product-img"
                                                alt="<?= htmlspecialchars(
                                                    $productName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>"
                                                onerror="this.onerror=null; this.src='../images/no-image.png';"
                                            >

                                        <?php else: ?>

                                            <img
                                                src="../images/no-image.png"
                                                class="product-img"
                                                alt="No image"
                                            >

                                        <?php endif; ?>

                                    </td>


                                    <!-- =================================================
                                         PRODUCT
                                    ================================================== -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $productName,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </strong>

                                    </td>


                                    <!-- =================================================
                                         CATEGORY
                                    ================================================== -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $categoryName,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </td>


                                    <!-- =================================================
                                         PRICE
                                    ================================================== -->

                                    <td>

                                        <?php if ($discount > 0): ?>

                                            <div class="price-box">

                                                <span
                                                    class="old-price"
                                                    style="
                                                        text-decoration: line-through;
                                                        color: #888;
                                                        font-size: 13px;
                                                        display: block;
                                                    "
                                                >
                                                    Rs <?= number_format(
                                                        $price,
                                                        2
                                                    ); ?>
                                                </span>


                                                <strong
                                                    class="discounted-price"
                                                    style="
                                                        color: #1B5E20;
                                                        display: block;
                                                    "
                                                >
                                                    Rs <?= number_format(
                                                        $discountedPrice,
                                                        2
                                                    ); ?>
                                                </strong>


                                                <span
                                                    class="discount-badge"
                                                    style="
                                                        color: #c62828;
                                                        font-size: 12px;
                                                        font-weight: 600;
                                                    "
                                                >
                                                    <?= number_format(
                                                        $discount,
                                                        0
                                                    ); ?>% OFF
                                                </span>

                                            </div>

                                        <?php else: ?>

                                            <strong>
                                                Rs <?= number_format(
                                                    $price,
                                                    2
                                                ); ?>
                                            </strong>

                                        <?php endif; ?>

                                    </td>


                                    <!-- =================================================
                                         STOCK
                                    ================================================== -->

                                    <td>

                                        <span class="<?= $stockClass; ?>">

                                            <?= htmlspecialchars(
                                                $stockText,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </span>

                                    </td>


                                    <!-- =================================================
                                         ACTION
                                    ================================================== -->

                                    <td>

                                        <div class="action-buttons">


                                            <!-- EDIT -->

                                            <a
                                                class="edit-btn"
                                                href="edit_product.php?id=<?= $productId; ?>"
                                            >

                                                <i class="bi bi-pencil-square"></i>

                                                Edit

                                            </a>


                                            <!-- DELETE -->

                                            <a
                                                class="delete-btn"
                                                href="delete_product.php?id=<?= $productId; ?>"
                                                onclick="return confirm('Are you sure you want to delete this product?');"
                                            >

                                                <i class="bi bi-trash"></i>

                                                Delete

                                            </a>


                                        </div>

                                    </td>


                                </tr>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <!-- =================================================
                                 NO PRODUCTS
                            ================================================== -->

                            <tr>

                                <td
                                    colspan="7"
                                    class="no-products"
                                >

                                    <div class="no-products-content">

                                        <?php if ($search !== ''): ?>

                                            <i class="bi bi-search"></i>

                                            <h3>
                                                No Products Found
                                            </h3>

                                            <p>

                                                No products matched

                                                <strong>
                                                    "<?= htmlspecialchars(
                                                        $search,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>"
                                                </strong>.

                                            </p>


                                            <a href="products.php">

                                                View All Products

                                            </a>

                                        <?php else: ?>

                                            <i class="bi bi-box-seam"></i>

                                            <h3>
                                                No Products Found
                                            </h3>

                                            <p>
                                                No products have been added yet.
                                            </p>


                                            <a href="add_product.php">

                                                Add Your First Product

                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>


                        <?php endif; ?>


                        </tbody>

                    </table>

                </div>


            </div>

        </div>


    </div>


</div>


<!-- =========================================================
     FOOTER
========================================================= -->

<?php include "includes/footer.php"; ?>


</body>

</html>