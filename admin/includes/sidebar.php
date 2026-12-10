<?php

/* =========================================================
   GLOWCARE ADMIN — SIDEBAR
========================================================= */

$current_page = basename($_SERVER['PHP_SELF']);


/* =========================================================
   SETTINGS
========================================================= */

require_once dirname(__DIR__, 2) . '/php/settings.php';

$store_name = get_setting('business_name', 'GlowCare');

$store_logo = get_setting_url('logo', 'images/logo.png');

$show_sidebar_logo = (int) get_setting('show_logo', 1);

$store_name_safe = htmlspecialchars($store_name, ENT_QUOTES, 'UTF-8');
$store_logo_safe = htmlspecialchars($store_logo, ENT_QUOTES, 'UTF-8');


/* =========================================================
   HELPER — is the current page one of these?
========================================================= */

function sidebar_is_active(string $current, array $pages): bool
{
    return in_array($current, $pages, true);
}


/* =========================================================
   NAVIGATION CONFIGURATION
========================================================= */

$nav_sections = [

    'MAIN MENU' => [
        [
            'href'  => 'dashboard.php',
            'icon'  => 'bi-speedometer2',
            'label' => 'Dashboard',
        ],
        [
            'href'  => 'products.php',
            'icon'  => 'bi-box-seam',
            'label' => 'Products',
            'match' => ['products.php', 'edit_product.php', 'add_product.php'],
        ],
        [
            'href'  => 'inventory.php',
            'icon'  => 'bi-boxes',
            'label' => 'Inventory',
        ],
        [
            'href'  => 'categories.php',
            'icon'  => 'bi-grid-fill',
            'label' => 'Categories',
            'match' => ['categories.php', 'add_category.php', 'edit_category.php'],
        ],
    ],

    'SALES & CUSTOMERS' => [
        [
            'href'  => 'orders.php',
            'icon'  => 'bi-cart-check-fill',
            'label' => 'Orders',
        ],
        [
            'href'  => 'cancellation_requests.php',
            'icon'  => 'bi-x-circle-fill',
            'label' => 'Cancellation Requests',
        ],
        [
            'href'  => 'delivery_partners.php',
            'icon'  => 'bi-truck',
            'label' => 'Staff & Delivery',
        ],
        [
            'href'  => 'users.php',
            'icon'  => 'bi-people-fill',
            'label' => 'Customers',
        ],
        [
            'href'  => 'reviews.php',
            'icon'  => 'bi-star-fill',
            'label' => 'Reviews',
        ],
    ],

    'COMMUNICATION' => [
        [
            'href'  => 'newsletter.php',
            'icon'  => 'bi-envelope-paper-fill',
            'label' => 'Newsletter',
        ],
        [
            'href'  => 'contact_messages.php',
            'icon'  => 'bi-chat-left-text-fill',
            'label' => 'Messages',
            'match' => ['contact_messages.php', 'messages.php'],
        ],
    ],

    'REPORTS & SETTINGS' => [
        [
            'href'  => 'analytics.php',
            'icon'  => 'bi-bar-chart-fill',
            'label' => 'Analytics',
        ],
        [
            'href'  => 'bill_settings.php',
            'icon'  => 'bi-receipt-cutoff',
            'label' => 'Bill Settings',
        ],
        [
            'href'  => 'reports.php',
            'icon'  => 'bi-file-earmark-bar-graph-fill',
            'label' => 'Reports',
        ],
        [
            'href'  => 'revenue.php', // Note: fixed href to prevent duplicate reports.php
            'icon'  => 'bi-currency-dollar',
            'label' => 'Revenue',
        ],
        [
            'href'  => 'settings.php',
            'icon'  => 'bi-gear-fill',
            'label' => 'Settings',
        ],
    ],
];

?>


<aside class="admin-sidebar" id="adminSidebar">


    <!-- =====================================================
         BRAND
    ====================================================== -->

    <div class="admin-sidebar-brand">

        <a href="dashboard.php" class="admin-brand-link">

            <?php if ($show_sidebar_logo === 1): ?>

                <div class="admin-brand-logo">

                    <img
                        src="<?= $store_logo_safe ?>"
                        alt="<?= $store_name_safe ?>"
                        onerror="this.onerror=null;this.style.display='none';"
                    >

                </div>

            <?php endif; ?>


            <div class="admin-brand-text">

                <strong><?= $store_name_safe ?></strong>

                <small>ADMIN PANEL</small>

            </div>

        </a>

    </div>


    <!-- =====================================================
         NAV
    ====================================================== -->

    <nav class="admin-sidebar-nav">


        <?php foreach ($nav_sections as $section_title => $links): ?>

            <div class="admin-nav-section">

                <div class="admin-nav-section-title">
                    <?= htmlspecialchars($section_title); ?>
                </div>


                <?php foreach ($links as $link): ?>

                    <?php

                    $match_pages = $link['match'] ?? [$link['href']];

                    $is_active = sidebar_is_active(
                        $current_page,
                        $match_pages
                    );

                    ?>

                    <a
                        href="<?= htmlspecialchars($link['href']); ?>"
                        class="admin-nav-link <?= $is_active ? 'active' : ''; ?>"
                        title="<?= htmlspecialchars($link['label']); ?>"
                    >

                        <i class="bi <?= htmlspecialchars($link['icon']); ?>"></i>

                        <span><?= htmlspecialchars($link['label']); ?></span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>


    </nav>


    <!-- =====================================================
         LOGOUT
    ====================================================== -->

    <div class="admin-sidebar-footer">

        <a href="Adminlogout.php" class="admin-logout-link">

            <i class="bi bi-box-arrow-right"></i>

            <span>Logout</span>

        </a>

    </div>


</aside>


<div class="admin-sidebar-overlay" id="sidebarOverlay"></div>