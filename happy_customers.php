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
    <title>Happy Customers | GlowCare</title>

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">

    <!-- Core CSS -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/footer.css">
    
    <!-- Happy Customers CSS -->
    <link rel="stylesheet" href="css/happy_customers.css">
</head>

<body>

    <?php include "includes/header.php"; ?>

    <!-- ================= HERO ================= -->
    <section class="hc-hero">
        <div class="hc-container">
            <div class="hc-hero-text">
                <span class="hc-badge">❤️ Trusted Across Nepal</span>
                <h1>Our Happy Customers</h1>
                <p>
                    Thousands of customers trust GlowCare for genuine skincare and beauty products. Every order is packed with care and delivered with confidence.
                </p>
                <div class="hc-buttons">
                    <a href="products.php" class="btn-primary">Shop Now</a>
                    <a href="contact.php" class="btn-outline">Contact Us</a>
                </div>
            </div>
            <div class="hc-hero-image">
                <img src="images/happy-customers.png" alt="Happy Customers" onerror="this.src='images/no-image.png';">
            </div>
        </div>
    </section>

    <!-- ================= STATS ================= -->
    <section class="hc-stats">
        <div class="hc-stats-box">
            <div class="hc-stat">
                <i class="fa-solid fa-heart"></i>
                <h2>100%</h2>
                <p>Genuine Products</p>
            </div>
            <div class="hc-stat">
                <i class="fa-solid fa-box"></i>
                <h2>Secure</h2>
                <p>Packaging</p>
            </div>
            <div class="hc-stat">
                <i class="fa-solid fa-truck-fast"></i>
                <h2>Fast</h2>
                <p>Delivery</p>
            </div>
            <div class="hc-stat">
                <i class="fa-solid fa-headset"></i>
                <h2>24/7</h2>
                <p>Customer Support</p>
            </div>
        </div>
    </section>

    <!-- ================= WHY CHOOSE US ================= -->
    <section class="hc-section">
        <div class="hc-container">
            <div class="hc-title">
                <h2>Why Customers Love GlowCare</h2>
                <p>We work hard to provide a shopping experience that's simple, safe and enjoyable for every customer.</p>
            </div>

            <div class="hc-grid-4">
                <div class="hc-card">
                    <div class="hc-icon"><i class="fa-solid fa-certificate"></i></div>
                    <h3>Authentic Products</h3>
                    <p>We carefully source skincare and beauty products from trusted brands and suppliers.</p>
                </div>
                <div class="hc-card">
                    <div class="hc-icon"><i class="fa-solid fa-box-open"></i></div>
                    <h3>Careful Packaging</h3>
                    <p>Every order is securely packed to help protect your products during delivery.</p>
                </div>
                <div class="hc-card">
                    <div class="hc-icon"><i class="fa-solid fa-truck"></i></div>
                    <h3>Reliable Delivery</h3>
                    <p>Fast and dependable delivery across Nepal with trusted courier partners.</p>
                </div>
                <div class="hc-card">
                    <div class="hc-icon"><i class="fa-solid fa-comments"></i></div>
                    <h3>Friendly Support</h3>
                    <p>Our team is always ready to answer your questions and help with your orders.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= TESTIMONIALS ================= -->
    <section class="hc-testimonials">
        <div class="hc-container">
            <div class="hc-title">
                <h2>What Our Customers Say</h2>
                <p>Real experiences shared by customers who chose GlowCare.</p>
            </div>

            <div class="hc-grid-3">
                <div class="hc-testimonial">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    </div>
                    <p>"I received my skincare products quickly and everything was genuine. The packaging was excellent and customer support answered all my questions."</p>
                    <div class="hc-user">
                        <img src="images/customer1.jpg" alt="Priya" onerror="this.src='images/no-image.png';">
                        <div>
                            <h4>Priya Sharma</h4>
                            <span>Kathmandu</span>
                        </div>
                    </div>
                </div>

                <div class="hc-testimonial">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    </div>
                    <p>"GlowCare has become my favourite online skincare store. Products are authentic and delivery is always on time."</p>
                    <div class="hc-user">
                        <img src="images/customer2.jpg" alt="Anisha" onerror="this.src='images/no-image.png';">
                        <div>
                            <h4>Anisha Rai</h4>
                            <span>Pokhara</span>
                        </div>
                    </div>
                </div>

                <div class="hc-testimonial">
                    <div class="stars">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    </div>
                    <p>"Shopping with GlowCare was simple and secure. My order arrived safely and the products were exactly as described."</p>
                    <div class="hc-user">
                        <img src="images/customer3.jpg" alt="Suman" onerror="this.src='images/no-image.png';">
                        <div>
                            <h4>Suman Thapa</h4>
                            <span>Lalitpur</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= PROMISE ================= -->
    <section class="hc-promise">
        <div class="hc-container">
            <div class="hc-title">
                <h2>Our Promise to Every Customer</h2>
                <p>Every order receives the same level of care and attention.</p>
            </div>

            <div class="hc-grid-promise">
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Genuine Products</div>
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Trusted Brands</div>
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Safe Packaging</div>
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Reliable Delivery</div>
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Secure Payments</div>
                <div class="hc-promise-item"><i class="fa-solid fa-circle-check"></i> Friendly Support</div>
            </div>
        </div>
    </section>

    <!-- ================= FAQ ================= -->
    <section class="hc-faq">
        <div class="hc-container">
            <div class="hc-title">
                <h2>Frequently Asked Questions</h2>
            </div>

            <div class="hc-faq-box">
                <div class="hc-faq-item">
                    <h4><i class="fa-solid fa-circle-question"></i> Are your products genuine?</h4>
                    <p>Yes. GlowCare carefully sources skincare and beauty products from trusted brands and suppliers.</p>
                </div>
                <div class="hc-faq-item">
                    <h4><i class="fa-solid fa-circle-question"></i> Do you deliver across Nepal?</h4>
                    <p>Yes. We work with reliable delivery partners to serve customers throughout Nepal.</p>
                </div>
                <div class="hc-faq-item">
                    <h4><i class="fa-solid fa-circle-question"></i> What if my product is damaged?</h4>
                    <p>Contact our support team as soon as possible. We'll review your request according to our return and replacement policy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= CTA ================= -->
    <section class="hc-cta">
        <div class="hc-container">
            <h2>Become Our Next Happy Customer</h2>
            <p>Discover authentic skincare and beauty products that customers across Nepal trust and love.</p>
            <a href="products.php" class="btn-primary">Browse Products</a>
        </div>
    </section>

    <?php include "includes/footer.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>