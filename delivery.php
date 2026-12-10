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

    <title>Fast Delivery | GlowCare</title>

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Core CSS -->
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/footer.css">
    
    <!-- Page Specific CSS -->
    <link rel="stylesheet" href="css/fast_delivery.css">
</head>

<body>
    <!-- Header -->
    <?php include "includes/header.php"; ?>

    <!-- Hero Section -->
    <section class="delivery-hero">
        <div class="hero-content">
            <div class="hero-icon-wrapper">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <h1>Fast Delivery</h1>
            <p>
                Safe, fast, and reliable skincare delivery
                right to your doorstep anywhere in Nepal.
            </p>
        </div>
    </section>

    <!-- Main Content Section -->
    <section class="delivery-section">
        <div class="delivery-container">

            <!-- Left: Image -->
            <div class="delivery-image">
                <img src="images/delivery.jpg" alt="Fast Delivery" onerror="this.src='images/no-image.png';">
                <div class="image-badge">
                    <i class="fa-solid fa-bolt"></i>
                    <span>Express Shipping</span>
                </div>
            </div>

            <!-- Right: Text -->
            <div class="delivery-text">
                <h2>
                    <i class="fa-solid fa-box-open"></i>
                    Quick &amp; Secure Shipping
                </h2>

                <p class="lead-text">
                    At GlowCare, we understand that you want your skincare
                    products as soon as possible. That's why we provide
                    fast, secure, and reliable delivery throughout Nepal.
                </p>

                <div class="features-grid">
                    <div class="feature-card">
                        <div class="icon-box">
                            <i class="fa-solid fa-truck"></i>
                        </div>
                        <h3>Fast Shipping</h3>
                        <p>Delivery within 2 to 5 working days.</p>
                    </div>

                    <div class="feature-card">
                        <div class="icon-box">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <h3>Nationwide Delivery</h3>
                        <p>Available across all major cities in Nepal.</p>
                    </div>

                    <div class="feature-card">
                        <div class="icon-box">
                            <i class="fa-solid fa-box"></i>
                        </div>
                        <h3>Safe Packaging</h3>
                        <p>Your products arrive fresh and undamaged.</p>
                    </div>
                </div>

                <a href="index.php" class="back-btn">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Home
                </a>
            </div>

        </div>
    </section>

    <!-- Footer -->
    <?php include "includes/footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>