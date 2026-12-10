<?php

/* =========================================================
   GLOWCARE - SETTINGS PROCESS
   File: admin/settings_process.php
   ========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================================================
   ADMIN LOGIN CHECK
   ========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

/* =========================================================
   LOAD DATABASE + SETTINGS HELPER
   ========================================================= */

require_once dirname(__DIR__) . '/php/db.php';
require_once dirname(__DIR__) . '/php/settings.php';

/* =========================================================
   ONLY ACCEPT POST REQUESTS
   ========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: settings.php");
    exit();
}

/* =========================================================
   CSRF CHECK
   ========================================================= */

if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['settings_error'] = "Invalid security token. Please try again.";
    header("Location: settings.php");
    exit();
}

/* =========================================================
   ACTION
   ========================================================= */

$action = $_POST['action'] ?? '';

/* =========================================================
   HELPER FUNCTIONS
   ========================================================= */

function settings_redirect($message, $type = 'success')
{
    $_SESSION['settings_' . $type] = $message;
    header("Location: settings.php");
    exit();
}

function clean_text($value)
{
    return trim((string)$value);
}

/* =========================================================
   GET CURRENT SETTINGS
   ========================================================= */

$currentSettings = get_all_settings();

/* =========================================================
   CHECK BILL SETTINGS TABLE
   ========================================================= */

$tableCheck = $conn->query("SHOW TABLES LIKE 'bill_settings'");

if (!$tableCheck || $tableCheck->num_rows === 0) {
    settings_redirect(
        "The bill_settings table was not found in the database.",
        "error"
    );
}

if ($tableCheck) {
    $tableCheck->free();
}

/* =========================================================
   CHECK AVAILABLE COLUMNS
   ========================================================= */

$availableColumns = [];

$columnsResult = $conn->query("SHOW COLUMNS FROM bill_settings");

if ($columnsResult) {
    while ($column = $columnsResult->fetch_assoc()) {
        $availableColumns[] = $column['Field'];
    }

    $columnsResult->free();
}

/* =========================================================
   FIND SETTINGS ROW
   ========================================================= */

$settingsRow = null;

$result = $conn->query("
    SELECT *
    FROM bill_settings
    LIMIT 1
");

if ($result && $result->num_rows > 0) {
    $settingsRow = $result->fetch_assoc();
}

if ($result) {
    $result->free();
}

/* =========================================================
   SAVE STORE INFORMATION
   ========================================================= */

if ($action === 'save_store') {

    $businessName = clean_text($_POST['business_name'] ?? '');
    $phone        = clean_text($_POST['phone'] ?? '');
    $email        = clean_text($_POST['email'] ?? '');
    $website      = clean_text($_POST['website'] ?? '');
    $address      = clean_text($_POST['address'] ?? '');
    $vatNumber    = clean_text($_POST['vat_number'] ?? '');

    if ($businessName === '') {
        settings_redirect(
            "Business name is required.",
            "error"
        );
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        settings_redirect(
            "Please enter a valid email address.",
            "error"
        );
    }

    /*
     * -------------------------------------------------------
     * PREPARE VALUES
     * -------------------------------------------------------
     */

    $values = [
        'business_name' => $businessName,
        'phone'         => $phone,
        'email'         => $email,
        'website'       => $website,
        'address'       => $address,
        'vat_number'    => $vatNumber
    ];

    /*
     * -------------------------------------------------------
     * LOGO UPLOAD
     * -------------------------------------------------------
     */

    if (
        isset($_FILES['logo']) &&
        isset($_FILES['logo']['error']) &&
        $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            settings_redirect(
                "There was a problem uploading the logo.",
                "error"
            );
        }

        $fileSize = (int)$_FILES['logo']['size'];

        /*
         * Maximum logo size = 2 MB
         */

        if ($fileSize > 2 * 1024 * 1024) {
            settings_redirect(
                "Logo size must be 2 MB or smaller.",
                "error"
            );
        }

        $tmpName = $_FILES['logo']['tmp_name'];
        $originalName = $_FILES['logo']['name'];

        if (!is_uploaded_file($tmpName)) {
            settings_redirect(
                "Invalid logo upload.",
                "error"
            );
        }

        /*
         * Detect actual MIME type
         */

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if (!$finfo) {
            settings_redirect(
                "Unable to check the logo file.",
                "error"
            );
        }

        $mimeType = finfo_file($finfo, $tmpName);

        finfo_close($finfo);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            settings_redirect(
                "Only JPG, PNG, WEBP, and GIF logo files are allowed.",
                "error"
            );
        }

        /*
         * ---------------------------------------------------
         * CREATE LOGO DIRECTORY
         * ---------------------------------------------------
         */

        $logoDirectory = dirname(__DIR__) . '/admin/uploads/logos';

        if (!is_dir($logoDirectory)) {
            if (!mkdir($logoDirectory, 0755, true)) {
                settings_redirect(
                    "Unable to create the logo upload directory.",
                    "error"
                );
            }
        }

        /*
         * ---------------------------------------------------
         * CREATE SAFE FILE NAME
         * ---------------------------------------------------
         */

        $extension = $allowedTypes[$mimeType];

        $newFileName =
            'glowcare_logo_' .
            date('Ymd_His') .
            '_' .
            bin2hex(random_bytes(4)) .
            '.' .
            $extension;

        $destination = $logoDirectory . '/' . $newFileName;

        /*
         * ---------------------------------------------------
         * MOVE UPLOADED FILE
         * ---------------------------------------------------
         */

        if (!move_uploaded_file($tmpName, $destination)) {
            settings_redirect(
                "Unable to save the uploaded logo.",
                "error"
            );
        }

        /*
         * Database path
         */

        $newLogoPath = 'admin/uploads/logos/' . $newFileName;

        $values['logo'] = $newLogoPath;

        /*
         * ---------------------------------------------------
         * DELETE OLD CUSTOM LOGO
         * ---------------------------------------------------
         */

        if (
            isset($settingsRow['logo']) &&
            !empty($settingsRow['logo'])
        ) {

            $oldLogo = str_replace('\\', '/', $settingsRow['logo']);

            /*
             * Only delete logos uploaded by this settings system.
             * Never delete the default images/logo.png.
             */

            if (
                strpos($oldLogo, 'admin/uploads/logos/') === 0
            ) {

                $oldLogoFile =
                    dirname(__DIR__) . '/' . $oldLogo;

                if (
                    is_file($oldLogoFile) &&
                    realpath($oldLogoFile) !== realpath($destination)
                ) {
                    @unlink($oldLogoFile);
                }
            }
        }
    }

    /*
     * -------------------------------------------------------
     * SAVE TO DATABASE
     * -------------------------------------------------------
     */

    $updateFields = [];
    $updateValues = [];
    $types = '';

    foreach ($values as $column => $value) {

        if (!in_array($column, $availableColumns, true)) {
            continue;
        }

        $updateFields[] = "`$column` = ?";
        $updateValues[] = $value;
        $types .= 's';
    }

    if (empty($updateFields)) {
        settings_redirect(
            "No matching settings columns were found.",
            "error"
        );
    }

    try {

        if ($settingsRow) {

            $sql = "
                UPDATE bill_settings
                SET " . implode(', ', $updateFields) . "
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception($conn->error);
            }

        } else {

            $columns = [];
            $placeholders = [];

            foreach ($values as $column => $value) {

                if (!in_array($column, $availableColumns, true)) {
                    continue;
                }

                $columns[] = "`$column`";
                $placeholders[] = "?";
            }

            if (empty($columns)) {
                throw new Exception(
                    "No valid settings columns were found."
                );
            }

            $sql = "
                INSERT INTO bill_settings
                (" . implode(', ', $columns) . ")
                VALUES
                (" . implode(', ', $placeholders) . ")
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception($conn->error);
            }
        }

        $bindParams = [];
        $bindParams[] = $types;

        foreach ($updateValues as $key => $value) {
            $bindParams[] = &$updateValues[$key];
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $bindParams
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        settings_redirect(
            "Store settings saved successfully.",
            "success"
        );

    } catch (Throwable $e) {

        settings_redirect(
            "Unable to save store settings: " . $e->getMessage(),
            "error"
        );
    }
}


/* =========================================================
   SAVE INVOICE SETTINGS
   ========================================================= */

if ($action === 'save_invoice') {

    $invoicePrefix = clean_text(
        $_POST['invoice_prefix'] ?? 'INV-'
    );

    $invoiceNumber = clean_text(
        $_POST['invoice_number'] ?? '1001'
    );

    $currency = clean_text(
        $_POST['currency'] ?? 'NPR'
    );

    $currencySymbol = clean_text(
        $_POST['currency_symbol'] ?? 'Rs.'
    );

    $taxRate = $_POST['tax_rate'] ?? '0';

    $deliveryCharge = $_POST['delivery_charge'] ?? '0';

    /*
     * -------------------------------------------------------
     * VALIDATE NUMBERS
     * -------------------------------------------------------
     */

    if (!is_numeric($taxRate)) {
        settings_redirect(
            "Tax rate must be a valid number.",
            "error"
        );
    }

    if (!is_numeric($deliveryCharge)) {
        settings_redirect(
            "Delivery charge must be a valid number.",
            "error"
        );
    }

    $taxRate = (float)$taxRate;
    $deliveryCharge = (float)$deliveryCharge;

    if ($taxRate < 0) {
        $taxRate = 0;
    }

    if ($taxRate > 100) {
        $taxRate = 100;
    }

    if ($deliveryCharge < 0) {
        $deliveryCharge = 0;
    }

    /*
     * -------------------------------------------------------
     * VALUES
     * -------------------------------------------------------
     */

    $values = [
        'invoice_prefix'   => $invoicePrefix,
        'invoice_number'   => $invoiceNumber,
        'currency'         => $currency,
        'currency_symbol'  => $currencySymbol,
        'tax_rate'         => number_format($taxRate, 2, '.', ''),
        'delivery_charge'  => number_format($deliveryCharge, 2, '.', '')
    ];

    $updateFields = [];
    $updateValues = [];
    $types = '';

    foreach ($values as $column => $value) {

        if (!in_array($column, $availableColumns, true)) {
            continue;
        }

        $updateFields[] = "`$column` = ?";
        $updateValues[] = $value;
        $types .= 's';
    }

    if (empty($updateFields)) {
        settings_redirect(
            "Invoice settings could not be saved.",
            "error"
        );
    }

    try {

        if ($settingsRow) {

            $sql = "
                UPDATE bill_settings
                SET " . implode(', ', $updateFields) . "
                LIMIT 1
            ";

        } else {

            $columns = [];
            $placeholders = [];

            foreach ($values as $column => $value) {

                if (!in_array($column, $availableColumns, true)) {
                    continue;
                }

                $columns[] = "`$column`";
                $placeholders[] = "?";
            }

            $sql = "
                INSERT INTO bill_settings
                (" . implode(', ', $columns) . ")
                VALUES
                (" . implode(', ', $placeholders) . ")
            ";
        }

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $bindParams = [];
        $bindParams[] = $types;

        foreach ($updateValues as $key => $value) {
            $bindParams[] = &$updateValues[$key];
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $bindParams
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        settings_redirect(
            "Invoice settings saved successfully.",
            "success"
        );

    } catch (Throwable $e) {

        settings_redirect(
            "Unable to save invoice settings: " . $e->getMessage(),
            "error"
        );
    }
}


/* =========================================================
   SAVE DISPLAY SETTINGS
   ========================================================= */

if ($action === 'save_display') {

    $checkboxes = [
        'show_logo',
        'show_tax',
        'show_discount',
        'show_customer_phone',
        'show_payment_status',
        'show_qr'
    ];

    $values = [];

    foreach ($checkboxes as $checkbox) {

        /*
         * If checkbox is checked, browser sends "1".
         * If unchecked, browser sends nothing.
         */

        $values[$checkbox] =
            isset($_POST[$checkbox]) ? 1 : 0;
    }

    $updateFields = [];
    $updateValues = [];
    $types = '';

    foreach ($values as $column => $value) {

        /*
         * Important:
         * show_discount may not exist in older databases.
         */

        if (!in_array($column, $availableColumns, true)) {
            continue;
        }

        $updateFields[] = "`$column` = ?";
        $updateValues[] = $value;
        $types .= 'i';
    }

    if (empty($updateFields)) {
        settings_redirect(
            "No display settings columns were found.",
            "error"
        );
    }

    try {

        if ($settingsRow) {

            $sql = "
                UPDATE bill_settings
                SET " . implode(', ', $updateFields) . "
                LIMIT 1
            ";

        } else {

            $columns = [];
            $placeholders = [];

            foreach ($values as $column => $value) {

                if (!in_array($column, $availableColumns, true)) {
                    continue;
                }

                $columns[] = "`$column`";
                $placeholders[] = "?";
            }

            $sql = "
                INSERT INTO bill_settings
                (" . implode(', ', $columns) . ")
                VALUES
                (" . implode(', ', $placeholders) . ")
            ";
        }

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $bindParams = [];
        $bindParams[] = $types;

        foreach ($updateValues as $key => $value) {
            $bindParams[] = &$updateValues[$key];
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $bindParams
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        settings_redirect(
            "Display settings saved successfully.",
            "success"
        );

    } catch (Throwable $e) {

        settings_redirect(
            "Unable to save display settings: " . $e->getMessage(),
            "error"
        );
    }
}


/* =========================================================
   SAVE ADMIN ACCOUNT
   ========================================================= */

if ($action === 'save_admin') {

    $adminId = (int)$_SESSION['admin_id'];

    $username = clean_text(
        $_POST['username'] ?? ''
    );

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '') {
        settings_redirect(
            "Username cannot be empty.",
            "error"
        );
    }

    /*
     * -------------------------------------------------------
     * FIND ADMIN TABLE
     * -------------------------------------------------------
     */

    $adminTable = null;

    $possibleTables = [
        'admins',
        'admin'
    ];

    foreach ($possibleTables as $table) {

        $check = $conn->query(
            "SHOW TABLES LIKE '" .
            $conn->real_escape_string($table) .
            "'"
        );

        if ($check && $check->num_rows > 0) {
            $adminTable = $table;

            if ($check) {
                $check->free();
            }

            break;
        }

        if ($check) {
            $check->free();
        }
    }

    if ($adminTable === null) {
        settings_redirect(
            "Admin table was not found.",
            "error"
        );
    }

    /*
     * -------------------------------------------------------
     * FIND ADMIN COLUMNS
     * -------------------------------------------------------
     */

    $adminColumns = [];

    $columnResult = $conn->query(
        "SHOW COLUMNS FROM `$adminTable`"
    );

    if ($columnResult) {

        while ($column = $columnResult->fetch_assoc()) {
            $adminColumns[] = $column['Field'];
        }

        $columnResult->free();
    }

    /*
     * -------------------------------------------------------
     * FIND USERNAME COLUMN
     * -------------------------------------------------------
     */

    $usernameColumn = null;

    foreach (
        ['username', 'admin_username', 'name', 'email']
        as $possible
    ) {

        if (in_array($possible, $adminColumns, true)) {
            $usernameColumn = $possible;
            break;
        }
    }

    if ($usernameColumn === null) {
        settings_redirect(
            "Admin username column was not found.",
            "error"
        );
    }

    /*
     * -------------------------------------------------------
     * FIND PASSWORD COLUMN
     * -------------------------------------------------------
     */

    $passwordColumn = null;

    foreach (
        ['password', 'admin_password']
        as $possible
    ) {

        if (in_array($possible, $adminColumns, true)) {
            $passwordColumn = $possible;
            break;
        }
    }

    /*
     * -------------------------------------------------------
     * UPDATE USERNAME
     * -------------------------------------------------------
     */

    try {

        $sql = "
            UPDATE `$adminTable`
            SET `$usernameColumn` = ?
            WHERE id = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $stmt->bind_param(
            "si",
            $username,
            $adminId
        );

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt->close();

        /*
         * ---------------------------------------------------
         * PASSWORD CHANGE
         * ---------------------------------------------------
         */

        if (
            $newPassword !== '' ||
            $confirmPassword !== '' ||
            $currentPassword !== ''
        ) {

            if ($passwordColumn === null) {
                throw new Exception(
                    "Admin password column was not found."
                );
            }

            if ($currentPassword === '') {
                throw new Exception(
                    "Please enter your current password."
                );
            }

            if ($newPassword === '') {
                throw new Exception(
                    "Please enter a new password."
                );
            }

            if ($newPassword !== $confirmPassword) {
                throw new Exception(
                    "New passwords do not match."
                );
            }

            if (strlen($newPassword) < 6) {
                throw new Exception(
                    "New password must contain at least 6 characters."
                );
            }

            /*
             * Get current password
             */

            $sql = "
                SELECT `$passwordColumn`
                FROM `$adminTable`
                WHERE id = ?
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception($conn->error);
            }

            $stmt->bind_param(
                "i",
                $adminId
            );

            $stmt->execute();

            $result = $stmt->get_result();

            if (!$result || $result->num_rows === 0) {
                $stmt->close();

                throw new Exception(
                    "Admin account was not found."
                );
            }

            $adminRow = $result->fetch_assoc();

            $stmt->close();

            $storedPassword =
                $adminRow[$passwordColumn] ?? '';

            /*
             * Check password.
             *
             * Supports normal password_hash()
             * passwords and also plain-text passwords
             * for compatibility with an older test system.
             */

            $passwordCorrect = false;

            if (
                password_get_info($storedPassword)['algo'] !== 0
            ) {

                $passwordCorrect =
                    password_verify(
                        $currentPassword,
                        $storedPassword
                    );

            } else {

                $passwordCorrect =
                    hash_equals(
                        (string)$storedPassword,
                        (string)$currentPassword
                    );
            }

            if (!$passwordCorrect) {
                throw new Exception(
                    "Current password is incorrect."
                );
            }

            /*
             * Create secure password hash
             */

            $newPasswordHash =
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

            $sql = "
                UPDATE `$adminTable`
                SET `$passwordColumn` = ?
                WHERE id = ?
                LIMIT 1
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception($conn->error);
            }

            $stmt->bind_param(
                "si",
                $newPasswordHash,
                $adminId
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $stmt->close();
        }

        /*
         * Update session username if used
         */

        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_name'] = $username;

        settings_redirect(
            "Admin account settings saved successfully.",
            "success"
        );

    } catch (Throwable $e) {

        settings_redirect(
            "Unable to update admin account: " .
            $e->getMessage(),
            "error"
        );
    }
}


/* =========================================================
   UNKNOWN ACTION
   ========================================================= */

settings_redirect(
    "Invalid settings action.",
    "error"
);