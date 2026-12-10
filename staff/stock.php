<?php

session_start();

if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}

/* Only normal staff */
if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'staff'
) {
    if (
        isset($_SESSION['staff_role']) &&
        $_SESSION['staff_role'] === 'delivery_partner'
    ) {
        header("Location: delivery/dashboard.php");
        exit();
    }
    header("Location: login.php");
    exit();
}

require "../php/db.php";


/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['staff_csrf'];


/* =========================================================
   STAFF INFORMATION
========================================================= */

$staffName = $_SESSION['staff_name'] ?? 'Staff';


/* =========================================================
   SEARCH / FILTER
========================================================= */

$search = trim($_GET['search'] ?? '');

$filter = $_GET['filter'] ?? '';

$allowedFilters = ['', 'in-stock', 'low-stock', 'out-of-stock'];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = '';
}


/* =========================================================
   BUILD WHERE (prepared statement)
========================================================= */

$params = [];
$types  = '';
$where  = [];

if ($search !== '') {
    $where[]  = "(products.name LIKE ? OR categories.name LIKE ?)";
    $like     = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

switch ($filter) {
    case 'in-stock':
        $where[] = "products.stock > COALESCE(products.low_stock, 5)";
        break;
    case 'low-stock':
        $where[] = "products.stock > 0 AND products.stock <= COALESCE(products.low_stock, 5)";
        break;
    case 'out-of-stock':
        $where[] = "products.stock <= 0";
        break;
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";


/* =========================================================
   PRODUCT QUERY
========================================================= */

$sql = "
    SELECT
        products.id,
        products.name,
        products.price,
        products.image,
        products.stock,
        products.low_stock,
        products.status,
        categories.name AS category_name
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    $whereSQL
    ORDER BY
        CASE
            WHEN products.stock <= 0 THEN 1
            WHEN products.stock <= COALESCE(products.low_stock, 5) THEN 2
            ELSE 3
        END,
        products.name ASC
";

$stmt = mysqli_prepare($conn, $sql);

$result = false;

if ($stmt) {

    if (!empty($params)) {
        $bind = [$types];
        foreach ($params as $k => &$v) {
            $bind[] = &$v;
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
        unset($v);
    }

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
    }
}


/* =========================================================
   STOCK COUNTS
========================================================= */

$totalProducts = 0;
$inStock       = 0;
$lowStock      = 0;
$outOfStock    = 0;

$countQuery = mysqli_query(
    $conn,
    "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN stock > COALESCE(low_stock, 5) THEN 1 ELSE 0 END) AS in_stock,
        SUM(CASE WHEN stock > 0 AND stock <= COALESCE(low_stock, 5) THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock
    FROM products
    WHERE status = 'Active'
    "
);

if ($countQuery) {
    $countRow      = mysqli_fetch_assoc($countQuery);
    $totalProducts = (int) ($countRow['total']        ?? 0);
    $inStock       = (int) ($countRow['in_stock']     ?? 0);
    $lowStock      = (int) ($countRow['low_stock']    ?? 0);
    $outOfStock    = (int) ($countRow['out_of_stock'] ?? 0);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management | GlowCare Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/staff.css">
</head>

<body>

<header class="staff-header">
    <div class="staff-header-inner">
        <a href="dashboard.php" class="staff-logo">
            🌿 GlowCare
            <span>Staff Portal</span>
        </a>
        <div class="staff-header-right">
            <span class="staff-welcome">
                <i class="bi bi-person-circle"></i>
                <?= htmlspecialchars($staffName); ?>
            </span>
            <a href="logout.php" class="staff-logout"
               onclick="return confirm('Are you sure you want to logout?');">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>
    </div>
</header>

<nav class="staff-nav">
    <div class="staff-nav-inner">
        <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="orders.php"><i class="bi bi-box-seam"></i> Orders</a>
        <a href="stock.php" class="active"><i class="bi bi-boxes"></i> Stock</a>
        <a href="cancellations.php"><i class="bi bi-x-circle"></i> Cancellations</a>
        <a href="messages.php"><i class="bi bi-chat-dots"></i> Messages</a>
    </div>
</nav>

<main class="staff-main">

<?php if (isset($_GET['success']) && $_GET['success'] === 'updated'): ?>
    <div class="stock-alert success">
        <i class="bi bi-check-circle-fill"></i>
        <span>Stock quantity updated successfully.</span>
    </div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="stock-alert error">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span>
            <?php
            switch ($_GET['error']) {
                case 'invalid':  echo "Invalid stock information."; break;
                case 'notfound': echo "Product not found."; break;
                case 'database': echo "Database error. Please try again."; break;
                case 'update':   echo "Unable to update stock."; break;
                case 'csrf':     echo "Invalid request. Please try again."; break;
                default:         echo "Something went wrong."; break;
            }
            ?>
        </span>
    </div>
<?php endif; ?>

    <div class="staff-page-title">
        <div>
            <span class="staff-kicker">INVENTORY MANAGEMENT</span>
            <h1>Stock Management</h1>
            <p>Monitor product availability and update stock quantities.</p>
        </div>
    </div>

    <div class="stock-summary">
        <div class="stock-summary-card">
            <div class="stock-summary-icon"><i class="bi bi-boxes"></i></div>
            <div><span>Total Products</span><strong><?= $totalProducts; ?></strong></div>
        </div>
        <div class="stock-summary-card success">
            <div class="stock-summary-icon"><i class="bi bi-check-circle"></i></div>
            <div><span>In Stock</span><strong><?= $inStock; ?></strong></div>
        </div>
        <div class="stock-summary-card warning">
            <div class="stock-summary-icon"><i class="bi bi-exclamation-triangle"></i></div>
            <div><span>Low Stock</span><strong><?= $lowStock; ?></strong></div>
        </div>
        <div class="stock-summary-card danger">
            <div class="stock-summary-icon"><i class="bi bi-x-circle"></i></div>
            <div><span>Out of Stock</span><strong><?= $outOfStock; ?></strong></div>
        </div>
    </div>

    <div class="stock-toolbar">
        <form method="GET" action="stock.php" class="stock-filter-form">
            <div class="stock-search">
                <i class="bi bi-search"></i>
                <input type="text" name="search"
                       value="<?= htmlspecialchars($search); ?>"
                       placeholder="Search product...">
            </div>
            <select name="filter" class="stock-select">
                <option value="">All Products</option>
                <option value="in-stock"     <?= $filter === 'in-stock'     ? 'selected' : ''; ?>>In Stock</option>
                <option value="low-stock"    <?= $filter === 'low-stock'    ? 'selected' : ''; ?>>Low Stock</option>
                <option value="out-of-stock" <?= $filter === 'out-of-stock' ? 'selected' : ''; ?>>Out of Stock</option>
            </select>
            <button type="submit" class="stock-filter-btn">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <?php if ($search !== '' || $filter !== ''): ?>
                <a href="stock.php" class="stock-clear-btn">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="stock-table-card">
        <div class="stock-table-header">
            <div>
                <h2>Product Inventory</h2>
                <p>Update available quantities below.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="stock-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Current Stock</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php while ($product = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $stock     = (int) ($product['stock'] ?? 0);
                        $lowLimit  = (int) ($product['low_stock'] ?? 5);
                        $image     = basename((string)($product['image'] ?? ''));
                        if ($image === '') {
                            $image = 'default-product.jpg';
                        }

                        if ($stock <= 0) {
                            $statusClass = 'out';
                            $statusText  = 'Out of Stock';
                        } elseif ($stock <= $lowLimit) {
                            $statusClass = 'low';
                            $statusText  = 'Low Stock';
                        } else {
                            $statusClass = 'available';
                            $statusText  = 'In Stock';
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="stock-product">
                                    <img src="../images/<?= htmlspecialchars($image); ?>"
                                         alt="<?= htmlspecialchars($product['name']); ?>">
                                    <div>
                                        <strong><?= htmlspecialchars($product['name']); ?></strong>
                                        <small>Product ID: #<?= (int) $product['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                            <td>Rs <?= number_format((float) $product['price'], 2); ?></td>
                            <td>
                                <strong class="stock-number"><?= $stock; ?></strong>
                                <small class="stock-limit">Low limit: <?= $lowLimit; ?></small>
                            </td>
                            <td>
                                <span class="stock-status <?= $statusClass; ?>">
                                    <?php if ($statusClass === 'available'): ?>
                                        <i class="bi bi-check-circle-fill"></i>
                                    <?php elseif ($statusClass === 'low'): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i>
                                    <?php else: ?>
                                        <i class="bi bi-x-circle-fill"></i>
                                    <?php endif; ?>
                                    <?= $statusText; ?>
                                </span>
                            </td>
                            <td>
                                <form action="update_stock.php" method="POST" class="stock-update-form">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="product_id"
                                           value="<?= (int) $product['id']; ?>">
                                    <input type="number" name="stock" min="0"
                                           value="<?= $stock; ?>" required>
                                    <button type="submit" title="Update Stock">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="stock-empty">
                            <i class="bi bi-box-seam"></i>
                            <h3>No Products Found</h3>
                            <p>No products match your current filter.</p>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>