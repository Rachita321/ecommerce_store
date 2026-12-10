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

$page = "users";
$pageTitle = "Manage Users";


/* =========================================
   SEARCH
========================================= */

$search = trim($_GET['search'] ?? '');


/* =========================================
   GET USERS
========================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        address
    FROM users
";


if ($search !== '') {

    $searchSafe = mysqli_real_escape_string(
        $conn,
        $search
    );

    $sql .= "
        WHERE
            name LIKE '%$searchSafe%'
            OR email LIKE '%$searchSafe%'
            OR phone LIKE '%$searchSafe%'
            OR address LIKE '%$searchSafe%'
    ";
}


$sql .= "
    ORDER BY id DESC
";


$result = mysqli_query($conn, $sql);


if (!$result) {

    die(
        "Unable to load users: " .
        mysqli_error($conn)
    );

}


/* =========================================
   TOTAL USERS
========================================= */

$totalQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);


$totalUsers = 0;


if ($totalQuery) {

    $totalData = mysqli_fetch_assoc(
        $totalQuery
    );

    $totalUsers = (int)$totalData['total'];

}

?>


<?php include "includes/header.php"; ?>


<link
    rel="stylesheet"
    href="css/users.css"
     href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<?php include "includes/sidebar.php"; ?>


<!-- =========================================
     MAIN
========================================= -->

<div class="main">


    <?php include "includes/topbar.php"; ?>


    <div class="content">


        <!-- =====================================
             PAGE HEADER
        ====================================== -->

        <div class="page-header">


            <div>

                <h1>
                    Manage Users
                </h1>

                <p>
                    View and manage registered customers
                </p>

            </div>


            <div class="user-count">

                <i class="bi bi-people"></i>

                <span>
                    <?= $totalUsers ?>
                </span>

                <small>
                    Total Users
                </small>

            </div>


        </div>


        <!-- =====================================
             SEARCH
        ====================================== -->

        <form
            method="GET"
            class="search-box"
        >


            <div class="search-input">


                <i class="bi bi-search"></i>


                <input
                    type="text"
                    name="search"
                    placeholder="Search users by name, email, phone..."
                    value="<?= htmlspecialchars($search) ?>"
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
                    href="users.php"
                    class="clear-btn"
                >

                    <i class="bi bi-x-circle"></i>

                    Clear

                </a>


            <?php endif; ?>


        </form>


        <!-- =====================================
             USER TABLE
        ====================================== -->

        <div class="table-card">


            <table>


                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Name
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Phone
                        </th>

                        <th>
                            Address
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (mysqli_num_rows($result) > 0): ?>


                    <?php while ($u = mysqli_fetch_assoc($result)): ?>


                        <tr>


                            <!-- ID -->

                            <td>

                                <span class="user-id">

                                    #<?= (int)$u['id'] ?>

                                </span>

                            </td>


                            <!-- NAME -->

                            <td>

                                <div class="user-name">


                                    <div class="user-avatar">

                                        <?= strtoupper(
                                            substr(
                                                $u['name'],
                                                0,
                                                1
                                            )
                                        ) ?>

                                    </div>


                                    <strong>

                                        <?= htmlspecialchars(
                                            $u['name']
                                        ) ?>

                                    </strong>


                                </div>

                            </td>


                            <!-- EMAIL -->

                            <td>

                                <span class="email">

                                    <i class="bi bi-envelope"></i>

                                    <?= htmlspecialchars(
                                        $u['email']
                                    ) ?>

                                </span>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <?php if (!empty($u['phone'])): ?>

                                    <span class="phone">

                                        <i class="bi bi-telephone"></i>

                                        <?= htmlspecialchars(
                                            $u['phone']
                                        ) ?>

                                    </span>

                                <?php else: ?>

                                    <span class="not-available">
                                        Not provided
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ADDRESS -->

                            <td>

                                <?php if (!empty($u['address'])): ?>

                                    <span class="address">

                                        <?= htmlspecialchars(
                                            $u['address']
                                        ) ?>

                                    </span>

                                <?php else: ?>

                                    <span class="not-available">
                                        Not provided
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
                                    href="delete_user.php?id=<?= (int)$u['id'] ?>"
                                    class="delete-btn"
                                    onclick="return confirm('Are you sure you want to delete this user?');"
                                    title="Delete User"
                                >

                                    <i class="bi bi-trash"></i>

                                    Delete

                                </a>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="6"
                            class="no-users"
                        >


                            <i class="bi bi-person-x"></i>


                            <?php if ($search !== ''): ?>

                                <h3>
                                    No users found
                                </h3>

                                <p>

                                    No users matched
                                    "<strong><?= htmlspecialchars($search) ?></strong>".

                                </p>


                                <a
                                    href="users.php"
                                    class="clear-search"
                                >

                                    Clear Search

                                </a>


                            <?php else: ?>

                                <h3>
                                    No users yet
                                </h3>

                                <p>
                                    No registered customers were found.
                                </p>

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