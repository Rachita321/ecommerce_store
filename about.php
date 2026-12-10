<?php

/* =========================================
   SESSION
========================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================
   DATABASE
========================================= */

include "php/db.php";


/* =========================================
   REAL DATABASE STATISTICS
========================================= */


/* -----------------------------------------
   HAPPY CUSTOMERS
----------------------------------------- */

$userCount = 0;

$userResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

if ($userResult) {

    $userData = mysqli_fetch_assoc($userResult);

    $userCount = (int)($userData['total'] ?? 0);
}


/* -----------------------------------------
   PRODUCTS
----------------------------------------- */

$productCount = 0;

$productResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

if ($productResult) {

    $productData = mysqli_fetch_assoc($productResult);

    $productCount = (int)($productData['total'] ?? 0);
}


/* -----------------------------------------
   CATEGORIES
----------------------------------------- */

$categoryCount = 0;

$categoryResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM categories"
);

if ($categoryResult) {

    $categoryData = mysqli_fetch_assoc($categoryResult);

    $categoryCount = (int)($categoryData['total'] ?? 0);
}


/* -----------------------------------------
   DELIVERED ORDERS
-----------------------------------------

   Tracking system uses:

   tracking_status = 'Delivered'

   NOT:

   status = 'Delivered'
----------------------------------------- */

$deliveredCount = 0;

$orderResult = mysqli_query(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE tracking_status = 'Delivered'
    "
);

if ($orderResult) {

    $orderData = mysqli_fetch_assoc($orderResult);

    $deliveredCount = (int)($orderData['total'] ?? 0);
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

    <title>About Us | GlowCare</title>


    <!-- =========================================
         GOOGLE FONTS
    ========================================== -->

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >


    <!-- =========================================
         BOOTSTRAP
    ========================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =========================================
         BOOTSTRAP ICONS
    ========================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =========================================
         GLOWCARE CSS
    ========================================== -->

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >

    <link
        rel="stylesheet"
        href="css/about.css"
    >

    <link
        rel="stylesheet"
        href="css/footer.css"
    >

</head>


<body>


<!-- =========================================
     COMMON GLOWCARE HEADER
========================================== -->

<?php include "includes/header.php"; ?>


<main class="about-page">


    <!-- =========================================
         HERO
    ========================================== -->

    <section class="about-hero">

        <div class="container">

            <h1>
                About GlowCare
            </h1>

            <p>
                Your trusted destination for authentic skincare
                and beauty products. Helping you glow with
                confidence every day.
            </p>

        </div>

    </section>


    <!-- =========================================
         OUR STORY
    ========================================== -->

    <section class="about-story">

        <div class="container">

            <div class="story-grid">

                <div class="story-image">

                    <img
                        src="images/about.jpg"
                        alt="GlowCare"
                    >

                </div>


                <div class="story-content">

                    <h2>
                        Our Story
                    </h2>

                    <p>
                        GlowCare was founded with one simple goal,
                        to make genuine skincare and beauty products
                        accessible to everyone in Nepal.
                    </p>

                    <p>
                        We carefully select trusted brands and deliver
                        quality products at affordable prices.
                    </p>

                    <p>
                        From everyday skincare essentials to premium
                        beauty collections, every product is chosen
                        with our customers in mind.
                    </p>

                    <p>
                        We believe healthy skin builds confidence.
                        That is why customer satisfaction, authenticity,
                        and quality are always our top priorities.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         WHY CHOOSE US
    ========================================== -->

    <section class="why-us">

        <div class="container">

            <h2>
                Why Choose GlowCare?
            </h2>

            <div class="features">

                <div class="feature-card">

                    <i class="bi bi-patch-check-fill"></i>

                    <h4>
                        Authentic Products
                    </h4>

                    <p>
                        100% genuine skincare products
                        from trusted brands.
                    </p>

                </div>


                <div class="feature-card">

                    <i class="bi bi-truck"></i>

                    <h4>
                        Fast Delivery
                    </h4>

                    <p>
                        Quick and reliable delivery
                        across Nepal.
                    </p>

                </div>


                <div class="feature-card">

                    <i class="bi bi-credit-card-2-front-fill"></i>

                    <h4>
                        Secure Payment
                    </h4>

                    <p>
                        Safe payment methods including
                        eSewa, Khalti, Bank Transfer
                        and Cash on Delivery.
                    </p>

                </div>


                <div class="feature-card">

                    <i class="bi bi-headset"></i>

                    <h4>
                        Customer Support
                    </h4>

                    <p>
                        Friendly customer support
                        whenever you need us.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         MISSION & VISION
    ========================================== -->

    <section class="mission">

        <div class="container">

            <div class="mission-grid">

                <div class="mission-box">

                    <h2>
                        Our Mission
                    </h2>

                    <p>
                        To provide authentic beauty and skincare
                        products with outstanding customer service
                        and affordable prices.
                    </p>

                </div>


                <div class="mission-box">

                    <h2>
                        Our Vision
                    </h2>

                    <p>
                        To become Nepal's most trusted online
                        beauty and skincare destination.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         REAL DATABASE STATS
    ========================================== -->

    <section class="stats">

        <div class="container">

            <div class="stats-grid">

                <!-- HAPPY CUSTOMERS -->

                <div class="stat-box">

                    <h2
                        class="counter"
                        data-target="<?= $userCount ?>"
                    >
                        0
                    </h2>

                    <p>
                        Happy Customers
                    </p>

                </div>


                <!-- PRODUCTS -->

                <div class="stat-box">

                    <h2
                        class="counter"
                        data-target="<?= $productCount ?>"
                    >
                        0
                    </h2>

                    <p>
                        Products
                    </p>

                </div>


                <!-- CATEGORIES -->

                <div class="stat-box">

                    <h2
                        class="counter"
                        data-target="<?= $categoryCount ?>"
                    >
                        0
                    </h2>

                    <p>
                        Categories
                    </p>

                </div>


                <!-- DELIVERED ORDERS -->

                <div class="stat-box">

                    <h2
                        class="counter"
                        data-target="<?= $deliveredCount ?>"
                    >
                        0
                    </h2>

                    <p>
                        Orders Delivered
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         TEAM
    ========================================== -->

    <section class="team">

        <div class="container">

            <div class="section-title">

                <span>
                    OUR TEAM
                </span>

                <h2>
                    Meet the People Behind GlowCare
                </h2>

                <p>
                    Passionate professionals working together
                    to bring authentic skincare products and
                    exceptional customer service.
                </p>

            </div>


            <div class="team-grid">


                <!-- MEMBER 1 -->

                <div class="member">

                    <img
                        src="images/team1.jpg"
                        alt="Founder"
                    >

                    <h4>
                        Founder & CEO
                    </h4>

                    <span>
                        Leadership
                    </span>

                    <p>
                        Leading GlowCare with a vision of making
                        quality skincare accessible across Nepal.
                    </p>

                </div>


                <!-- MEMBER 2 -->

                <div class="member">

                    <img
                        src="images/team2.jpg"
                        alt="Developer"
                    >

                    <h4>
                        Web Developer
                    </h4>

                    <span>
                        Full Stack Developer
                    </span>

                    <p>
                        Builds and maintains the GlowCare
                        online shopping experience.
                    </p>

                </div>


                <!-- MEMBER 3 -->

                <div class="member">

                    <img
                        src="images/team3.jpg"
                        alt="Support"
                    >

                    <h4>
                        Customer Support
                    </h4>

                    <span>
                        Support Specialist
                    </span>

                    <p>
                        Helping customers with orders,
                        deliveries, and product guidance.
                    </p>

                </div>


                <!-- MEMBER 4 -->

                <div class="member">

                    <img
                        src="images/team4.jpg"
                        alt="Marketing"
                    >

                    <h4>
                        Marketing
                    </h4>

                    <span>
                        Digital Marketing
                    </span>

                    <p>
                        Sharing skincare tips, promotions,
                        and the GlowCare story.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         PROMISE
    ========================================== -->

    <section class="promise">

        <div class="container">

            <h2>
                Your Beauty, Our Priority
            </h2>

            <p>
                At GlowCare, every order is packed with care.
                We promise authentic products, secure shopping,
                fast delivery, and excellent customer service.

                Thank you for trusting GlowCare.
            </p>

            <a
                href="products.php"
                class="shop-btn"
            >
                Shop Now
            </a>

        </div>

    </section>


</main>


<!-- =========================================
     COMMON GLOWCARE FOOTER
========================================== -->

<?php include "includes/footer.php"; ?>


<!-- =========================================
     BOOTSTRAP JS
========================================== -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


<!-- =========================================
     DATABASE COUNTERS
========================================== -->

<script>

const counters = document.querySelectorAll(".counter");

const observer = new IntersectionObserver(

    (entries) => {

        entries.forEach((entry) => {

            if (!entry.isIntersecting) {
                return;
            }

            const counter = entry.target;

            const target = Number(
                counter.dataset.target
            );


            /*
             * If the database value is 0,
             * display 0 immediately.
             */

            if (target === 0) {

                counter.innerText = "0";

                observer.unobserve(counter);

                return;
            }


            const duration = 1200;

            const startTime = performance.now();


            function update(currentTime) {

                const elapsed =
                    currentTime - startTime;


                const progress =
                    Math.min(
                        elapsed / duration,
                        1
                    );


                /*
                 * Smooth easing
                 */

                const eased =
                    1 - Math.pow(
                        1 - progress,
                        3
                    );


                const currentValue =
                    Math.floor(
                        eased * target
                    );


                counter.innerText =
                    currentValue.toLocaleString();


                if (progress < 1) {

                    requestAnimationFrame(update);

                } else {

                    /*
                     * Always show the exact
                     * database value at the end.
                     */

                    counter.innerText =
                        target.toLocaleString();

                }

            }


            requestAnimationFrame(update);

            observer.unobserve(counter);

        });

    },

    {
        threshold: 0.5
    }

);


counters.forEach((counter) => {

    observer.observe(counter);

});

</script>


</body>

</html>