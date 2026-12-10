<?php
/**
 * GlowCare Footer
 * Location: /includes/footer.php
 */

require_once __DIR__ . '/../php/settings.php';

/* =========================================================
   BUSINESS SETTINGS
========================================================= */

$businessName = get_setting('business_name', 'GlowCare');
$phone        = get_setting('phone', '+977-9767573634');
$email        = get_setting('email', 'support@glowcare.com');
$address      = get_setting('address', 'Kathmandu, Nepal');

$logoUrl = get_setting_url(
    'logo',
    'images/logo.png'
);

/* =========================================================
   HELPERS
========================================================= */

$phoneClean = preg_replace('/[^0-9+]/', '', $phone);

$whatsappNumber = preg_replace('/[^0-9]/', '', $phone);

if (empty($whatsappNumber)) {
    $whatsappNumber = '9779767573634';
}
?>

<footer class="gc-footer">

    <!-- =====================================================
         FOOTER MAIN
    ====================================================== -->
    <div class="gc-footer-main">

        <div class="gc-footer-container">

            <!-- =================================================
                 BRAND COLUMN
            ================================================== -->
            <div class="gc-footer-brand">

                <a href="index.php" class="gc-footer-logo">

                    <?php if (
                        (int) get_setting('show_logo', 1) === 1 &&
                        !empty($logoUrl)
                    ): ?>

                        <img
                            src="<?= gc_e($logoUrl) ?>"
                            alt="<?= gc_e($businessName) ?> Logo"
                        >

                    <?php else: ?>

                        <span class="gc-logo-icon">
                            <i class="bi bi-flower1"></i>
                        </span>

                    <?php endif; ?>

                    <span class="gc-footer-brand-name">
                        <?= gc_e($businessName) ?>
                    </span>

                </a>

                <p class="gc-footer-description">
                    Discover carefully selected skincare and beauty products
                    designed to help you care for your skin with confidence.
                </p>

                <!-- Trust -->
                <div class="gc-footer-trust">

                    <div class="gc-trust-item">
                        <span class="gc-trust-icon">
                            <i class="bi bi-patch-check-fill"></i>
                        </span>

                        <div>
                            <strong>Quality Assured</strong>
                            <small>Carefully selected products</small>
                        </div>
                    </div>

                    <div class="gc-trust-item">
                        <span class="gc-trust-icon">
                            <i class="bi bi-truck"></i>
                        </span>

                        <div>
                            <strong>Reliable Delivery</strong>
                            <small>Across Nepal</small>
                        </div>
                    </div>

                </div>

                <!-- Social -->
                <div class="gc-footer-social">

                    <span>Follow us</span>

                    <div class="gc-social-list">

                        <a
                            href="https://www.facebook.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Facebook"
                        >
                            <i class="bi bi-facebook"></i>
                        </a>

                        <a
                            href="https://www.instagram.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram"
                        >
                            <i class="bi bi-instagram"></i>
                        </a>

                        <a
                            href="https://wa.me/<?= gc_e($whatsappNumber) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="WhatsApp"
                        >
                            <i class="bi bi-whatsapp"></i>
                        </a>

                        <a
                            href="https://www.tiktok.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="TikTok"
                        >
                            <i class="bi bi-tiktok"></i>
                        </a>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 EXPLORE
            ================================================== -->
            <div class="gc-footer-column">

                <h3>
                    <span class="gc-heading-icon">
                        <i class="bi bi-compass"></i>
                    </span>
                    Explore
                </h3>

                <ul>

                    <li>
                        <a href="index.php">
                            <i class="bi bi-chevron-right"></i>
                            Home
                        </a>
                    </li>

                    <li>
                        <a href="products.php">
                            <i class="bi bi-chevron-right"></i>
                            Shop
                        </a>
                    </li>

                    <li>
                        <a href="categories.php">
                            <i class="bi bi-chevron-right"></i>
                            Categories
                        </a>
                    </li>

                    <li>
                        <a href="skincare_finder.php">
                            <i class="bi bi-chevron-right"></i>
                            Skin Care Finder
                        </a>
                    </li>

                    <li>
                        <a href="about.php">
                            <i class="bi bi-chevron-right"></i>
                            About Us
                        </a>
                    </li>

                    <li>
                        <a href="contact.php">
                            <i class="bi bi-chevron-right"></i>
                            Contact
                        </a>
                    </li>

                </ul>

            </div>


            <!-- =================================================
                 CUSTOMER CARE
            ================================================== -->
            <div class="gc-footer-column">

                <h3>
                    <span class="gc-heading-icon">
                        <i class="bi bi-person-heart"></i>
                    </span>
                    Customer Care
                </h3>

                <ul>

                    <li>
                        <a href="my_orders.php">
                            <i class="bi bi-chevron-right"></i>
                            My Orders
                        </a>
                    </li>

                    <li>
                        <a href="cart.php">
                            <i class="bi bi-chevron-right"></i>
                            Shopping Cart
                        </a>
                    </li>

                    <li>
                        <a href="buy_later.php">
                            <i class="bi bi-chevron-right"></i>
                            Buy Later
                        </a>
                    </li>

                    <li>
                        <a href="profile.php">
                            <i class="bi bi-chevron-right"></i>
                            My Profile
                        </a>
                    </li>

                    <li>
                        <a href="contact.php">
                            <i class="bi bi-chevron-right"></i>
                            Help & Support
                        </a>
                    </li>

                      <!-- STAFF LOGIN -->
    <li>
        <a href="staff/login.php">
            <i class="bi bi-person-badge"></i>
            Staff Login
        </a>
    </li>

                    <li>
                        <a href="quality.php">
                            <i class="bi bi-chevron-right"></i>
                            Product Quality
                        </a>
                    </li>

                </ul>

            </div>


            <!-- =================================================
                 CONTACT
            ================================================== -->
            <div class="gc-footer-column gc-footer-contact">

                <h3>
                    <span class="gc-heading-icon">
                        <i class="bi bi-chat-heart"></i>
                    </span>
                    Get in Touch
                </h3>

                <div class="gc-contact-list">

                    <?php if (!empty($address)): ?>

                        <div class="gc-contact-item">

                            <span class="gc-contact-icon">
                                <i class="bi bi-geo-alt-fill"></i>
                            </span>

                            <div>
                                <small>Visit Us</small>
                                <p><?= gc_e($address) ?></p>
                            </div>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($phone)): ?>

                        <div class="gc-contact-item">

                            <span class="gc-contact-icon">
                                <i class="bi bi-telephone-fill"></i>
                            </span>

                            <div>
                                <small>Call Us</small>

                                <p>
                                    <a href="tel:<?= gc_e($phoneClean) ?>">
                                        <?= gc_e($phone) ?>
                                    </a>
                                </p>

                            </div>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($email)): ?>

                        <div class="gc-contact-item">

                            <span class="gc-contact-icon">
                                <i class="bi bi-envelope-fill"></i>
                            </span>

                            <div>
                                <small>Email Us</small>

                                <p>
                                    <a href="mailto:<?= gc_e($email) ?>">
                                        <?= gc_e($email) ?>
                                    </a>
                                </p>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- WhatsApp -->
                <a
                    href="https://wa.me/<?= gc_e($whatsappNumber) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="gc-whatsapp"
                >
                    <span>
                        <i class="bi bi-whatsapp"></i>
                    </span>

                    <div>
                        <strong>Chat with us</strong>
                        <small>We're happy to help</small>
                    </div>

                    <i class="bi bi-arrow-up-right ms-auto"></i>
                </a>

            </div>

        </div>

    </div>


    <!-- =====================================================
         FEATURES BAR
    ====================================================== -->
    <div class="gc-footer-features">

        <div class="gc-footer-container gc-features-grid">

            <div class="gc-feature">

                <span class="gc-feature-icon">
                    <i class="bi bi-truck"></i>
                </span>

                <div>
                    <strong>Fast Delivery</strong>
                    <small>Across Nepal</small>
                </div>

            </div>


            <div class="gc-feature">

                <span class="gc-feature-icon">
                    <i class="bi bi-patch-check"></i>
                </span>

                <div>
                    <strong>Quality Products</strong>
                    <small>Carefully selected</small>
                </div>

            </div>


            <div class="gc-feature">

                <span class="gc-feature-icon">
                    <i class="bi bi-shield-check"></i>
                </span>

                <div>
                    <strong>Secure Shopping</strong>
                    <small>Safe & reliable</small>
                </div>

            </div>


            <div class="gc-feature">

                <span class="gc-feature-icon">
                    <i class="bi bi-headset"></i>
                </span>

                <div>
                    <strong>Customer Support</strong>
                    <small>Here when you need us</small>
                </div>

            </div>

        </div>

    </div>


    <!-- =====================================================
         FOOTER BOTTOM
    ====================================================== -->
    <div class="gc-footer-bottom">

        <div class="gc-footer-container gc-footer-bottom-inner">

            <p>
                © <?= date('Y') ?>
                <strong><?= gc_e($businessName) ?></strong>.
                All Rights Reserved.
            </p>

            <div class="gc-footer-bottom-links">

                <a href="about.php">About</a>

                <span>•</span>

                <a href="contact.php">Help & Support</a>

                <span>•</span>

                <a href="products.php">Shop</a>

            </div>

            <div class="gc-footer-made">

                <i class="bi bi-flower1"></i>

                <span>Skincare made simple.</span>

            </div>

        </div>

    </div>

</footer>