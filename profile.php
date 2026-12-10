<?php
session_start();

/* =========================================================
   USER LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    header('Location: login.php');
    exit();

}


/* =========================================================
   DATABASE
========================================================= */

require 'php/db.php';


/* =========================================================
   CURRENT USER
========================================================= */

$userId = (int) $_SESSION['user_id'];


/* =========================================================
   GET USER
========================================================= */

$result = mysqli_query(
    $conn,
    "SELECT * FROM users WHERE id = {$userId} LIMIT 1"
);

$user = $result
    ? mysqli_fetch_assoc($result)
    : null;


/* =========================================================
   INVALID USER
========================================================= */

if (!$user) {

    session_unset();
    session_destroy();

    header('Location: login.php');
    exit();

}


/* =========================================================
   ESCAPE FUNCTION
========================================================= */

function profileEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   PROFILE VALUE
========================================================= */

function profileValue(array $user, string $field): string
{
    $value = trim(
        (string) ($user[$field] ?? '')
    );

    if ($value === '') {

        return '<span class="empty">Not added</span>';

    }

    return profileEscape($value);
}


/* =========================================================
   FORMAT BIRTHDAY
========================================================= */

function formattedBirthday(array $user): string
{
    $birthday = trim(
        (string) ($user['birthday'] ?? '')
    );


    if (
        $birthday === ''
        || $birthday === '0000-00-00'
    ) {

        return '<span class="empty">Not added</span>';

    }


    $date = DateTime::createFromFormat(
        'Y-m-d',
        $birthday
    );


    if (
        $date
        && $date->format('Y-m-d') === $birthday
    ) {

        return profileEscape(
            $date->format('F j, Y')
        );

    }


    return '<span class="empty">Not added</span>';
}


/* =========================================================
   PROFILE IMAGE
========================================================= */

$imageFile = basename(
    trim(
        (string) (
            $user['profile_image'] ?? ''
        )
    )
);


if ($imageFile !== '') {

    $image = 'uploads/' .
        rawurlencode($imageFile);

} else {

    $image = 'images/default-user.png';

}


/* =========================================================
   MEMBER SINCE
========================================================= */

$memberSince = '';


if (
    !empty($user['created_at'])
    && strtotime($user['created_at']) !== false
) {

    $memberSince = date(
        'F Y',
        strtotime($user['created_at'])
    );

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
        My Profile | GlowCare
    </title>


    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =====================================================
         GLOWCARE GLOBAL CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <!-- =====================================================
         SAME NAVBAR CSS
         IMPORTANT
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >


    <!-- =====================================================
         PROFILE CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/profile.css"
    >

</head>


<body>


<!-- =========================================================
     SAME HEADER AS HOME + PRODUCTS
========================================================= -->

<?php include 'includes/header.php'; ?>



<!-- =========================================================
     PROFILE UPDATED MESSAGE
========================================================= -->

<?php if (isset($_GET['updated'])): ?>

    <div class="container profile-alert-wrap">

        <div
            class="alert alert-success alert-dismissible fade show"
            role="alert"
        >

            <i class="bi bi-check-circle-fill"></i>

            Your profile has been updated successfully.

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"
            ></button>

        </div>

    </div>

<?php endif; ?>



<!-- =========================================================
     PROFILE PAGE
========================================================= -->

<main class="profile-container">


    <!-- =====================================================
         PROFILE CARD
    ====================================================== -->

    <section
        class="profile-card profile-view-card"
        aria-labelledby="profile-heading"
    >


        <!-- =================================================
             PROFILE HERO
        ================================================== -->

        <div class="profile-hero">


            <!-- PROFILE IMAGE -->

            <a
                class="profile-image-link"
                href="<?= profileEscape($image); ?>"
                target="_blank"
                rel="noopener"
                aria-label="View profile picture"
            >

                <img
                    class="profile-img"
                    src="<?= profileEscape($image); ?>"
                    alt="<?= profileEscape($user['name'] ?? 'User'); ?>'s profile picture"
                >

            </a>



            <!-- PROFILE NAME -->

            <div>

                <p class="profile-kicker">
                    My Account
                </p>


                <h1 id="profile-heading">

                    <?= profileEscape(
                        $user['name'] ?? 'User'
                    ); ?>

                </h1>


                <?php if ($memberSince !== ''): ?>

                    <p class="member">

                        Member since
                        <?= profileEscape($memberSince); ?>

                    </p>

                <?php endif; ?>

            </div>

        </div>



        <!-- =================================================
             DIVIDER
        ================================================== -->

        <div class="profile-divider"></div>



        <!-- =================================================
             PROFILE INFORMATION
        ================================================== -->

        <div class="row g-3 profile-info">


            <!-- EMAIL -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        📧 Email
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'email'
                        ); ?>
                    </p>

                </article>

            </div>



            <!-- PHONE -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        📱 Phone
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'phone'
                        ); ?>
                    </p>

                </article>

            </div>



            <!-- BIRTHDAY -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        🎂 Birthday
                    </h2>

                    <p>
                        <?= formattedBirthday($user); ?>
                    </p>

                </article>

            </div>



            <!-- GENDER -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        ⚧ Gender
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'gender'
                        ); ?>
                    </p>

                </article>

            </div>



            <!-- PROVINCE -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        🌍 Province
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'province'
                        ); ?>
                    </p>

                </article>

            </div>



            <!-- CITY -->

            <div class="col-md-6">

                <article class="info-card">

                    <h2>
                        🏙 City
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'city'
                        ); ?>
                    </p>

                </article>

            </div>



            <!-- ADDRESS -->

            <div class="col-12">

                <article class="info-card">

                    <h2>
                        🏠 Address
                    </h2>

                    <p>
                        <?= profileValue(
                            $user,
                            'address'
                        ); ?>
                    </p>

                </article>

            </div>

        </div>



        <!-- =================================================
             PROFILE ACTIONS
        ================================================== -->

        <nav
            class="profile-actions"
            aria-label="Profile actions"
        >


            <!-- EDIT PROFILE -->

            <a
                href="edit_profile.php"
                class="btn btn-success"
            >

                <i class="bi bi-pencil-square"></i>

                Edit Profile

            </a>



            <!-- MY ORDERS -->

            <a
                href="my_orders.php"
                class="btn btn-primary"
            >

                <i class="bi bi-box-seam"></i>

                My Orders

            </a>



            <!-- BUY LATER -->

            <a
                href="buy_later.php"
                class="btn btn-warning"
            >

                <i class="bi bi-heart-fill"></i>

                Buy Later

            </a>



            <!-- CART -->

            <a
                href="cart.php"
                class="btn btn-dark"
            >

                <i class="bi bi-cart-fill"></i>

                Cart

            </a>



            <!-- LOGOUT -->

            <a
                href="logout.php"
                class="btn btn-outline-danger"
                onclick="return confirm('Are you sure you want to logout?');"
            >

                <i class="bi bi-box-arrow-right"></i>

                Logout

            </a>


        </nav>


    </section>


</main>



<!-- =========================================================
     FOOTER
========================================================= -->

<?php include 'includes/footer.php'; ?>



<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>