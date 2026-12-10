<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page      = "categories";
$pageTitle = "Categories";

require_once "../php/db.php";


/* =========================================================
   SEARCH
========================================================= */

$search = trim($_GET['search'] ?? '');


/* =========================================================
   MAIN QUERY
   Uses explicit columns (safer with ONLY_FULL_GROUP_BY mode)
========================================================= */

$sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.image,
        c.status,
        c.created_at,
        COUNT(p.id) AS total_products

    FROM categories c

    LEFT JOIN products p
        ON p.category_id = c.id
        AND p.status = 'Active'
";

$params = [];
$types  = '';

if ($search !== '') {
    $sql .= "
        WHERE c.name LIKE ?
           OR c.description LIKE ?
    ";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types   = 'ss';
}

$sql .= "
    GROUP BY
        c.id,
        c.name,
        c.description,
        c.image,
        c.status,
        c.created_at
    ORDER BY c.id DESC
";


/* =========================================================
   RUN QUERY
========================================================= */

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Category query failed: " . mysqli_error($conn));
}

if ($search !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   STATISTICS
========================================================= */

$total  = 0;
$active = 0;
$hidden = 0;

$stats_res = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = 'Hidden' THEN 1 ELSE 0 END) AS hidden_count
     FROM categories"
);

if ($stats_res) {
    $row = mysqli_fetch_assoc($stats_res);
    $total  = (int) ($row['total'] ?? 0);
    $active = (int) ($row['active_count'] ?? 0);
    $hidden = (int) ($row['hidden_count'] ?? 0);
}


/* =========================================================
   HEADER
========================================================= */

include "includes/header.php";
?>

<!-- Categories CSS -->
<link rel="stylesheet" href="css/categories.css">

<?php include "includes/sidebar.php"; ?>


<!-- =========================================================
     MAIN CONTENT
========================================================== -->

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">


        <!-- =============================================
             PAGE HEADER
        ============================================== -->

        <div class="page-header">

            <div>
                <h1>Categories</h1>
                <p>Manage your product categories</p>
            </div>

            <a href="add_category.php" class="add-btn">
                <i class="bi bi-plus-circle"></i>
                Add Category
            </a>

        </div>


        <!-- =============================================
             STATISTICS
        ============================================== -->

        <div class="stats-grid">

            <div class="stat-card">
                <i class="bi bi-grid"></i>
                <div>
                    <h2><?= $total; ?></h2>
                    <p>Total Categories</p>
                </div>
            </div>

            <div class="stat-card green">
                <i class="bi bi-check-circle"></i>
                <div>
                    <h2><?= $active; ?></h2>
                    <p>Active Categories</p>
                </div>
            </div>

            <div class="stat-card red">
                <i class="bi bi-eye-slash"></i>
                <div>
                    <h2><?= $hidden; ?></h2>
                    <p>Hidden Categories</p>
                </div>
            </div>

        </div>


        <!-- =============================================
             SEARCH
        ============================================== -->

        <form class="search-box" method="GET" action="categories.php">

            <input
                type="text"
                name="search"
                placeholder="Search category..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
            >

            <button type="submit">
                <i class="bi bi-search"></i>
            </button>

            <?php if ($search !== ''): ?>
                <a href="categories.php" class="clear-search" title="Clear">
                    <i class="bi bi-x-circle"></i>
                </a>
            <?php endif; ?>

        </form>


        <!-- =============================================
             CATEGORY TABLE
        ============================================== -->

        <div class="table-card">

            <table>

                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>


                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <?php

                        /* -----------------------------------------
                           CATEGORY IMAGE
                           Try multiple locations:
                           1. uploads/categories/<file>
                           2. images/<file>
                           3. images/categories/<file>
                           Fall back to no-image.png
                        ----------------------------------------- */

                        $cat_image_file = !empty($row['image'])
                            ? trim((string) $row['image'])
                            : '';

                        $category_image = '../images/no-image.png';  /* default */

                        if ($cat_image_file !== '') {

                            $candidates = [
                                '../uploads/categories/' . $cat_image_file,
                                '../images/' . $cat_image_file,
                                '../images/categories/' . $cat_image_file,
                            ];

                            foreach ($candidates as $candidate) {

                                $filesystem_path = __DIR__ . '/' . $candidate;

                                if (file_exists($filesystem_path)) {
                                    $category_image = $candidate;
                                    break;
                                }
                            }
                        }


                        /* -----------------------------------------
                           DESCRIPTION PREVIEW
                        ----------------------------------------- */

                        $description = trim((string) ($row['description'] ?? ''));

                        $short_description = mb_substr($description, 0, 60);

                        $has_more = mb_strlen($description) > 60;

                        ?>

                        <tr>

                            <!-- Image -->
                            <td>
                                <img
                                    src="<?= htmlspecialchars($category_image, ENT_QUOTES, 'UTF-8'); ?>"
                                    class="cat-img"
                                    alt="<?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    onerror="this.onerror=null;this.src='../images/no-image.png';"
                                >
                            </td>


                            <!-- Category -->
                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </strong>
                            </td>


                            <!-- Description -->
                            <td>
                                <?php if ($description !== ''): ?>
                                    <?= htmlspecialchars($short_description, ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($has_more): ?>...<?php endif; ?>
                                <?php else: ?>
                                    <span style="color:#aaa;">—</span>
                                <?php endif; ?>
                            </td>


                            <!-- Products -->
                            <td>
                                <span class="count">
                                    <?= (int) ($row['total_products'] ?? 0); ?>
                                </span>
                            </td>


                            <!-- Status -->
                            <td>
                                <?php if (($row['status'] ?? '') === 'Active'): ?>
                                    <span class="badge active">Active</span>
                                <?php else: ?>
                                    <span class="badge hidden">Hidden</span>
                                <?php endif; ?>
                            </td>


                            <!-- Actions -->
                            <td>
                                <a
                                    href="edit_category.php?id=<?= (int) $row['id']; ?>"
                                    class="edit"
                                    title="Edit"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <a
                                    href="delete_category.php?id=<?= (int) $row['id']; ?>"
                                    class="delete"
                                    title="Delete"
                                    onclick="return confirm('Delete this category?');"
                                >
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" style="text-align:center;padding:40px;color:#888;">

                            <?php if ($search !== ''): ?>

                                <i class="bi bi-search" style="font-size:32px;display:block;margin-bottom:10px;color:#ccc;"></i>

                                No categories found for
                                "<strong><?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?></strong>".

                                <div style="margin-top:10px;">
                                    <a href="categories.php" style="color:#2e7d32;">
                                        ← Show all categories
                                    </a>
                                </div>

                            <?php else: ?>

                                <i class="bi bi-grid" style="font-size:32px;display:block;margin-bottom:10px;color:#ccc;"></i>

                                No categories found.

                                <div style="margin-top:10px;">
                                    <a href="add_category.php" style="color:#2e7d32;">
                                        + Add your first category
                                    </a>
                                </div>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>