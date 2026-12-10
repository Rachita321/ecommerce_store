<?php

/* =========================================================
   GLOWCARE ADMIN — STAFF & DELIVERY
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page      = "staff";
$pageTitle = "Staff & Delivery";

require_once "../php/db.php";


/* =========================================================
   HELPERS
========================================================= */

function staffEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function staffInitials(string $name): string
{
    $name = trim($name);

    if ($name === '') {
        return '?';
    }

    $parts = preg_split('/\s+/', $name);

    if (count($parts) >= 2) {
        return strtoupper(
            mb_substr($parts[0], 0, 1) .
            mb_substr($parts[1], 0, 1)
        );
    }

    return strtoupper(mb_substr($name, 0, 2));
}

function staffImagePath(string $filename): ?string
{
    $filename = trim(str_replace('\\', '/', $filename));

    if ($filename === '') {
        return null;
    }

    /* Already a full URL */
    if (preg_match('/^(https?:\/\/|data:image\/)/i', $filename)) {
        return $filename;
    }

    /* Filename only */
    $filename = basename($filename);

    $candidates = [
        '../uploads/staff/' . $filename,
        '../admin/uploads/staff/' . $filename,
        '../images/staff/' . $filename,
        '../images/' . $filename,
    ];

    foreach ($candidates as $path) {
        if (file_exists(__DIR__ . '/' . $path)) {
            return $path;
        }
    }

    return null;
}


/* =========================================================
   SEARCH
========================================================= */

$search = trim($_GET['search'] ?? '');


/* =========================================================
   MAIN QUERY
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        role,
        status,
        profile_image,
        created_at
    FROM staff
";

$params = [];
$types  = '';

if ($search !== '') {
    $sql .= "
        WHERE
            name  LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
    ";

    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

$sql .= " ORDER BY id DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Staff query failed: " . mysqli_error($conn));
}

if ($search !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   STATISTICS
========================================================= */

$stats = [
    'total'    => 0,
    'staff'    => 0,
    'delivery' => 0,
    'active'   => 0,
    'inactive' => 0,
];

$stats_result = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN role = 'staff'             THEN 1 ELSE 0 END) AS staff_count,
        SUM(CASE WHEN role = 'delivery_partner'  THEN 1 ELSE 0 END) AS delivery_count,
        SUM(CASE WHEN status = 'Active'          THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = 'Inactive'        THEN 1 ELSE 0 END) AS inactive_count
     FROM staff"
);

if ($stats_result) {
    $row = mysqli_fetch_assoc($stats_result);

    $stats['total']    = (int) ($row['total']           ?? 0);
    $stats['staff']    = (int) ($row['staff_count']     ?? 0);
    $stats['delivery'] = (int) ($row['delivery_count']  ?? 0);
    $stats['active']   = (int) ($row['active_count']    ?? 0);
    $stats['inactive'] = (int) ($row['inactive_count']  ?? 0);
}

?>
<?php include "includes/header.php"; ?>

<link rel="stylesheet" href="css/delivery_partners.css">

<?php include "includes/sidebar.php"; ?>

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="staff-page">


            <!-- =================================================
                 PAGE HEADER
            ================================================== -->

            <div class="staff-header">

                <div>
                    <h1>Staff &amp; Delivery</h1>
                    <p>Manage GlowCare staff and delivery partners</p>
                </div>

                <a href="add_staff.php" class="staff-add-btn">
                    <i class="bi bi-person-plus"></i>
                    Add Staff / Partner
                </a>

            </div>


            <!-- =================================================
                 STATS
            ================================================== -->

            <div class="staff-stats">

                <div class="staff-stat-card accent-green">
                    <div class="staff-stat-icon">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="staff-stat-body">
                        <span>Total Accounts</span>
                        <strong><?= $stats['total']; ?></strong>
                    </div>
                </div>

                <div class="staff-stat-card accent-blue">
                    <div class="staff-stat-icon">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <div class="staff-stat-body">
                        <span>Staff Members</span>
                        <strong><?= $stats['staff']; ?></strong>
                    </div>
                </div>

                <div class="staff-stat-card accent-purple">
                    <div class="staff-stat-icon">
                        <i class="bi bi-truck"></i>
                    </div>
                    <div class="staff-stat-body">
                        <span>Delivery Partners</span>
                        <strong><?= $stats['delivery']; ?></strong>
                    </div>
                </div>

                <div class="staff-stat-card accent-emerald">
                    <div class="staff-stat-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div class="staff-stat-body">
                        <span>Active</span>
                        <strong><?= $stats['active']; ?></strong>
                    </div>
                </div>

            </div>


            <!-- =================================================
                 SEARCH
            ================================================== -->

            <form class="staff-search" method="GET" action="staff.php">

                <div class="staff-search-input">
                    <i class="bi bi-search"></i>
                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name, email or phone..."
                        value="<?= staffEscape($search); ?>"
                    >
                </div>

                <button type="submit" class="staff-search-btn">
                    <i class="bi bi-search"></i>
                    Search
                </button>

                <?php if ($search !== ''): ?>
                    <a href="staff.php" class="staff-clear-btn" title="Clear search">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>

            </form>


            <!-- =================================================
                 STAFF TABLE
            ================================================== -->

            <div class="staff-table-card">

                <div class="staff-table-header">

                    <div>
                        <h2>
                            <?= $search !== ''
                                ? 'Search Results'
                                : 'All Accounts'; ?>
                        </h2>

                        <p>
                            <?php if ($search !== ''): ?>

                                Found
                                <?= $result ? mysqli_num_rows($result) : 0; ?>
                                match(es) for
                                "<strong><?= staffEscape($search); ?></strong>"

                            <?php else: ?>

                                <?= $stats['total']; ?>
                                account<?= $stats['total'] === 1 ? '' : 's'; ?>
                                total

                            <?php endif; ?>
                        </p>
                    </div>


                    <?php if ($stats['inactive'] > 0): ?>
                        <div class="staff-warn-pill">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <?= $stats['inactive']; ?> inactive
                        </div>
                    <?php endif; ?>

                </div>


                <div class="staff-table-wrapper">

                    <table class="staff-table">

                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>


                        <tbody>

                        <?php if ($result && mysqli_num_rows($result) > 0): ?>

                            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                <?php
                                $image_path = staffImagePath(
                                    (string) ($row['profile_image'] ?? '')
                                );

                                $initials = staffInitials(
                                    (string) ($row['name'] ?? '')
                                );

                                $joined = !empty($row['created_at'])
                                    ? date('d M Y', strtotime($row['created_at']))
                                    : '—';

                                $is_staff    = ($row['role'] === 'staff');
                                $is_active   = ($row['status'] === 'Active');
                                ?>

                                <tr>

                                    <!-- ACCOUNT (photo + name + id) -->
                                    <td>

                                        <div class="staff-account-cell">

                                            <?php if ($image_path !== null): ?>

                                                <img
                                                    src="<?= staffEscape($image_path); ?>"
                                                    alt="<?= staffEscape($row['name']); ?>"
                                                    class="staff-avatar-img"
                                                    onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';"
                                                >

                                                <div class="staff-avatar-initials" style="display:none;">
                                                    <?= staffEscape($initials); ?>
                                                </div>

                                            <?php else: ?>

                                                <div class="staff-avatar-initials">
                                                    <?= staffEscape($initials); ?>
                                                </div>

                                            <?php endif; ?>


                                            <div class="staff-account-info">

                                                <strong>
                                                    <?= staffEscape($row['name']); ?>
                                                </strong>

                                                <small>
                                                    ID #<?= (int) $row['id']; ?>
                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- CONTACT -->
                                    <td>

                                        <div class="staff-contact-cell">

                                            <span class="staff-contact-item">
                                                <i class="bi bi-envelope"></i>
                                                <?= staffEscape($row['email']); ?>
                                            </span>

                                            <?php if (!empty($row['phone'])): ?>

                                                <span class="staff-contact-item">
                                                    <i class="bi bi-telephone"></i>
                                                    <?= staffEscape($row['phone']); ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </td>


                                    <!-- ROLE -->
                                    <td>
                                        <?php if ($is_staff): ?>

                                            <span class="staff-role-chip staff">
                                                <i class="bi bi-person-badge"></i>
                                                Staff
                                            </span>

                                        <?php else: ?>

                                            <span class="staff-role-chip delivery">
                                                <i class="bi bi-truck"></i>
                                                Delivery Partner
                                            </span>

                                        <?php endif; ?>
                                    </td>


                                    <!-- STATUS -->
                                    <td>
                                        <?php if ($is_active): ?>

                                            <span class="staff-status-chip active">
                                                <span class="status-dot"></span>
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="staff-status-chip inactive">
                                                <span class="status-dot"></span>
                                                Inactive
                                            </span>

                                        <?php endif; ?>
                                    </td>


                                    <!-- JOINED -->
                                    <td>
                                        <span class="staff-joined">
                                            <?= staffEscape($joined); ?>
                                        </span>
                                    </td>


                                    <!-- ACTIONS -->
                                    <td class="text-end">

                                        <div class="staff-action-group">

                                            <a
                                                href="edit_staff.php?id=<?= (int) $row['id']; ?>"
                                                class="staff-action-btn staff-action-edit"
                                                title="Edit"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <a
                                                href="toggle_staff.php?id=<?= (int) $row['id']; ?>"
                                                class="staff-action-btn staff-action-toggle"
                                                title="<?= $is_active ? 'Deactivate' : 'Activate'; ?>"
                                                onclick="return confirm('Change this account status?');"
                                            >
                                                <i class="bi bi-arrow-repeat"></i>
                                            </a>

                                            <a
                                                href="delete_staff.php?id=<?= (int) $row['id']; ?>"
                                                class="staff-action-btn staff-action-delete"
                                                title="Delete"
                                                onclick="return confirm('Delete this account?');"
                                            >
                                                <i class="bi bi-trash3"></i>
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="staff-empty">

                                    <div class="staff-empty-icon">
                                        <i class="bi bi-person-x"></i>
                                    </div>

                                    <?php if ($search !== ''): ?>

                                        <h3>No Results Found</h3>

                                        <p>
                                            No staff or delivery partner matches
                                            "<strong><?= staffEscape($search); ?></strong>".
                                        </p>

                                        <a href="staff.php" class="staff-empty-btn">
                                            <i class="bi bi-arrow-left"></i>
                                            Show All Accounts
                                        </a>

                                    <?php else: ?>

                                        <h3>No Accounts Yet</h3>

                                        <p>
                                            Add your first staff member or delivery partner
                                            to get started.
                                        </p>

                                        <a href="add_staff.php" class="staff-empty-btn">
                                            <i class="bi bi-person-plus"></i>
                                            Add Staff / Partner
                                        </a>

                                    <?php endif; ?>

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

<?php include "includes/footer.php"; ?>