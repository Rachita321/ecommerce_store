<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$page = "bill";
$pageTitle = "Bill Settings";

/* =========================================================
   GET BILL SETTINGS
========================================================= */

$result = mysqli_query(
    $conn,
    "SELECT *
     FROM bill_settings
     WHERE id = 1
     LIMIT 1"
);

$settings = $result ? mysqli_fetch_assoc($result) : null;

/* =========================================================
   DEFAULT VALUES
========================================================= */

$businessName = $settings['business_name'] ?? 'GlowCare Pvt. Ltd.';
$logo = $settings['logo'] ?? '';
$phone = $settings['phone'] ?? '';
$email = $settings['email'] ?? '';
$website = $settings['website'] ?? '';
$vatNumber = $settings['vat_number'] ?? '';
$address = $settings['address'] ?? '';

$invoicePrefix = trim($settings['invoice_prefix'] ?? 'INV-');

if ($invoicePrefix === '' || preg_match('/\d/', $invoicePrefix)) {
    $invoicePrefix = 'INV-';
}

$currency = $settings['currency'] ?? 'NPR';

$currencySymbol = trim($settings['currency_symbol'] ?? '');

if ($currencySymbol === '' || preg_match('/\d/', $currencySymbol)) {

    switch ($currency) {

        case 'USD':
            $currencySymbol = '$';
            break;

        case 'INR':
            $currencySymbol = '₹';
            break;

        case 'NPR':
        default:
            $currencySymbol = 'Rs.';
            break;
    }
}

$taxRate = $settings['tax_rate'] ?? '13';
$deliveryCharge = $settings['delivery_charge'] ?? '0';

$footerMessage = $settings['footer_message']
    ?? 'Thank you for shopping with GlowCare!';

/* =========================================================
   DISCOUNT SETTING
========================================================= */

$showDiscount = isset($settings['show_discount'])
    ? (int)$settings['show_discount']
    : 1;

/* =========================================================
   LOGO PREVIEW PATH
========================================================= */

$logoPreviewPath = '';

if (!empty($logo)) {

    $logoPreviewPath = '../' . ltrim($logo, '/');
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

    <title>Bill Settings | GlowCare Admin</title>

    <!-- =========================================================
         ADMIN CORE STYLES
    ========================================================== -->

    <link
        rel="stylesheet"
        href="css/admin.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-sidebar.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-header.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-topbar.css"
    >

    <!-- =========================================================
         PAGE-SPECIFIC STYLES
    ========================================================== -->

    <link
        rel="stylesheet"
        href="css/bill_settings.css"
    >

    <!-- =========================================================
         ICONS
    ========================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

</head>

<body>

<?php include "includes/sidebar.php"; ?>

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="bill-container">

            <!-- =====================================================
                 PAGE HEADER
            ====================================================== -->

            <div class="bill-page-header">

                <div>

                    <h1>
                        <i class="bi bi-receipt-cutoff"></i>
                        Bill Settings
                    </h1>

                    <p>
                        Manage the information displayed on your GlowCare invoices.
                    </p>

                </div>

            </div>


            <!-- =====================================================
                 SUCCESS MESSAGE
            ====================================================== -->

            <?php if (isset($_GET['success'])): ?>

                <div class="bill-success">

                    <i class="bi bi-check-circle-fill"></i>

                    <span>
                        <?= htmlspecialchars($_GET['success']); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- =====================================================
                 ERROR MESSAGE
            ====================================================== -->

            <?php if (isset($_GET['error'])): ?>

                <div class="bill-error">

                    <i class="bi bi-exclamation-circle-fill"></i>

                    <span>
                        <?= htmlspecialchars($_GET['error']); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- =====================================================
                 SETTINGS CARD
            ====================================================== -->

            <div class="bill-settings-card">

                <div class="bill-card-header">

                    <div class="bill-card-icon">
                        <i class="bi bi-building"></i>
                    </div>

                    <div>

                        <h2>Business Information</h2>

                        <p>
                            Enter the details that will appear on your bills and invoices.
                        </p>

                    </div>

                </div>


                <!-- =================================================
                     FORM
                ================================================== -->

                <form
                    action="save_bill_settings.php"
                    method="POST"
                    enctype="multipart/form-data"
                    class="bill-form"
                >

                    <!-- BUSINESS NAME -->

                    <div class="bill-form-group">

                        <label for="business_name">
                            Business Name
                        </label>

                        <input
                            type="text"
                            id="business_name"
                            name="business_name"
                            value="<?= htmlspecialchars($businessName); ?>"
                            placeholder="Enter business name"
                            required
                        >

                    </div>


                    <!-- LOGO -->

                    <div class="bill-form-group">

                        <label for="logo">
                            Business Logo
                        </label>

                        <div class="logo-upload-area">

                            <input
                                type="file"
                                id="logo"
                                name="logo"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small>
                                JPG, JPEG, PNG or WEBP.
                                Maximum size: 2 MB.
                                Recommended size: 150 × 150 px.
                            </small>

                        </div>


                        <?php if (!empty($logo) && !empty($logoPreviewPath)): ?>

                            <div class="logo-preview">

                                <img
                                    src="<?= htmlspecialchars($logoPreviewPath); ?>"
                                    alt="Business Logo"
                                    onerror="this.parentElement.style.display='none';"
                                >

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- PHONE + EMAIL -->

                    <div class="bill-form-row">

                        <div class="bill-form-group">

                            <label for="phone">
                                Phone
                            </label>

                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                value="<?= htmlspecialchars($phone); ?>"
                                placeholder="+977-98XXXXXXXX"
                            >

                        </div>


                        <div class="bill-form-group">

                            <label for="email">
                                Email
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($email); ?>"
                                placeholder="info@glowcare.com"
                            >

                        </div>

                    </div>


                    <!-- WEBSITE + VAT -->

                    <div class="bill-form-row">

                        <div class="bill-form-group">

                            <label for="website">
                                Website
                            </label>

                            <input
                                type="text"
                                id="website"
                                name="website"
                                value="<?= htmlspecialchars($website); ?>"
                                placeholder="www.glowcare.com"
                            >

                        </div>


                        <div class="bill-form-group">

                            <label for="vat_number">
                                VAT Number
                            </label>

                            <input
                                type="text"
                                id="vat_number"
                                name="vat_number"
                                value="<?= htmlspecialchars($vatNumber); ?>"
                                placeholder="Enter VAT number"
                            >

                        </div>

                    </div>


                    <!-- ADDRESS -->

                    <div class="bill-form-group">

                        <label for="address">
                            Business Address
                        </label>

                        <textarea
                            id="address"
                            name="address"
                            placeholder="Enter business address"
                        ><?= htmlspecialchars($address); ?></textarea>

                    </div>


                    <!-- INVOICE PREFIX + CURRENCY -->

                    <div class="bill-form-row">

                        <div class="bill-form-group">

                            <label for="invoice_prefix">
                                Invoice Prefix
                            </label>

                            <input
                                type="text"
                                id="invoice_prefix"
                                name="invoice_prefix"
                                value="<?= htmlspecialchars($invoicePrefix); ?>"
                                placeholder="INV-"
                                maxlength="20"
                            >

                            <small class="field-help">
                                Example: INV-1001
                            </small>

                        </div>


                        <div class="bill-form-group">

                            <label for="currency">
                                Currency
                            </label>

                            <select
                                id="currency"
                                name="currency"
                            >

                                <option
                                    value="NPR"
                                    <?= $currency === 'NPR' ? 'selected' : ''; ?>
                                >
                                    NPR - Nepalese Rupee
                                </option>

                                <option
                                    value="USD"
                                    <?= $currency === 'USD' ? 'selected' : ''; ?>
                                >
                                    USD - US Dollar
                                </option>

                                <option
                                    value="INR"
                                    <?= $currency === 'INR' ? 'selected' : ''; ?>
                                >
                                    INR - Indian Rupee
                                </option>

                            </select>

                        </div>

                    </div>


                    <!-- CURRENCY SYMBOL + TAX -->

                    <div class="bill-form-row">

                        <div class="bill-form-group">

                            <label for="currency_symbol">
                                Currency Symbol
                            </label>

                            <input
                                type="text"
                                id="currency_symbol"
                                name="currency_symbol"
                                value="<?= htmlspecialchars($currencySymbol); ?>"
                                placeholder="Rs."
                                maxlength="10"
                            >

                        </div>


                        <div class="bill-form-group">

                            <label for="tax_rate">
                                Tax Rate (%)
                            </label>

                            <input
                                type="number"
                                id="tax_rate"
                                name="tax_rate"
                                step="0.01"
                                min="0"
                                max="100"
                                value="<?= htmlspecialchars($taxRate); ?>"
                                placeholder="13"
                            >

                        </div>

                    </div>


                    <!-- DELIVERY CHARGE -->

                    <div class="bill-form-group">

                        <label for="delivery_charge">
                            Delivery Charge
                        </label>

                        <input
                            type="number"
                            id="delivery_charge"
                            name="delivery_charge"
                            step="0.01"
                            min="0"
                            value="<?= htmlspecialchars($deliveryCharge); ?>"
                            placeholder="0.00"
                        >

                    </div>


                    <!-- =================================================
                         DISCOUNT SETTING
                    ================================================== -->

                    <div class="bill-form-group">

                        <label>
                            Discount Display
                        </label>

                        <div class="bill-toggle-box">

                            <div class="bill-toggle-content">

                                <div class="bill-toggle-icon">
                                    <i class="bi bi-percent"></i>
                                </div>

                                <div>

                                    <strong>
                                        Show Product Discount
                                    </strong>

                                    <p>
                                        Display the actual product discount on customer invoices.
                                    </p>

                                </div>

                            </div>


                            <label class="switch">

                                <input
                                    type="checkbox"
                                    name="show_discount"
                                    value="1"
                                    <?= $showDiscount === 1 ? 'checked' : ''; ?>
                                >

                                <span class="slider"></span>

                            </label>

                        </div>

                    </div>


                    <!-- FOOTER MESSAGE -->

                    <div class="bill-form-group">

                        <label for="footer_message">
                            Invoice Footer Message
                        </label>

                        <textarea
                            id="footer_message"
                            name="footer_message"
                            placeholder="Thank you for shopping with GlowCare!"
                        ><?= htmlspecialchars($footerMessage); ?></textarea>

                    </div>


                    <!-- SAVE -->

                    <div class="bill-form-actions">

                        <button
                            type="submit"
                            class="bill-save-btn"
                        >

                            <i class="bi bi-check-circle"></i>

                            Save Bill Settings

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>


<script>

const currencySelect =
    document.getElementById("currency");

const currencySymbol =
    document.getElementById("currency_symbol");


currencySelect.addEventListener("change", function () {

    if (this.value === "NPR") {

        currencySymbol.value = "Rs.";

    } else if (this.value === "USD") {

        currencySymbol.value = "$";

    } else if (this.value === "INR") {

        currencySymbol.value = "₹";

    }

});

</script>

</body>
</html>