<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "php/db.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quality Assurance | GlowCare</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Icons & Bootstrap -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Core CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
    <link rel="stylesheet" href="css/footer.css">
    
    <!-- Page Specific CSS -->
    <link rel="stylesheet" href="css/quality.css">
</head>
<body>
    <!-- Header (Only include this once) -->
    <?php include 'includes/header.php'; ?>

    <!-- ================= HERO ================= -->
    <section class="quality-hero">
        <div class="quality-container">
            <div class="hero-text">
                <span class="hero-badge"><i class="fa-solid fa-star"></i> Premium Quality</span>
                <h1>Quality You Can Trust</h1>
                <p>
                    GlowCare is committed to providing genuine skincare and beauty products from trusted brands and authorized suppliers. Every order is carefully checked before it reaches your doorstep.
                </p>
                <a href="products.php" class="hero-btn">
                    Shop Now <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="hero-image">
                <img src="images/quality-banner.png" alt="Quality" onerror="this.src='images/no-image.png';">
            </div>
        </div>
    </section>

    <!-- ================= PROMISE ================= -->
    <section class="promise">
        <div class="section-container text-center">
            <h2>Our Quality Promise</h2>
            <p class="section-subtitle">
                We understand that skincare products are important for your daily routine. That's why we carefully source our products, inspect every order, and package each item securely before shipping.
            </p>
        </div>
    </section>

    <!-- ================= FEATURES ================= -->
    <section class="features">
        <div class="section-container">
            <div class="features-grid">
                
                <div class="card">
                    <div class="icon-box"><i class="fa-solid fa-certificate"></i></div>
                    <h3>100% Genuine Products</h3>
                    <p>We source products from trusted brands and authorized suppliers.</p>
                </div>

                <div class="card">
                    <div class="icon-box"><i class="fa-solid fa-box-open"></i></div>
                    <h3>Order Inspection</h3>
                    <p>Every order is checked carefully before packaging and dispatch.</p>
                </div>

                <div class="card">
                    <div class="icon-box"><i class="fa-solid fa-shield-heart"></i></div>
                    <h3>Secure Packaging</h3>
                    <p>Products are packed safely to help prevent damage during transportation.</p>
                </div>

                <div class="card">
                    <div class="icon-box"><i class="fa-solid fa-truck-fast"></i></div>
                    <h3>Reliable Delivery</h3>
                    <p>We partner with reliable courier services for safe and timely delivery.</p>
                </div>

            </div>
        </div>
    </section>

    <!-- ================= PROCESS ================= -->
    <section class="process">
        <div class="section-container">
            <h2 class="text-center mb-5">Our Quality Assurance Process</h2>
            
            <div class="timeline">
                <div class="step">
                    <div class="circle">1</div>
                    <h3>Trusted Brands</h3>
                    <p>We select products from well-known skincare and beauty brands.</p>
                </div>

                <div class="step">
                    <div class="circle">2</div>
                    <h3>Authorized Suppliers</h3>
                    <p>Products are obtained through reliable suppliers whenever possible.</p>
                </div>

                <div class="step">
                    <div class="circle">3</div>
                    <h3>Quality Check</h3>
                    <p>Each order is inspected before packing.</p>
                </div>

                <div class="step">
                    <div class="circle">4</div>
                    <h3>Safe Delivery</h3>
                    <p>Your products are securely packed and shipped.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= COMMITMENT ================= -->
    <section class="commitment">
        <div class="section-container">
            <h2 class="text-center mb-4">Our Commitment</h2>
            <div class="commitment-grid">
                <div><i class="fa-solid fa-check"></i> Genuine Products</div>
                <div><i class="fa-solid fa-check"></i> Secure Packaging</div>
                <div><i class="fa-solid fa-check"></i> Reliable Delivery</div>
                <div><i class="fa-solid fa-check"></i> Customer Satisfaction</div>
            </div>
        </div>
    </section>

    <!-- ================= FAQ ================= -->
    <section class="faq">
        <div class="section-container">
            <h2 class="text-center mb-5">Frequently Asked Questions</h2>
            
            <div class="faq-grid">
                <div class="faq-box">
                    <h3>Are your products original?</h3>
                    <p>Yes. We source products from trusted brands and authorized suppliers.</p>
                </div>

                <div class="faq-box">
                    <h3>Do you inspect products before shipping?</h3>
                    <p>Yes. Every order is checked before packaging.</p>
                </div>

                <div class="faq-box">
                    <h3>How are products packaged?</h3>
                    <p>Products are packed carefully to help protect them during delivery.</p>
                </div>

                <div class="faq-box">
                    <h3>What if my product arrives damaged?</h3>
                    <p>Please contact our support team as soon as possible. We'll review your case and assist according to our return and replacement policy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= BOTTOM CTA ================= -->
    <section class="bottom-cta">
        <div class="section-container">
            <h2>Shop With Confidence</h2>
            <p>Your satisfaction is our priority. Explore our collection of genuine skincare and beauty products.</p>
            <a href="products.php" class="hero-btn">
                Browse Products <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </section>

    <!-- Footer -->
    <?php include "includes/footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>