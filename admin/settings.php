<?php

/* =========================================================
   GLOWCARE ADMIN — SETTINGS
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

require_once "../php/db.php";
require_once "../php/settings.php";

$page      = "settings";
$pageTitle = "Settings";

$adminId = (int) $_SESSION['admin_id'];


/* =========================================================
   HELPERS
========================================================= */

function settingsEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['settings_csrf'];


/* =========================================================
   CHECK show_discount COLUMN
========================================================= */

$hasShowDiscount = false;

try {

    $columnCheck = $conn->query("
        SHOW COLUMNS FROM bill_settings LIKE 'show_discount'
    ");

    $hasShowDiscount = (
        $columnCheck &&
        $columnCheck->num_rows > 0
    );

} catch (Throwable $e) {
    $hasShowDiscount = false;
}


/* =========================================================
   LOAD BILL SETTINGS
========================================================= */

function loadBillSettings($conn): array
{
    $defaults = [
        'business_name'       => 'GlowCare',
        'logo'                => 'images/logo.png',
        'phone'               => '',
        'email'               => '',
        'website'             => '',
        'address'             => '',
        'vat_number'          => '',

        'invoice_prefix'      => 'INV-',
        'invoice_number'      => '1001',

        'currency'            => 'NPR',
        'currency_symbol'     => 'Rs.',

        'tax_rate'            => '0.00',

        'footer_message'      => 'Thank you for shopping with GlowCare.',

        'show_logo'           => '1',
        'show_tax'            => '1',
        'show_discount'       => '1',
        'show_customer_phone' => '1',
        'show_payment_status' => '1',
        'show_qr'             => '0',

        'delivery_charge'     => '0.00',
    ];

    try {

        $result = $conn->query("
            SELECT * FROM bill_settings ORDER BY id ASC LIMIT 1
        ");

        if ($result && $result->num_rows > 0) {

            $row = $result->fetch_assoc();

            foreach ($row as $key => $value) {
                if ($value !== null) {
                    $defaults[$key] = $value;
                }
            }
        }

    } catch (Throwable $e) {
        /* keep defaults */
    }

    return $defaults;
}


$settings = loadBillSettings($conn);


/* =========================================================
   HANDLE POST
========================================================= */

$successMessage = '';
$errorMessage   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';

    if (
        empty($postedToken) ||
        !hash_equals($_SESSION['settings_csrf'], $postedToken)
    ) {

        $errorMessage = "Invalid security token. Please refresh and try again.";

    } else {

        $action = $_POST['action'] ?? '';


        /* =========================================================
           SAVE STORE
        ========================================================= */

        if ($action === 'save_store') {

            $businessName = trim($_POST['business_name'] ?? '');
            $phone        = trim($_POST['phone'] ?? '');
            $email        = trim($_POST['email'] ?? '');
            $website      = trim($_POST['website'] ?? '');
            $address      = trim($_POST['address'] ?? '');
            $vatNumber    = trim($_POST['vat_number'] ?? '');
            $deliveryCharge = trim($_POST['delivery_charge'] ?? '0');


            if ($businessName === '') {
                $errorMessage = "Store name is required.";
            } elseif (mb_strlen($businessName) > 255) {
                $errorMessage = "Store name is too long.";
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errorMessage = "Please enter a valid email address.";
            } elseif ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
                $errorMessage = "Please enter a valid website URL.";
            } elseif (!is_numeric($deliveryCharge) || (float) $deliveryCharge < 0) {
                $errorMessage = "Delivery charge must be a valid positive amount.";
            } else {

                /* ---------------- LOGO UPLOAD ---------------- */

                $logoPath = $settings['logo'] ?? 'images/logo.png';

                if (
                    isset($_FILES['logo']) &&
                    $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
                        $errorMessage = "There was a problem uploading the logo.";
                    } elseif ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
                        $errorMessage = "Logo size must be 2 MB or smaller.";
                    } else {

                        $tmpName   = $_FILES['logo']['tmp_name'];
                        $imageInfo = @getimagesize($tmpName);

                        $allowedMimeTypes = [
                            'image/png'  => 'png',
                            'image/jpeg' => 'jpg',
                            'image/webp' => 'webp',
                        ];

                        $mime = $imageInfo['mime'] ?? '';

                        if (!$imageInfo || !isset($allowedMimeTypes[$mime])) {
                            $errorMessage = "Please upload a valid PNG, JPG, JPEG, or WebP image.";
                        } else {

                            $uploadDirectory =
                                __DIR__ . DIRECTORY_SEPARATOR .
                                'uploads' . DIRECTORY_SEPARATOR . 'logos';

                            if (!is_dir($uploadDirectory)) {
                                if (!mkdir($uploadDirectory, 0755, true)) {
                                    $errorMessage = "Could not create the logo upload directory.";
                                }
                            }

                            if ($errorMessage === '') {

                                $extension = $allowedMimeTypes[$mime];

                                $filename =
                                    'glowcare_logo_' .
                                    date('Ymd_His') . '_' .
                                    bin2hex(random_bytes(4)) . '.' .
                                    $extension;

                                $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

                                if (move_uploaded_file($tmpName, $destination)) {

                                    /* Delete old custom logo */
                                    $oldLogo = $settings['logo'] ?? '';

                                    if (strpos($oldLogo, 'admin/uploads/logos/') === 0) {

                                        $oldFile = dirname(__DIR__) . DIRECTORY_SEPARATOR .
                                            str_replace('/', DIRECTORY_SEPARATOR, $oldLogo);

                                        if (is_file($oldFile)) {
                                            @unlink($oldFile);
                                        }
                                    }

                                    $logoPath = 'admin/uploads/logos/' . $filename;

                                } else {
                                    $errorMessage = "Failed to save the uploaded logo.";
                                }
                            }
                        }
                    }
                }


                /* ---------------- UPDATE DB ---------------- */

                if ($errorMessage === '') {

                    try {

                        /* Get settings row ID */
                        $idResult = $conn->query("SELECT id FROM bill_settings ORDER BY id ASC LIMIT 1");
                        $settingsRow = $idResult ? $idResult->fetch_assoc() : null;
                        $settingsId  = (int) ($settingsRow['id'] ?? 0);

                        if ($settingsId <= 0) {
                            throw new Exception("Settings row not found.");
                        }

                        $stmt = $conn->prepare("
                            UPDATE bill_settings
                            SET
                                business_name   = ?,
                                logo            = ?,
                                phone           = ?,
                                email           = ?,
                                website         = ?,
                                address         = ?,
                                vat_number      = ?,
                                delivery_charge = ?
                            WHERE id = ?
                            LIMIT 1
                        ");

                        if (!$stmt) {
                            throw new Exception("Could not prepare settings update.");
                        }

                        $deliveryChargeFloat = (float) $deliveryCharge;

                        $stmt->bind_param(
                            "sssssssdi",
                            $businessName,
                            $logoPath,
                            $phone,
                            $email,
                            $website,
                            $address,
                            $vatNumber,
                            $deliveryChargeFloat,
                            $settingsId
                        );

                        if (!$stmt->execute()) {
                            throw new Exception("Could not save store settings.");
                        }

                        $stmt->close();

                        $successMessage = "Store settings saved successfully.";

                    } catch (Throwable $e) {
                        $errorMessage = "Could not save store settings. " . $e->getMessage();
                    }
                }
            }
        }


        /* =========================================================
           SAVE INVOICE
        ========================================================= */

        elseif ($action === 'save_invoice') {

            $invoicePrefix  = trim($_POST['invoice_prefix'] ?? '');
            $invoiceNumber  = trim($_POST['invoice_number'] ?? '');
            $currency       = trim($_POST['currency'] ?? '');
            $currencySymbol = trim($_POST['currency_symbol'] ?? '');
            $taxRate        = trim($_POST['tax_rate'] ?? '0');
            $footerMessage  = trim($_POST['footer_message'] ?? '');

            if ($invoicePrefix === '') {
                $errorMessage = "Invoice prefix is required.";
            } elseif (!ctype_digit($invoiceNumber) || (int) $invoiceNumber < 1) {
                $errorMessage = "Invoice number must be a valid positive number.";
            } elseif ($currency === '') {
                $errorMessage = "Currency is required.";
            } elseif ($currencySymbol === '') {
                $errorMessage = "Currency symbol is required.";
            } elseif (!is_numeric($taxRate) || (float) $taxRate < 0 || (float) $taxRate > 100) {
                $errorMessage = "Tax rate must be between 0 and 100.";
            } else {

                try {

                    $idResult    = $conn->query("SELECT id FROM bill_settings ORDER BY id ASC LIMIT 1");
                    $settingsRow = $idResult ? $idResult->fetch_assoc() : null;
                    $settingsId  = (int) ($settingsRow['id'] ?? 0);

                    if ($settingsId <= 0) {
                        throw new Exception("Settings row not found.");
                    }

                    $invoiceNumberInt = (int) $invoiceNumber;
                    $taxRateFloat     = (float) $taxRate;

                    $stmt = $conn->prepare("
                        UPDATE bill_settings
                        SET
                            invoice_prefix  = ?,
                            invoice_number  = ?,
                            currency        = ?,
                            currency_symbol = ?,
                            tax_rate        = ?,
                            footer_message  = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    if (!$stmt) {
                        throw new Exception("Could not prepare invoice settings.");
                    }

                    $stmt->bind_param(
                        "sissdsi",
                        $invoicePrefix,
                        $invoiceNumberInt,
                        $currency,
                        $currencySymbol,
                        $taxRateFloat,
                        $footerMessage,
                        $settingsId
                    );

                    if (!$stmt->execute()) {
                        throw new Exception("Could not save invoice settings.");
                    }

                    $stmt->close();

                    $successMessage = "Invoice settings saved successfully.";

                } catch (Throwable $e) {
                    $errorMessage = "Could not save invoice settings. " . $e->getMessage();
                }
            }
        }


        /* =========================================================
           SAVE DISPLAY
        ========================================================= */

        elseif ($action === 'save_display') {

            $showLogo          = isset($_POST['show_logo'])          ? 1 : 0;
            $showTax           = isset($_POST['show_tax'])           ? 1 : 0;
            $showDiscount      = isset($_POST['show_discount'])      ? 1 : 0;
            $showCustomerPhone = isset($_POST['show_customer_phone']) ? 1 : 0;
            $showPaymentStatus = isset($_POST['show_payment_status']) ? 1 : 0;
            $showQr            = isset($_POST['show_qr'])            ? 1 : 0;

            try {

                $idResult    = $conn->query("SELECT id FROM bill_settings ORDER BY id ASC LIMIT 1");
                $settingsRow = $idResult ? $idResult->fetch_assoc() : null;
                $settingsId  = (int) ($settingsRow['id'] ?? 0);

                if ($settingsId <= 0) {
                    throw new Exception("Settings row not found.");
                }

                if ($hasShowDiscount) {

                    $stmt = $conn->prepare("
                        UPDATE bill_settings
                        SET
                            show_logo           = ?,
                            show_tax            = ?,
                            show_discount       = ?,
                            show_customer_phone = ?,
                            show_payment_status = ?,
                            show_qr             = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    if (!$stmt) {
                        throw new Exception("Could not prepare display settings.");
                    }

                    $stmt->bind_param(
                        "iiiiiii",
                        $showLogo,
                        $showTax,
                        $showDiscount,
                        $showCustomerPhone,
                        $showPaymentStatus,
                        $showQr,
                        $settingsId
                    );

                } else {

                    $stmt = $conn->prepare("
                        UPDATE bill_settings
                        SET
                            show_logo           = ?,
                            show_tax            = ?,
                            show_customer_phone = ?,
                            show_payment_status = ?,
                            show_qr             = ?
                        WHERE id = ?
                        LIMIT 1
                    ");

                    if (!$stmt) {
                        throw new Exception("Could not prepare display settings.");
                    }

                    $stmt->bind_param(
                        "iiiiii",
                        $showLogo,
                        $showTax,
                        $showCustomerPhone,
                        $showPaymentStatus,
                        $showQr,
                        $settingsId
                    );
                }

                if (!$stmt->execute()) {
                    throw new Exception("Could not save display settings.");
                }

                $stmt->close();

                $successMessage = "Display settings saved successfully.";

            } catch (Throwable $e) {
                $errorMessage = "Could not save display settings. " . $e->getMessage();
            }
        }


        /* =========================================================
           SAVE ADMIN ACCOUNT
        ========================================================= */

        elseif ($action === 'save_admin') {

            $username        = trim($_POST['username'] ?? '');
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword     = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if ($username === '') {
                $errorMessage = "Username is required.";
            } elseif (strlen($username) < 3) {
                $errorMessage = "Username must contain at least 3 characters.";
            } elseif (strlen($username) > 100) {
                $errorMessage = "Username is too long.";
            } else {

                try {

                    /* Duplicate username check */
                    $stmt = $conn->prepare("
                        SELECT id FROM admins
                        WHERE username = ? AND id != ?
                        LIMIT 1
                    ");

                    $stmt->bind_param("si", $username, $adminId);
                    $stmt->execute();

                    $duplicateResult = $stmt->get_result();
                    $stmt->close();

                    if ($duplicateResult && $duplicateResult->num_rows > 0) {
                        throw new Exception("That username is already being used.");
                    }

                    /* Update username only */
                    if (
                        $currentPassword === '' &&
                        $newPassword === '' &&
                        $confirmPassword === ''
                    ) {

                        $stmt = $conn->prepare("
                            UPDATE admins SET username = ?
                            WHERE id = ?
                            LIMIT 1
                        ");

                        $stmt->bind_param("si", $username, $adminId);
                        $stmt->execute();
                        $stmt->close();

                        $_SESSION['admin_username'] = $username;

                        $successMessage = "Admin username updated successfully.";

                    } else {

                        if ($currentPassword === '') {
                            throw new Exception("Enter your current password.");
                        }

                        if ($newPassword === '') {
                            throw new Exception("Enter a new password.");
                        }

                        if (strlen($newPassword) < 6) {
                            throw new Exception("New password must contain at least 6 characters.");
                        }

                        if ($newPassword !== $confirmPassword) {
                            throw new Exception("New passwords do not match.");
                        }

                        $stmt = $conn->prepare("
                            SELECT password FROM admins
                            WHERE id = ?
                            LIMIT 1
                        ");

                        $stmt->bind_param("i", $adminId);
                        $stmt->execute();

                        $result = $stmt->get_result();
                        $admin  = $result ? $result->fetch_assoc() : null;
                        $stmt->close();

                        if (!$admin) {
                            throw new Exception("Admin account could not be found.");
                        }

                        if (!password_verify($currentPassword, $admin['password'])) {
                            throw new Exception("Current password is incorrect.");
                        }

                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                        $stmt = $conn->prepare("
                            UPDATE admins
                            SET username = ?, password = ?
                            WHERE id = ?
                            LIMIT 1
                        ");

                        $stmt->bind_param("ssi", $username, $hashedPassword, $adminId);
                        $stmt->execute();
                        $stmt->close();

                        $_SESSION['admin_username'] = $username;

                        $successMessage = "Admin account updated successfully.";
                    }

                } catch (Throwable $e) {
                    $errorMessage = $e->getMessage();
                }
            }
        }

        elseif ($action !== '') {
            $errorMessage = "Invalid settings action.";
        }

        $settings = loadBillSettings($conn);
    }
}


/* =========================================================
   VALUES
========================================================= */

$businessName       = $settings['business_name']       ?? 'GlowCare';
$logo               = $settings['logo']                ?? 'images/logo.png';
$phone              = $settings['phone']               ?? '';
$email              = $settings['email']               ?? '';
$website            = $settings['website']             ?? '';
$address            = $settings['address']             ?? '';
$vatNumber          = $settings['vat_number']          ?? '';
$deliveryCharge     = $settings['delivery_charge']     ?? '0.00';
$invoicePrefix      = $settings['invoice_prefix']      ?? 'INV-';
$invoiceNumber      = $settings['invoice_number']      ?? '1001';
$currency           = $settings['currency']            ?? 'NPR';
$currencySymbol     = $settings['currency_symbol']     ?? 'Rs.';
$taxRate            = $settings['tax_rate']            ?? '0.00';
$footerMessage      = $settings['footer_message']      ?? 'Thank you for shopping with GlowCare.';

$showLogo           = !empty($settings['show_logo']);
$showTax            = !empty($settings['show_tax']);
$showDiscount       = !empty($settings['show_discount']);
$showCustomerPhone  = !empty($settings['show_customer_phone']);
$showPaymentStatus  = !empty($settings['show_payment_status']);
$showQr             = !empty($settings['show_qr']);


/* Admin username */
$adminUsername = $_SESSION['admin_username'] ?? '';

if ($adminUsername === '') {

    try {

        $stmt = $conn->prepare("
            SELECT username FROM admins WHERE id = ? LIMIT 1
        ");

        $stmt->bind_param("i", $adminId);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result) {
            $row = $result->fetch_assoc();
            if ($row) {
                $adminUsername = $row['username'];
            }
        }

        $stmt->close();

    } catch (Throwable $e) {
        $adminUsername = '';
    }
}


/* Logo preview URL */
$logoPreviewPath = function_exists('setting_url')
    ? setting_url($logo)
    : '../' . ltrim($logo, '/');

?>
<?php include "includes/header.php"; ?>

<link rel="stylesheet" href="css/settings.css">

<?php include "includes/sidebar.php"; ?>

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="admin-page">


            <!-- =================================================
                 ALERTS
            ================================================== -->

            <?php if ($successMessage !== ''): ?>
                <div class="settings-alert settings-alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= settingsEscape($successMessage) ?></span>
                    <button
                        type="button"
                        class="alert-close"
                        onclick="this.parentElement.remove()"
                    ><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>


            <?php if ($errorMessage !== ''): ?>
                <div class="settings-alert settings-alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= settingsEscape($errorMessage) ?></span>
                    <button
                        type="button"
                        class="alert-close"
                        onclick="this.parentElement.remove()"
                    ><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>


            <!-- =================================================
                 STORE INFORMATION
            ================================================== -->

            <div class="settings-card">

                <div class="settings-card-header">
                    <div class="card-icon"><i class="fa-solid fa-store"></i></div>
                    <div>
                        <h2>Store Information</h2>
                        <p>These details are displayed across the customer, admin and staff areas.</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token" value="<?= settingsEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_store">

                    <div class="settings-grid">

                        <div class="form-group">
                            <label for="business_name">Store Name <span>*</span></label>
                            <div class="input-icon">
                                <i class="fa-solid fa-shop"></i>
                                <input type="text" id="business_name" name="business_name"
                                       value="<?= settingsEscape($businessName) ?>" maxlength="255" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-phone"></i>
                                <input type="text" id="phone" name="phone"
                                       value="<?= settingsEscape($phone) ?>" maxlength="50"
                                       placeholder="+977 98XXXXXXXX">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-envelope"></i>
                                <input type="email" id="email" name="email"
                                       value="<?= settingsEscape($email) ?>" maxlength="255"
                                       placeholder="support@glowcare.com">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="website">Website</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-globe"></i>
                                <input type="url" id="website" name="website"
                                       value="<?= settingsEscape($website) ?>" maxlength="255"
                                       placeholder="https://example.com">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="vat_number">VAT / PAN Number</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-receipt"></i>
                                <input type="text" id="vat_number" name="vat_number"
                                       value="<?= settingsEscape($vatNumber) ?>" maxlength="100">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="delivery_charge">Default Delivery Charge</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-truck"></i>
                                <input type="number" id="delivery_charge" name="delivery_charge"
                                       value="<?= settingsEscape($deliveryCharge) ?>" min="0" step="0.01">
                            </div>
                            <small>This value is fetched automatically by checkout and order pages.</small>
                        </div>

                        <div class="form-group full-width">
                            <label for="address">Store Address</label>
                            <div class="input-icon textarea-icon">
                                <i class="fa-solid fa-location-dot"></i>
                                <textarea id="address" name="address" rows="3" maxlength="500"
                                          placeholder="New Baneshwor, Kathmandu 44600"
                                ><?= settingsEscape($address) ?></textarea>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label>Store Logo</label>
                            <div class="logo-upload-box">
                                <div class="logo-preview">
                                    <img src="<?= settingsEscape($logoPreviewPath) ?>"
                                         id="logoPreview"
                                         alt="Store Logo"
                                         onerror="this.onerror=null;this.src='../images/logo.png';">
                                </div>
                                <div class="logo-upload-content">
                                    <strong>Upload Store Logo</strong>
                                    <p>PNG, JPG, JPEG or WebP. Maximum 2 MB.</p>
                                    <label for="logo" class="upload-button">
                                        <i class="fa-solid fa-cloud-arrow-up"></i> Choose Logo
                                    </label>
                                    <input type="file" id="logo" name="logo"
                                           accept="image/png,image/jpeg,image/webp" hidden>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-button">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Store Settings
                        </button>
                    </div>

                </form>

            </div>


            <!-- =================================================
                 INVOICE SETTINGS
            ================================================== -->

            <div class="settings-card">

                <div class="settings-card-header">
                    <div class="card-icon"><i class="fa-solid fa-file-invoice"></i></div>
                    <div>
                        <h2>Invoice Settings</h2>
                        <p>Configure invoice numbering, currency, tax and invoice footer.</p>
                    </div>
                </div>

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= settingsEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_invoice">

                    <div class="settings-grid">

                        <div class="form-group">
                            <label for="invoice_prefix">Invoice Prefix</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-hashtag"></i>
                                <input type="text" id="invoice_prefix" name="invoice_prefix"
                                       value="<?= settingsEscape($invoicePrefix) ?>" maxlength="30">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="invoice_number">Starting Invoice Number</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-list-ol"></i>
                                <input type="number" id="invoice_number" name="invoice_number"
                                       value="<?= settingsEscape($invoiceNumber) ?>" min="1" step="1">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="currency">Currency Code</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-money-bill"></i>
                                <input type="text" id="currency" name="currency"
                                       value="<?= settingsEscape($currency) ?>" maxlength="10"
                                       placeholder="NPR">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="currency_symbol">Currency Symbol</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-coins"></i>
                                <input type="text" id="currency_symbol" name="currency_symbol"
                                       value="<?= settingsEscape($currencySymbol) ?>" maxlength="10"
                                       placeholder="Rs.">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="tax_rate">Tax / VAT Rate (%)</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-percent"></i>
                                <input type="number" id="tax_rate" name="tax_rate"
                                       value="<?= settingsEscape($taxRate) ?>" min="0" max="100" step="0.01">
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="footer_message">Invoice Footer Message</label>
                            <textarea id="footer_message" name="footer_message"
                                      rows="3" maxlength="500"
                            ><?= settingsEscape($footerMessage) ?></textarea>
                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-button">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Invoice Settings
                        </button>
                    </div>

                </form>

            </div>


            <!-- =================================================
                 DISPLAY SETTINGS
            ================================================== -->

            <div class="settings-card">

                <div class="settings-card-header">
                    <div class="card-icon"><i class="fa-solid fa-eye"></i></div>
                    <div>
                        <h2>Display Settings</h2>
                        <p>Choose what information appears on invoices and related documents.</p>
                    </div>
                </div>

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= settingsEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_display">

                    <div class="display-settings-grid">

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-image"></i></div>
                                <div>
                                    <strong>Show Logo</strong>
                                    <small>Display the store logo on invoices.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_logo" value="1" <?= $showLogo ? 'checked' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-percent"></i></div>
                                <div>
                                    <strong>Show Tax</strong>
                                    <small>Display tax information on invoices.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_tax" value="1" <?= $showTax ? 'checked' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-tag"></i></div>
                                <div>
                                    <strong>Show Discount</strong>
                                    <small>Display discount information on invoices.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_discount" value="1"
                                       <?= $showDiscount ? 'checked' : '' ?>
                                       <?= !$hasShowDiscount ? 'disabled' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-phone"></i></div>
                                <div>
                                    <strong>Show Customer Phone</strong>
                                    <small>Display customer phone on invoices.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_customer_phone" value="1" <?= $showCustomerPhone ? 'checked' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-credit-card"></i></div>
                                <div>
                                    <strong>Show Payment Status</strong>
                                    <small>Display payment status on invoices.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_payment_status" value="1" <?= $showPaymentStatus ? 'checked' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                        <label class="setting-switch-row">
                            <div class="switch-text">
                                <div class="switch-icon"><i class="fa-solid fa-qrcode"></i></div>
                                <div>
                                    <strong>Show QR Code</strong>
                                    <small>Display the configured QR code.</small>
                                </div>
                            </div>
                            <div class="switch-control">
                                <input type="checkbox" name="show_qr" value="1" <?= $showQr ? 'checked' : '' ?>>
                                <span class="toggle"></span>
                            </div>
                        </label>

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-button">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Display Settings
                        </button>
                    </div>

                </form>

            </div>


            <!-- =================================================
                 ADMIN ACCOUNT
            ================================================== -->

            <div class="settings-card">

                <div class="settings-card-header">
                    <div class="card-icon"><i class="fa-solid fa-user-shield"></i></div>
                    <div>
                        <h2>Admin Account</h2>
                        <p>Update your admin username and password.</p>
                    </div>
                </div>

                <form method="POST" id="adminAccountForm">

                    <input type="hidden" name="csrf_token" value="<?= settingsEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save_admin">

                    <div class="settings-grid">

                        <div class="form-group full-width">
                            <label for="username">Admin Username</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-user"></i>
                                <input type="text" id="username" name="username"
                                       value="<?= settingsEscape($adminUsername) ?>"
                                       minlength="3" maxlength="100" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <div class="password-input">
                                <input type="password" id="current_password" name="current_password"
                                       autocomplete="current-password">
                                <button type="button" class="password-toggle-btn" data-target="current_password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <div class="password-input">
                                <input type="password" id="new_password" name="new_password"
                                       minlength="6" autocomplete="new-password">
                                <button type="button" class="password-toggle-btn" data-target="new_password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="password-input">
                                <input type="password" id="confirm_password" name="confirm_password"
                                       minlength="6" autocomplete="new-password">
                                <button type="button" class="password-toggle-btn" data-target="confirm_password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                    </div>

                    <div class="password-note">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Leave password fields empty if you only want to change the username.</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-button">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Admin Account
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =========================================================
       LOGO PREVIEW
    ========================================================= */

    const logoInput   = document.getElementById('logo');
    const logoPreview = document.getElementById('logoPreview');

    if (logoInput && logoPreview) {

        logoInput.addEventListener('change', function () {

            const file = this.files && this.files[0];
            if (!file) return;

            const allowed = ['image/png', 'image/jpeg', 'image/webp'];

            if (!allowed.includes(file.type)) {
                alert('Please select a PNG, JPG, JPEG or WebP image.');
                this.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Logo size must be 2 MB or smaller.');
                this.value = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (e) {
                logoPreview.src = e.target.result;
            };

            reader.readAsDataURL(file);
        });
    }


    /* =========================================================
       PASSWORD TOGGLE
    ========================================================= */

    document.querySelectorAll('.password-toggle-btn').forEach(function (btn) {

        btn.addEventListener('click', function () {

            const inputId = this.dataset.target;
            const input   = document.getElementById(inputId);
            const icon    = this.querySelector('i');

            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });


    /* =========================================================
       PASSWORD MATCH CHECK
    ========================================================= */

    const adminForm = document.getElementById('adminAccountForm');

    if (adminForm) {

        adminForm.addEventListener('submit', function (e) {

            const newPwd     = document.getElementById('new_password').value;
            const confirmPwd = document.getElementById('confirm_password').value;

            if (newPwd !== '' && newPwd !== confirmPwd) {
                e.preventDefault();
                alert('New passwords do not match.');
            }
        });
    }


    /* =========================================================
       AUTO HIDE ALERTS
    ========================================================= */

    setTimeout(function () {

        document.querySelectorAll('.settings-alert').forEach(function (alertBox) {

            alertBox.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            alertBox.style.opacity = '0';
            alertBox.style.transform = 'translateY(-8px)';

            setTimeout(function () {
                alertBox.remove();
            }, 300);
        });

    }, 5000);

});
</script>

<?php include "includes/footer.php"; ?>