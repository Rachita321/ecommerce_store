<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$page = "analytics";
$pageTitle = "Sales Analytics";


/* =========================================================
   STATISTICS
========================================================= */


/* Total Revenue */

$revenueQuery = mysqli_query(
    $conn,
    "
    SELECT COALESCE(SUM(total), 0) AS total
    FROM orders
    "
);

if (!$revenueQuery) {
    die("Revenue query failed: " . mysqli_error($conn));
}

$totalRevenue = mysqli_fetch_assoc($revenueQuery);


/* Total Orders */

$ordersQuery = mysqli_query(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM orders
    "
);

if (!$ordersQuery) {
    die("Orders query failed: " . mysqli_error($conn));
}

$totalOrders = mysqli_fetch_assoc($ordersQuery);


/* Total Products */

$productsQuery = mysqli_query(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM products
    "
);

if (!$productsQuery) {
    die("Products query failed: " . mysqli_error($conn));
}

$totalProducts = mysqli_fetch_assoc($productsQuery);


/* Total Customers */

$usersQuery = mysqli_query(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM users
    "
);

if (!$usersQuery) {
    die("Users query failed: " . mysqli_error($conn));
}

$totalUsers = mysqli_fetch_assoc($usersQuery);


/* =========================================================
   MONTHLY REVENUE
========================================================= */

$monthlyRevenue = array_fill(1, 12, 0);


/*
 * Make sure your orders table has a created_at column.
 */

$monthlyQuery = mysqli_query(
    $conn,
    "
    SELECT
        MONTH(created_at) AS month_number,
        SUM(total) AS revenue

    FROM orders

    GROUP BY MONTH(created_at)

    ORDER BY MONTH(created_at)
    "
);


if ($monthlyQuery) {

    while ($row = mysqli_fetch_assoc($monthlyQuery)) {

        $monthNumber = (int)$row['month_number'];

        $monthlyRevenue[$monthNumber] =
            (float)$row['revenue'];
    }
}


/* Convert PHP values to JSON for JavaScript */

$monthlyRevenueJson = json_encode(
    array_values($monthlyRevenue)
);

?>

<?php include "includes/header.php"; ?>


<link
    rel="stylesheet"
    href="css/admin.css"
>

<link
    rel="stylesheet"
    href="css/analytics.css"
>



<?php include "includes/sidebar.php"; ?>


<div class="main">


    <?php include "includes/topbar.php"; ?>


    <div class="content">


        <div class="container analytics-page">


            <!-- =================================================
                 PAGE HEADER
            ================================================== -->

            <div class="page-header">

                <div>

                    <h1>

                        <i class="bi bi-bar-chart-fill"></i>

                        Sales Analytics

                    </h1>

                    <p>
                        Overview of your GlowCare store performance
                    </p>

                </div>

            </div>


            <!-- =================================================
                 STATISTICS CARDS
            ================================================== -->

            <div class="cards">


                <!-- Revenue -->

                <div class="card revenue-card">

                    <div class="card-icon">

                        <i class="bi bi-cash-stack"></i>

                    </div>

                    <div>

                        <h3>
                            Total Revenue
                        </h3>

                        <h2>
                            NPR
                            <?= number_format(
                                (float)($totalRevenue['total'] ?? 0),
                                2
                            ); ?>
                        </h2>

                    </div>

                </div>


                <!-- Orders -->

                <div class="card orders-card">

                    <div class="card-icon">

                        <i class="bi bi-cart-fill"></i>

                    </div>

                    <div>

                        <h3>
                            Total Orders
                        </h3>

                        <h2>
                            <?= number_format(
                                (int)($totalOrders['total'] ?? 0)
                            ); ?>
                        </h2>

                    </div>

                </div>


                <!-- Products -->

                <div class="card products-card">

                    <div class="card-icon">

                        <i class="bi bi-box-seam"></i>

                    </div>

                    <div>

                        <h3>
                            Products
                        </h3>

                        <h2>
                            <?= number_format(
                                (int)($totalProducts['total'] ?? 0)
                            ); ?>
                        </h2>

                    </div>

                </div>


                <!-- Customers -->

                <div class="card customers-card">

                    <div class="card-icon">

                        <i class="bi bi-people-fill"></i>

                    </div>

                    <div>

                        <h3>
                            Customers
                        </h3>

                        <h2>
                            <?= number_format(
                                (int)($totalUsers['total'] ?? 0)
                            ); ?>
                        </h2>

                    </div>

                </div>


            </div>


            <!-- =================================================
                 MONTHLY REVENUE CHART
            ================================================== -->

            <div class="chart-box">


                <div class="chart-header">

                    <div>

                        <h2>
                            Monthly Revenue
                        </h2>

                        <p>
                            Revenue generated throughout the year
                        </p>

                    </div>

                    <i class="bi bi-graph-up-arrow"></i>

                </div>


                <div class="chart-container">

                    <canvas id="salesChart"></canvas>

                </div>


            </div>


        </div>

    </div>

</div>


<!-- =========================================================
     CHART.JS
========================================================= -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<script>

const chartCanvas =
    document.getElementById("salesChart");


if (chartCanvas) {

    new Chart(chartCanvas, {

        type: "bar",

        data: {

            labels: [
                "Jan",
                "Feb",
                "Mar",
                "Apr",
                "May",
                "Jun",
                "Jul",
                "Aug",
                "Sep",
                "Oct",
                "Nov",
                "Dec"
            ],

            datasets: [

                {

                    label: "Revenue (NPR)",

                    data: <?= $monthlyRevenueJson ?>,

                    borderWidth: 1,

                    borderRadius: 7,

                    maxBarThickness: 45

                }

            ]

        },


        options: {

            responsive: true,

            maintainAspectRatio: false,


            plugins: {

                legend: {

                    display: true

                },


                tooltip: {

                    callbacks: {

                        label: function(context) {

                            return "NPR " +
                                Number(
                                    context.raw
                                ).toLocaleString(
                                    "en-NP",
                                    {
                                        minimumFractionDigits: 2
                                    }
                                );

                        }

                    }

                }

            },


            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {

                        callback: function(value) {

                            return "NPR " +
                                Number(value).toLocaleString();

                        }

                    }

                }

            }

        }

    });

}

</script>


<?php include "includes/footer.php"; ?>