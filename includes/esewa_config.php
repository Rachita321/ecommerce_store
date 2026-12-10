<?php
/* =========================================================
   ESEWA CONFIGURATION
   Test credentials below — replace with LIVE credentials
   from your eSewa merchant panel before going live.
========================================================= */

return [

    // ---- TEST (sandbox) ----
    'product_code' => 'EPAYTEST',
    'secret_key'   => '8gBm/:&EnhH.1/q',
    'endpoint'     => 'https://rc-epay.esewa.com.np/api/epay/main/v2/form',
    'status_url'   => 'https://rc.esewa.com.np/api/epay/transaction/status/',

    // ---- LIVE (uncomment + fill when going live) ----
    // 'product_code' => 'YOUR_LIVE_PRODUCT_CODE',
    // 'secret_key'   => 'YOUR_LIVE_SECRET_KEY',
    // 'endpoint'     => 'https://epay.esewa.com.np/api/epay/main/v2/form',
    // 'status_url'   => 'https://epay.esewa.com.np/api/epay/transaction/status/',

    // Where eSewa sends the user back to. MUST be absolute URLs
    // and MUST match your domain exactly.
    // FIXED: Changed 'glowcare' to 'ecommerce_store' to match your actual folder
    'success_url' => 'http://localhost/ecommerce_store/php/esewa_success.php',
    'failure_url' => 'http://localhost/ecommerce_store/php/esewa_failure.php',
];