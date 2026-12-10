<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   CENTRAL SETTINGS
   File:
   /ecommerce_store/php/settings.php
========================================================= */

require_once __DIR__ . '/../php/settings.php';


/* =========================================================
   SITE BASE URL
========================================================= */

$siteBase = '/ecommerce_store/';


/* =========================================================
   STORE SETTINGS
========================================================= */

$storeName = get_setting(
    'business_name',
    'GlowCare'
);

$storeLogo = get_setting_url(
    'logo',
    'images/logo.png'
);


/*
 * DISPLAY SETTING
 *
 * This reads the Show Logo value from bill_settings.
 *
 * 1 = show logo
 * 0 = hide logo
 */

$showHeaderLogo = (int) get_setting(
    'show_logo',
    1
);


$storeTagline = 'Skincare & Beauty';


/* =========================================================
   SAFE OUTPUT
========================================================= */

if (!function_exists('header_e')) {

    function header_e($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

?>


<!-- =====================================================
     TOP BAR
====================================================== -->

<div class="top-bar">

    <div class="top-container">

        <span>
            🚚 Free Delivery on orders over NPR 2,999
        </span>

        <span>
            🌿 100% Natural Skincare
        </span>

    </div>

</div>


<!-- =====================================================
     MAIN HEADER
====================================================== -->

<header class="main-header">

    <div class="header-container">


        <!-- =================================================
             LOGO / STORE NAME
        ================================================== -->

        <a
            href="<?= header_e($siteBase) ?>index.php"
            class="logo"
        >

            <?php if ($showHeaderLogo === 1): ?>

                <img
                    src="<?= header_e($storeLogo) ?>"
                    alt="<?= header_e($storeName) ?>"
                    onerror="this.onerror=null;this.src='<?= header_e($siteBase) ?>images/logo.png';"
                >

            <?php endif; ?>


            <div class="logo-text">

                <h2>
                    <?= header_e($storeName) ?>
                </h2>

                <p>
                    <?= header_e($storeTagline) ?>
                </p>

            </div>

        </a>


        <!-- =================================================
             MAIN NAVIGATION
        ================================================== -->

        <nav class="main-nav">


            <!-- HOME -->

            <a
                href="<?= header_e($siteBase) ?>index.php"
            >

                <i class="bi bi-house-door"></i>

                <span>
                    Home
                </span>

            </a>


            <!-- =================================================
                 SHOP DROPDOWN
            ================================================== -->

            <div
                class="shop-menu"
                id="shopMenu"
            >

                <button
                    type="button"
                    class="shop-btn"
                    id="shopBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                >

                    <i class="bi bi-bag"></i>

                    <span>
                        Shop
                    </span>

                    <i class="bi bi-chevron-down shop-arrow"></i>

                </button>


                <div
                    class="shop-dropdown"
                    id="shopDropdown"
                >

                    <!-- ALL PRODUCTS -->

                    <a
                        href="<?= header_e($siteBase) ?>products.php"
                    >

                        <i class="bi bi-bag"></i>

                        <span>
                            All Products
                        </span>

                    </a>


                    <!-- CATEGORIES -->

                    <a
                        href="<?= header_e($siteBase) ?>categories.php"
                    >

                        <i class="bi bi-grid"></i>

                        <span>
                            Categories
                        </span>

                    </a>


                    <!-- SKIN CARE FINDER -->

                    <a
                        href="<?= header_e($siteBase) ?>skincare_finder.php"
                        class="finder-link"
                    >

                        <i class="bi bi-stars"></i>

                        <span>
                            Skin Care Finder
                        </span>

                    </a>

                </div>

            </div>


            <!-- ABOUT -->

            <a
                href="<?= header_e($siteBase) ?>about.php"
            >

                <i class="bi bi-info-circle"></i>

                <span>
                    About
                </span>

            </a>


            <!-- CONTACT -->

            <a
                href="<?= header_e($siteBase) ?>contact.php"
            >

                <i class="bi bi-envelope"></i>

                <span>
                    Contact
                </span>

            </a>

        </nav>


        <!-- =================================================
             RIGHT SIDE
        ================================================== -->

        <div class="header-right">


            <!-- CART -->

            <a
                href="<?= header_e($siteBase) ?>cart.php"
                class="header-cart-btn"
                title="Cart"
            >

                <i class="bi bi-cart3"></i>

                <span>
                    Cart
                </span>

            </a>


            <!-- BUY LATER -->

            <a
                href="<?= header_e($siteBase) ?>buy_later.php"
                class="header-buy-later-btn"
                title="Buy Later"
            >

                <i class="bi bi-heart-fill"></i>

                <span>
                    Buy Later
                </span>

            </a>


            <!-- =================================================
                 LOGGED-IN USER
            ================================================== -->

            <?php if (isset($_SESSION['user_id'])): ?>

                <div
                    class="user-menu"
                    id="userMenu"
                >

                    <button
                        type="button"
                        class="user-btn"
                        id="userBtn"
                        aria-expanded="false"
                        aria-haspopup="true"
                    >

                        <span class="user-btn-icon">
                            <i class="bi bi-person-fill"></i>
                        </span>

                        <span class="user-name">
                            <?= header_e(
                                $_SESSION['user_name'] ?? 'Account'
                            ) ?>
                        </span>

                        <i class="bi bi-chevron-down user-arrow"></i>

                    </button>


                    <!-- USER DROPDOWN -->

                    <div
                        class="user-dropdown"
                        id="userDropdown"
                    >

                        <!-- PROFILE -->

                        <a
                            href="<?= header_e($siteBase) ?>profile.php"
                        >

                            <i class="bi bi-person"></i>

                            <span>
                                My Profile
                            </span>

                        </a>


                        <!-- NOTIFICATIONS -->

                        <a
                            href="<?= header_e($siteBase) ?>notifications.php"
                        >

                            <i class="bi bi-bell"></i>

                            <span>
                                Notifications
                            </span>

                        </a>


                        <!-- MY ORDERS -->

                        <a
                            href="<?= header_e($siteBase) ?>my_orders.php"
                        >

                            <i class="bi bi-box-seam"></i>

                            <span>
                                My Orders
                            </span>

                        </a>


                        <!-- MY CANCELLATIONS -->

                        <a
                            href="<?= header_e($siteBase) ?>my_cancellations.php"
                        >

                            <i class="bi bi-x-circle"></i>

                            <span>
                                My Cancellations
                            </span>

                        </a>


                        <!-- LOGOUT -->

                        <a
                            href="<?= header_e($siteBase) ?>logout.php"
                            class="logout-link"
                        >

                            <i class="bi bi-box-arrow-right"></i>

                            <span>
                                Logout
                            </span>

                        </a>

                    </div>

                </div>


            <?php else: ?>


                <!-- GUEST -->

                <a
                    href="<?= header_e($siteBase) ?>login.php"
                    class="header-login-btn"
                >
                    Login
                </a>


                <a
                    href="<?= header_e($siteBase) ?>register.php"
                    class="header-register-btn"
                >
                    Register
                </a>


            <?php endif; ?>


            <!-- ADMIN -->

            <a
                href="<?= header_e($siteBase) ?>admin/Adminlogin.php"
                class="header-admin-btn"
            >
                Admin
            </a>

        </div>

    </div>

</header>


<!-- =====================================================
     SHOP + USER DROPDOWN JAVASCRIPT
===================================================== -->

<script>

(function () {

    "use strict";


    /* =================================================
       ELEMENTS
    ================================================= */

    const shopMenu =
        document.getElementById("shopMenu");

    const shopBtn =
        document.getElementById("shopBtn");

    const shopDropdown =
        document.getElementById("shopDropdown");

    const userMenu =
        document.getElementById("userMenu");

    const userBtn =
        document.getElementById("userBtn");

    const userDropdown =
        document.getElementById("userDropdown");


    /* =================================================
       CLOSE SHOP
    ================================================= */

    function closeShop() {

        if (!shopMenu) {
            return;
        }

        shopMenu.classList.remove("active");

        if (shopBtn) {

            shopBtn.setAttribute(
                "aria-expanded",
                "false"
            );

        }

    }


    /* =================================================
       CLOSE USER
    ================================================= */

    function closeUser() {

        if (!userMenu) {
            return;
        }

        userMenu.classList.remove("active");

        if (userBtn) {

            userBtn.setAttribute(
                "aria-expanded",
                "false"
            );

        }

    }


    /* =================================================
       SHOP DROPDOWN
    ================================================= */

    if (
        shopBtn &&
        shopMenu &&
        shopDropdown
    ) {

        shopBtn.addEventListener(
            "click",
            function (event) {

                event.preventDefault();
                event.stopPropagation();

                const isOpen =
                    shopMenu.classList.contains("active");

                closeUser();

                if (isOpen) {

                    closeShop();

                } else {

                    shopMenu.classList.add("active");

                    shopBtn.setAttribute(
                        "aria-expanded",
                        "true"
                    );

                }

            }
        );


        shopDropdown.addEventListener(
            "click",
            function (event) {

                event.stopPropagation();

            }
        );

    }


    /* =================================================
       USER DROPDOWN
    ================================================= */

    if (
        userBtn &&
        userMenu &&
        userDropdown
    ) {

        userBtn.addEventListener(
            "click",
            function (event) {

                event.preventDefault();
                event.stopPropagation();

                const isOpen =
                    userMenu.classList.contains("active");

                closeShop();

                if (isOpen) {

                    closeUser();

                } else {

                    userMenu.classList.add("active");

                    userBtn.setAttribute(
                        "aria-expanded",
                        "true"
                    );

                }

            }
        );


        userDropdown.addEventListener(
            "click",
            function (event) {

                event.stopPropagation();

            }
        );

    }


    /* =================================================
       CLOSE OUTSIDE
    ================================================= */

    document.addEventListener(
        "click",
        function (event) {

            if (
                shopMenu &&
                !shopMenu.contains(event.target)
            ) {

                closeShop();

            }

            if (
                userMenu &&
                !userMenu.contains(event.target)
            ) {

                closeUser();

            }

        }
    );


    /* =================================================
       ESCAPE
    ================================================= */

    document.addEventListener(
        "keydown",
        function (event) {

            if (event.key === "Escape") {

                closeShop();
                closeUser();

            }

        }
    );

})();

</script>