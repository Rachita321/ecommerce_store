<?php

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GlowCare | Skincare &amp; Beauty</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/hero.css">
    <link rel="stylesheet" href="css/categories.css">
    <link rel="stylesheet" href="css/features.css">
    <link rel="stylesheet" href="css/newsletter.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/recommendations.css">
</head>
<body>

<?php include "includes/header.php"; ?>

<section class="hero">
    <img src="images/hero.jpg" alt="GlowCare Banner" class="hero-image">
    <div class="hero-overlay">
        <h1>Reveal Your Natural Glow ✨</h1>
        <p>Discover premium skincare and haircare products made with natural ingredients for healthy skin, shiny hair, and lasting confidence.</p>
        <div class="hero-buttons">
            <a href="products.php" class="shop-btn">Shop Now →</a>
            <a href="products.php" class="explore-btn">Explore Products</a>
        </div>
    </div>
</section>


<section class="categories">
    <h2>Shop by Category</h2>
    <p class="section-subtitle">Find the perfect skincare products for your daily routine.</p>
    <div class="category-container">
        <?php
        $categories = mysqli_query($conn, "SELECT * FROM categories WHERE status='Active' ORDER BY name ASC");

        if ($categories) {
            while ($cat = mysqli_fetch_assoc($categories)) {
        ?>
            <a href="products.php?category=<?= (int) $cat['id']; ?>" class="category-card">
                <i class="bi bi-grid"></i>
                <h3><?= e($cat['name']); ?></h3>
            </a>
        <?php
            }
        }
        ?>
    </div>
</section>


<section class="best-sellers">
    <div class="best-container">
        <div class="section-header">
            <h2>Best Sellers</h2>
            <p class="section-subtitle">Our most popular products, loved and purchased by our customers.</p>
        </div>

        <div class="product-container">
            <?php
            $result = mysqli_query($conn, "
                SELECT p.id, p.name, p.price, p.discount, p.image,
                    COALESCE(SUM(CASE WHEN o.status IN ('Completed', 'Delivered') THEN oi.quantity ELSE 0 END), 0) AS total_sold
                FROM products p
                LEFT JOIN order_items oi ON p.id = oi.product_id
                LEFT JOIN orders o ON oi.order_id = o.id
                WHERE p.status = 'Active' AND p.stock > 0
                GROUP BY p.id, p.name, p.price, p.discount, p.image
                ORDER BY total_sold DESC, p.featured DESC, p.created_at DESC
                LIMIT 4
            ");

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {

                    $liked = false;

                    if (isset($_SESSION['user_id'])) {
                        $user = (int) $_SESSION['user_id'];
                        $product_id = (int) $row['id'];

                        $check = mysqli_prepare($conn, "SELECT id FROM buy_later WHERE user_id = ? AND product_id = ? LIMIT 1");
                        if ($check) {
                            mysqli_stmt_bind_param($check, 'ii', $user, $product_id);
                            mysqli_stmt_execute($check);
                            mysqli_stmt_store_result($check);
                            $liked = mysqli_stmt_num_rows($check) > 0;
                            mysqli_stmt_close($check);
                        }
                    }

                    $original_price = (float) ($row['price'] ?? 0);
                    $discount       = max(0, min(100, (float) ($row['discount'] ?? 0)));
                    $final_price    = calculateFinalPrice($original_price, $discount);
                    $discount_display = rtrim(rtrim(number_format($discount, 2), '0'), '.');
            ?>

                <div class="product-card">
                    <a href="javascript:void(0);"
                       class="wishlist <?= $liked ? 'liked' : ''; ?>"
                       data-product-id="<?= (int) $row['id']; ?>"
                       title="<?= $liked ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>"
                       onclick="toggleBuyLater(event, this)">
                        <i class="bi <?= $liked ? 'bi-heart-fill' : 'bi-heart'; ?>"></i>
                    </a>

                    <div class="product-image-box">
                        <img src="<?= e(productImagePath($row['image'])); ?>"
                             alt="<?= e($row['name']); ?>"
                             class="product-image"
                             onerror="this.onerror=null;this.src='images/default-product.jpg';">
                    </div>

                    <div class="product-info">
                        <h3><?= e($row['name']); ?></h3>

                        <div class="product-price-box">
                            <?php if ($discount > 0 && $final_price < $original_price): ?>
                                <span class="price discounted-price">NPR <?= number_format($final_price, 2); ?></span>
                                <span class="old-price">NPR <?= number_format($original_price, 2); ?></span>
                                <span class="discount-badge"><?= e($discount_display); ?>% OFF</span>
                            <?php else: ?>
                                <span class="price">NPR <?= number_format($original_price, 2); ?></span>
                            <?php endif; ?>
                        </div>

                        <a href="product_details.php?id=<?= (int) $row['id']; ?>" class="view-btn">View Product</a>
                    </div>
                </div>

            <?php
                }
            } else {
                echo "<p class='no-products'>No products available.</p>";
            }
            ?>
        </div>
    </div>
</section>


<?php include "recommendation_section.php"; ?>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

<section class="why-us">
    <div class="why-container">
        <div class="section-header">
            <h2>Skincare That <span class="highlight">Actually Works</span></h2>
            <p>Unlock your skin's natural radiance with our curated collection of authentic, premium products—delivered right to your doorstep.</p>
        </div>

        <div class="feature-grid">
            <a href="natural.php" class="feature-card">
                <div class="icon">🌿</div>
                <h3>Natural Ingredients</h3>
                <p>Carefully selected natural ingredients for healthy skin.</p>
            </a>
            <a href="delivery.php" class="feature-card">
                <div class="icon">🚚</div>
                <h3>Fast Delivery</h3>
                <p>Fast and secure delivery across Nepal.</p>
            </a>
            <a href="quality.php" class="feature-card">
                <div class="icon">💎</div>
                <h3>Premium Quality</h3>
                <p>100% authentic products from trusted brands.</p>
            </a>
            <a href="happy_customers.php" class="feature-card">
                <div class="icon">❤️</div>
                <h3>Happy Customers</h3>
                <p>Thousands of customers trust GlowCare every day.</p>
            </a>
        </div>
    </div>
</section>


<section class="newsletter">
    <div class="newsletter-box">
        <h2>Stay Updated</h2>
        <p>Subscribe to receive skincare tips, exclusive offers and new arrivals.</p>

        <?php
        if (isset($_GET['subscribe'])) {
            if ($_GET['subscribe'] === "success") {
                echo "<div class='alert success'>✅ Thank you for subscribing to GlowCare!</div>";
            } elseif ($_GET['subscribe'] === "exists") {
                echo "<div class='alert warning'>⚠ This email is already subscribed.</div>";
            } elseif ($_GET['subscribe'] === "invalid") {
                echo "<div class='alert error'>❌ Please enter a valid email address.</div>";
            } elseif ($_GET['subscribe'] === "error") {
                echo "<div class='alert error'>❌ Something went wrong. Please try again.</div>";
            }
        }
        ?>

        <form action="subscribe.php" method="POST" class="newsletter-form">
            <?= csrf_field() ?>
            <input type="email" name="email" placeholder="Enter your email address" required>
            <button type="submit">Subscribe</button>
        </form>
    </div>
</section>


<?php include "includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
const btn = document.getElementById("userBtn");
const menu = document.getElementById("userDropdown");

if (btn && menu) {
    btn.addEventListener("click", function (e) {
        e.stopPropagation();
        menu.classList.toggle("show");
    });

    document.addEventListener("click", function () {
        menu.classList.remove("show");
    });
}


function toggleBuyLater(event, button) {

    event.preventDefault();
    event.stopPropagation();

    if (button.dataset.loading === "true") return;

    const productId = button.dataset.productId;
    const icon = button.querySelector("i");

    button.dataset.loading = "true";
    button.style.pointerEvents = "none";

    fetch("save_for_later.php?id=" + encodeURIComponent(productId), {
        method: "GET",
        credentials: "same-origin",
        headers: { "X-Requested-With": "XMLHttpRequest" },
        cache: "no-store"
    })
    .then(function (response) { return response.json(); })
    .then(function (data) {

        if (!data.success) {
            if (data.redirect) window.location.href = data.redirect;
            return;
        }

        if (data.saved) {
            button.classList.add("liked");
            icon.classList.remove("bi-heart");
            icon.classList.add("bi-heart-fill");
            button.title = "Remove from Wishlist";
        } else {
            button.classList.remove("liked");
            icon.classList.remove("bi-heart-fill");
            icon.classList.add("bi-heart");
            button.title = "Add to Wishlist";
        }
    })
    .catch(function (err) {
        console.error("Wishlist error:", err);
    })
    .finally(function () {
        button.dataset.loading = "false";
        button.style.pointerEvents = "";
    });
}
</script>

</body>
</html>