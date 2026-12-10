<?php

/* =========================================================
   GLOWCARE CENTRAL SETTINGS SYSTEM
   File:
   /ecommerce_store/php/settings.php
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/db.php';
}


/* =========================================================
   PROJECT ROOT
========================================================= */

if (!function_exists('gc_project_root')) {

    function gc_project_root()
    {
        $root = realpath(__DIR__ . '/..');

        return $root ?: dirname(__DIR__);
    }
}


/* =========================================================
   PROJECT BASE URL
========================================================= */

if (!function_exists('gc_base_url')) {

    function gc_base_url()
    {
        static $baseUrl = null;

        if ($baseUrl !== null) {
            return $baseUrl;
        }

        $projectRoot = realpath(__DIR__ . '/..');

        $documentRoot = isset($_SERVER['DOCUMENT_ROOT'])
            ? realpath($_SERVER['DOCUMENT_ROOT'])
            : false;


        $projectRootNormalized = str_replace(
            '\\',
            '/',
            $projectRoot ?: ''
        );

        $documentRootNormalized = str_replace(
            '\\',
            '/',
            $documentRoot ?: ''
        );


        $relativePath = '';


        if (
            $projectRootNormalized !== '' &&
            $documentRootNormalized !== '' &&
            stripos(
                $projectRootNormalized,
                $documentRootNormalized
            ) === 0
        ) {

            $relativePath = substr(
                $projectRootNormalized,
                strlen($documentRootNormalized)
            );

        }


        $relativePath = trim(
            str_replace('\\', '/', $relativePath),
            '/'
        );


        /*
         * Current GlowCare installation:
         *
         * C:\xampp\htdocs\ecommerce_store
         *
         * becomes:
         *
         * /ecommerce_store/
         */

        if ($relativePath !== '') {

            $relativePath = '/' .
                $relativePath .
                '/';

        } else {

            $relativePath = '/';

        }


        $https = (
            !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        );


        $scheme = $https
            ? 'https'
            : 'http';


        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';


        $baseUrl =
            $scheme .
            '://' .
            $host .
            $relativePath;


        return $baseUrl;
    }
}


/* =========================================================
   CONVERT DATABASE PATH TO WEBSITE URL
========================================================= */

if (!function_exists('setting_url')) {

    function setting_url($path, $fallback = '')
    {
        $path = trim((string) $path);


        if ($path === '') {

            $path = trim((string) $fallback);

        }


        if ($path === '') {

            return '';
        }


        /*
         * Already a complete URL
         */

        if (
            stripos($path, 'http://') === 0 ||
            stripos($path, 'https://') === 0
        ) {

            return $path;

        }


        /*
         * Convert Windows slashes
         */

        $path = str_replace(
            '\\',
            '/',
            $path
        );


        /*
         * Remove leading slash
         */

        $path = ltrim(
            $path,
            '/'
        );


        /*
         * If the database accidentally contains:
         *
         * ecommerce_store/images/logo.png
         *
         * remove the project name because
         * gc_base_url() already contains it.
         */

        $baseUrl = gc_base_url();

        $projectRootName = basename(
            gc_project_root()
        );


        if (
            strpos(
                $path,
                $projectRootName . '/'
            ) === 0
        ) {

            $path = substr(
                $path,
                strlen($projectRootName) + 1
            );

        }


        return rtrim(
            $baseUrl,
            '/'
        ) . '/' . $path;
    }
}


/* =========================================================
   CHECK COLUMN
========================================================= */

if (!function_exists('bill_settings_has_column')) {

    function bill_settings_has_column($column)
    {
        global $conn;

        /*
         * Only allow normal database column names.
         */

        if (
            !preg_match(
                '/^[a-zA-Z0-9_]+$/',
                $column
            )
        ) {

            return false;

        }


        $columnEscaped = $conn->real_escape_string(
            $column
        );


        $result = $conn->query(
            "SHOW COLUMNS FROM bill_settings
             LIKE '{$columnEscaped}'"
        );


        return (
            $result &&
            $result->num_rows > 0
        );
    }
}


/* =========================================================
   DEFAULT SETTINGS
========================================================= */

if (!function_exists('gc_default_settings')) {

    function gc_default_settings()
    {
        return [

            'business_name' =>
                'GlowCare',

            'logo' =>
                'images/logo.png',

            'phone' =>
                '',

            'email' =>
                '',

            'website' =>
                '',

            'address' =>
                '',

            'vat_number' =>
                '',

            'invoice_prefix' =>
                'INV-',

            'invoice_number' =>
                '1001',

            'currency' =>
                'NPR',

            'currency_symbol' =>
                'Rs.',

            'tax_rate' =>
                '0.00',

            'footer_message' =>
                'Thank you for shopping with GlowCare.',

            'show_logo' =>
                1,

            'show_tax' =>
                1,

            'show_discount' =>
                1,

            'show_customer_phone' =>
                1,

            'show_payment_status' =>
                1,

            'show_qr' =>
                0,

            'delivery_charge' =>
                '0.00'
        ];
    }
}


/* =========================================================
   CREATE DEFAULT SETTINGS ROW IF NEEDED
========================================================= */

if (!function_exists('ensure_settings_row')) {

    function ensure_settings_row()
    {
        global $conn;


        $result = $conn->query(
            "SELECT id
             FROM bill_settings
             ORDER BY id ASC
             LIMIT 1"
        );


        if ($result && $result->num_rows > 0) {

            return true;

        }


        $defaults = gc_default_settings();


        $hasShowDiscount =
            bill_settings_has_column(
                'show_discount'
            );


        if ($hasShowDiscount) {

            $sql = "
                INSERT INTO bill_settings
                (
                    business_name,
                    logo,
                    phone,
                    email,
                    website,
                    address,
                    vat_number,
                    invoice_prefix,
                    invoice_number,
                    currency,
                    currency_symbol,
                    tax_rate,
                    footer_message,
                    show_logo,
                    show_tax,
                    show_discount,
                    show_customer_phone,
                    show_payment_status,
                    show_qr,
                    delivery_charge
                )
                VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conn->prepare($sql);


            if (!$stmt) {

                throw new Exception(
                    'Unable to prepare default settings.'
                );

            }


            $stmt->bind_param(
                'sssssssssssssiissiid',
                $defaults['business_name'],
                $defaults['logo'],
                $defaults['phone'],
                $defaults['email'],
                $defaults['website'],
                $defaults['address'],
                $defaults['vat_number'],
                $defaults['invoice_prefix'],
                $defaults['invoice_number'],
                $defaults['currency'],
                $defaults['currency_symbol'],
                $defaults['tax_rate'],
                $defaults['footer_message'],
                $defaults['show_logo'],
                $defaults['show_tax'],
                $defaults['show_discount'],
                $defaults['show_customer_phone'],
                $defaults['show_payment_status'],
                $defaults['show_qr'],
                $defaults['delivery_charge']
            );


        } else {

            $sql = "
                INSERT INTO bill_settings
                (
                    business_name,
                    logo,
                    phone,
                    email,
                    website,
                    address,
                    vat_number,
                    invoice_prefix,
                    invoice_number,
                    currency,
                    currency_symbol,
                    tax_rate,
                    footer_message,
                    show_logo,
                    show_tax,
                    show_customer_phone,
                    show_payment_status,
                    show_qr,
                    delivery_charge
                )
                VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conn->prepare($sql);


            if (!$stmt) {

                throw new Exception(
                    'Unable to prepare default settings.'
                );

            }


            $stmt->bind_param(
                'sssssssssssssiisid',
                $defaults['business_name'],
                $defaults['logo'],
                $defaults['phone'],
                $defaults['email'],
                $defaults['website'],
                $defaults['address'],
                $defaults['vat_number'],
                $defaults['invoice_prefix'],
                $defaults['invoice_number'],
                $defaults['currency'],
                $defaults['currency_symbol'],
                $defaults['tax_rate'],
                $defaults['footer_message'],
                $defaults['show_logo'],
                $defaults['show_tax'],
                $defaults['show_customer_phone'],
                $defaults['show_payment_status'],
                $defaults['show_qr'],
                $defaults['delivery_charge']
            );

        }


        if (!$stmt->execute()) {

            $error = $stmt->error;

            $stmt->close();

            throw new Exception(
                'Unable to create settings row: ' .
                $error
            );

        }


        $stmt->close();


        return true;
    }
}


/* =========================================================
   GET ALL SETTINGS
========================================================= */

if (!function_exists('get_all_settings')) {

    function get_all_settings()
    {
        global $conn;

        static $settings = null;


        if ($settings !== null) {

            return $settings;

        }


        ensure_settings_row();


        $settings = [];


        $result = $conn->query(
            "SELECT *
             FROM bill_settings
             ORDER BY id ASC
             LIMIT 1"
        );


        if ($result && $row = $result->fetch_assoc()) {

            $settings = $row;

        }


        /*
         * Fill missing values with defaults.
         */

        $defaults = gc_default_settings();


        foreach ($defaults as $key => $value) {

            if (
                !array_key_exists(
                    $key,
                    $settings
                )
            ) {

                $settings[$key] = $value;

            }

        }


        return $settings;
    }
}


/* =========================================================
   GET ONE SETTING
========================================================= */

if (!function_exists('get_setting')) {

    function get_setting($key, $default = null)
    {
        $settings = get_all_settings();


        if (
            array_key_exists(
                $key,
                $settings
            )
        ) {

            $value = $settings[$key];


            /*
             * Treat NULL as default.
             */

            if ($value !== null) {

                return $value;

            }

        }


        return $default;
    }
}


/* =========================================================
   GET SETTING AS URL
========================================================= */

if (!function_exists('get_setting_url')) {

    function get_setting_url(
        $key = 'logo',
        $fallback = ''
    ) {

        $value = get_setting(
            $key,
            $fallback
        );


        return setting_url(
            $value,
            $fallback
        );
    }
}


/* =========================================================
   CLEAR SETTINGS CACHE
========================================================= */

if (!function_exists('refresh_settings')) {

    function refresh_settings()
    {
        /*
         * PHP static variables cannot be directly reset
         * from another function. Reloading the page creates
         * a new request/cache automatically.
         *
         * This function is kept for compatibility.
         */

        return true;
    }
}


/* =========================================================
   ESCAPE OUTPUT
========================================================= */

if (!function_exists('gc_e')) {

    function gc_e($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


/* =========================================================
   DELETE OLD CUSTOM LOGO
========================================================= */

if (!function_exists('delete_custom_logo')) {

    function delete_custom_logo($path)
    {
        $path = str_replace(
            '\\',
            '/',
            trim((string) $path)
        );


        /*
         * Only delete files that were uploaded through
         * GlowCare's logo uploader.
         *
         * This prevents deleting:
         *
         * images/logo.png
         */

        if (
            strpos(
                $path,
                'admin/uploads/logos/'
            ) !== 0
        ) {

            return false;

        }


        $fullPath =
            gc_project_root() .
            DIRECTORY_SEPARATOR .
            str_replace(
                '/',
                DIRECTORY_SEPARATOR,
                $path
            );


        if (
            is_file($fullPath)
        ) {

            return @unlink($fullPath);

        }


        return false;
    }
}

?>