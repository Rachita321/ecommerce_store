<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "inventory";
$pageTitle = "Low Stock Products";

include "../php/db.php";


/* ===========================
   LOW STOCK PRODUCTS
=========================== */

$result = mysqli_query(
    $conn,
    "SELECT products.*, categories.name AS category_name
     FROM products
     LEFT JOIN categories ON products.category_id = categories.id
     WHERE products.stock > 0
     AND products.stock <= 5
     ORDER BY products.stock ASC"
);


include "includes/header.php";
?>

<!-- Import GlowCare Brand Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/admin.css">
<link rel="stylesheet" href="css/products.css">

<style>
    /* --- GlowCare Brand Variables --- */
    :root {
        --gc-green: #1a6a3b;
        --gc-green-light: #e8f3ec;
        --gc-text-main: #1a1a1a;
        --gc-text-muted: #6b7280;
        --gc-bg: #fcfcfc;
        --gc-border: #eaecf0;
    }

    /* Apply fonts to the main content area */
    .content {
        font-family: 'Poppins', sans-serif;
        color: var(--gc-text-main);
    }

    /* --- Brand Header --- */
    .page-header h1 {
        font-family: 'Cormorant Garamond', serif;
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--gc-text-main);
        margin-bottom: 0.5rem;
        letter-spacing: -0.02em;
    }
    
    .page-header p {
        color: var(--gc-text-muted);
        font-size: 0.95rem;
        font-weight: 300;
    }

    /* --- Table Card Styling --- */
    .table-card {
        background: #ffffff;
        border-radius: 8px;
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05), 0 0 0 1px var(--gc-border);
        overflow: hidden;
        margin-top: 30px;
    }

    .table-card table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }

    .table-card thead {
        background-color: #f9fafb;
        border-bottom: 1px solid var(--gc-border);
    }

    .table-card th {
        padding: 18px 24px;
        text-align: left;
        font-weight: 500;
        color: var(--gc-text-muted);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .table-card td {
        padding: 20px 24px;
        vertical-align: middle;
        border-bottom: 1px solid #f3f4f6;
        color: var(--gc-text-main);
        font-size: 0.95rem;
    }

    .table-card tbody tr:hover {
        background-color: #fcfcfc;
        transition: background-color 0.2s ease;
    }

    /* --- Product Image --- */
    .table-card img.product-img {
        width: 64px !important;
        height: 64px !important;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid var(--gc-border);
        display: block;
    }

    /* --- Status Badge --- */
    .badge {
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-block;
    }

    .badge.orange {
        background-color: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    /* --- Action Button --- */
    .edit-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        background-color: var(--gc-green);
        color: #ffffff;
        border-radius: 4px;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        transition: all 0.3s ease;
        border: 1px solid var(--gc-green);
    }

    .edit-btn:hover {
        background-color: #14532d;
        border-color: #14532d;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(26, 106, 59, 0.2);
    }

    /* --- Empty State --- */
    .empty-state {
        padding: 60px 20px;
        text-align: center;
        color: var(--gc-green);
        font-weight: 500;
        font-size: 1.1rem;
    }
</style>


<?php include "includes/sidebar.php"; ?>


<div class="main">

<?php include "includes/topbar.php"; ?>

<div class="content">

    <div class="page-header" style="margin-bottom: 30px;">
        <div>
            <h1>Low Stock Products</h1>
            <p>Products that need restocking soon.</p>
        </div>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock Left</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php
                if(mysqli_num_rows($result) > 0){
                    while($row = mysqli_fetch_assoc($result)){
                ?>
                <tr>
                    <td>#<?= $row['id']; ?></td>
                    <td>
                        <img
                            src="../images/<?= htmlspecialchars($row['image']); ?>"
                            class="product-img"
                            onerror="this.src='../images/no-image.png';"
                        >
                    </td>
                    <td><strong><?= htmlspecialchars($row['name']); ?></strong></td>
                    <td><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
                    <td>NPR <?= number_format($row['price'],2); ?></td>
                    <td><span class="badge orange"><?= $row['stock']; ?> Left</span></td>
                    <td style="text-align: right;">
                        <a href="edit_product.php?id=<?= $row['id']; ?>" class="edit-btn">
                            <i class="bi bi-arrow-up-circle"></i> Restock
                        </a>
                    </td>
                </tr>
                <?php
                    }
                } else {
                ?>
                <tr>
                    <td colspan="7" class="empty-state">
                        <i class="bi bi-check-circle-fill"></i> No low stock products. Everything is well-stocked!
                    </td>
                </tr>
                <?php
                }
                ?>
            </tbody>
        </table>
    </div>

</div>
</div>

<?php include "includes/footer.php"; ?>