<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "reviews";
$pageTitle = "Manage Reviews";

include "../php/db.php";


/* =========================================
   SEARCH
========================================= */

$search = trim($_GET['search'] ?? '');


/* =========================================
   GET REVIEWS
========================================= */

$sql = "
    SELECT
        reviews.*,
        users.name AS user_name,
        products.name AS product_name

    FROM reviews

    LEFT JOIN users
        ON reviews.user_id = users.id

    LEFT JOIN products
        ON reviews.product_id = products.id
";


/* =========================================
   SEARCH FILTER
========================================= */

if ($search !== '') {

    $searchSafe = mysqli_real_escape_string(
        $conn,
        $search
    );

    $sql .= "
        WHERE
            users.name LIKE '%$searchSafe%'
            OR products.name LIKE '%$searchSafe%'
            OR reviews.comment LIKE '%$searchSafe%'
            OR CAST(reviews.rating AS CHAR) LIKE '%$searchSafe%'
    ";
}


/* =========================================
   ORDER
========================================= */

$sql .= "
    ORDER BY reviews.id DESC
";


$result = mysqli_query($conn, $sql);


if (!$result) {
    die("Review query failed: " . mysqli_error($conn));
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

<title>
    Manage Reviews | GlowCare
</title>


<link
    rel="stylesheet"
    href="css/admin.css"
>

<link
    rel="stylesheet"
    href="css/reviews.css"
>


<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>

</head>


<body>


<div class="admin-container">


<?php include "includes/sidebar.php"; ?>


<div class="main">


<?php include "includes/header.php"; ?>


<div class="content">


<div class="container">


<!-- =========================================
     PAGE HEADER
========================================= -->

<div class="page-header">

    <div>

        <h1>

            <i class="bi bi-star-fill"></i>

            Manage Reviews

        </h1>

        <p>
            View and manage customer reviews
        </p>

    </div>

</div>


<!-- =========================================
     SEARCH
========================================= -->

<form
    method="GET"
    class="search-box"
>


    <div class="search-input">

        <i class="bi bi-search"></i>

        <input
            type="text"
            name="search"
            placeholder="Search user, product or review..."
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
            href="reviews.php"
            class="clear-btn"
        >

            <i class="bi bi-x-circle"></i>

            Clear

        </a>

    <?php endif; ?>


</form>


<!-- =========================================
     REVIEW TABLE
========================================= -->

<div class="table-card">


<table>


<thead>

<tr>

<th>ID</th>

<th>User</th>

<th>Product</th>

<th>Rating</th>

<th>Comment</th>

<th>Date</th>

<th>Action</th>

</tr>

</thead>


<tbody>


<?php if (mysqli_num_rows($result) > 0): ?>


<?php while ($r = mysqli_fetch_assoc($result)): ?>


<tr>


<!-- ID -->

<td>

#<?= (int)$r['id'] ?>

</td>


<!-- USER -->

<td>

<div class="user-name">

<i class="bi bi-person-circle"></i>

<?= htmlspecialchars(
    $r['user_name'] ?? 'Guest'
) ?>

</div>

</td>


<!-- PRODUCT -->

<td>

<?= htmlspecialchars(
    $r['product_name'] ?? 'Unknown Product'
) ?>

</td>


<!-- RATING -->

<td>

<div class="rating">

<?php

$rating = (int)$r['rating'];

for ($i = 1; $i <= 5; $i++) {

    if ($i <= $rating) {

        echo '<i class="bi bi-star-fill"></i>';

    } else {

        echo '<i class="bi bi-star"></i>';

    }

}

?>

</div>

</td>


<!-- COMMENT -->

<td class="comment-cell">

<?php

$comment = $r['comment'] ?? '';

if (mb_strlen($comment) > 80) {

    echo htmlspecialchars(
        mb_substr($comment, 0, 80)
    );

    echo "...";

} else {

    echo htmlspecialchars($comment);

}

?>

</td>


<!-- DATE -->

<td>

<?php

if (!empty($r['created_at'])) {

    echo date(
        "d M Y",
        strtotime($r['created_at'])
    );

} else {

    echo "-";

}

?>

</td>


<!-- ACTION -->

<td>


<a
    href="delete_review.php?id=<?= (int)$r['id'] ?>"
    class="delete-btn"
    onclick="return confirm('Are you sure you want to delete this review?')"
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
    colspan="7"
    class="no-results"
>


<?php if ($search !== ''): ?>

    <i class="bi bi-search"></i>

    <p>
        No reviews found for
        "<strong><?= htmlspecialchars($search) ?></strong>"
    </p>

    <a href="reviews.php">
        Clear Search
    </a>

<?php else: ?>

    <i class="bi bi-chat-square-text"></i>

    <p>
        No reviews found.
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


</div>


</div>


<?php include "includes/footer.php"; ?>


</body>

</html>