<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Natural Ingredients | GlowCare</title>

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Core CSS -->
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/footer.css">
    
    <!-- Page Specific CSS -->
    <link rel="stylesheet" href="css/ingredients.css">
</head>

<body>

<!-- ================= HEADER ================= -->
<?php include "includes/header.php"; ?>


<!-- ================= HERO ================= -->
<section class="ingredients-hero">
    <div class="overlay"></div>
    <div class="hero-content">
        <span class="subtitle">Natural</span>
        <h1>Ingredients</h1>
        <p>
            Pure, gentle, and effective skincare made with
            ingredients inspired by nature.
        </p>
    </div>
</section>


<!-- ================= MAIN CONTENT ================= -->
<section class="ingredients-section">
    <div class="ingredients-container">

        <!-- Left Image -->
        <div class="ingredients-image">
            <img src="images/natural.jpg" alt="Natural Ingredients" onerror="this.src='images/no-image.png';">
        </div>

        <!-- Right Content -->
        <div class="ingredients-content">
            <h2>
                <i class="fa-solid fa-seedling"></i>
                Healthy Skin Starts with Nature
            </h2>

            <p class="lead-text">
                At GlowCare, we carefully choose premium natural
                ingredients that nourish, protect, and refresh
                your skin. Every product is designed to provide healthy,
                glowing skin while remaining gentle enough for everyday use.
            </p>

            <div class="cards-grid">
                <div class="feature-card">
                    <div class="icon-box">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                    <h3>Plant Based</h3>
                    <p>Carefully selected botanical ingredients for gentle care.</p>
                </div>

                <div class="feature-card">
                    <div class="icon-box">
                        <i class="fa-solid fa-droplet"></i>
                    </div>
                    <h3>Deep Hydration</h3>
                    <p>Keeps your skin soft, smooth and deeply moisturized.</p>
                </div>

                <div class="feature-card">
                    <div class="icon-box">
                        <i class="fa-solid fa-shield-heart"></i>
                    </div>
                    <h3>Skin Protection</h3>
                    <p>Protects your skin from daily environmental damage.</p>
                </div>
            </div>

            <a href="index.php" class="back-btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Home
            </a>
        </div>

    </div>
</section>

<!-- ================= FOOTER ================= -->
<?php include "includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>