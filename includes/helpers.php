<?php

/* =========================================================
   GLOWCARE — SHARED HELPERS
========================================================= */


/**
 * Escape a value for HTML output.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/**
 * Calculate the final price after applying a percentage discount.
 */
function calculateFinalPrice($price, $discount): float
{
    $price    = max(0, (float) $price);
    $discount = max(0, min(100, (float) $discount));

    if ($discount <= 0) {
        return round($price, 2);
    }

    return round(
        $price - ($price * $discount / 100),
        2
    );
}


/**
 * Format a price for display.
 */
function formatPrice($amount, string $currency = 'NPR'): string
{
    return $currency . ' ' . number_format(
        max(0, (float) $amount),
        2
    );
}


/**
 * Format a discount without trailing zeros. Example: "20% OFF"
 */
function formatDiscount($discount): string
{
    $discount = max(0, min(100, (float) $discount));

    if ($discount <= 0) {
        return '';
    }

    $number = rtrim(
        rtrim(number_format($discount, 2), '0'),
        '.'
    );

    return $number . '% OFF';
}


/**
 * URL-encode each segment of an image path.
 * Keeps slashes, encodes spaces and special chars.
 */
function encodeImagePath(string $path): string
{
    $parts = explode('/', $path);

    $parts = array_map(function ($part) {
        return rawurlencode($part);
    }, $parts);

    return implode('/', $parts);
}


/**
 * Get the correct path to a product image.
 */
function productImagePath($image): string
{
    $image = trim(str_replace('\\', '/', (string) $image));

    if ($image === '') {
        return 'images/default-product.jpg';
    }

    /* External URL — return as-is */
    if (preg_match('/^(https?:\/\/|data:image\/)/i', $image)) {
        return $image;
    }

    /* Remove leading slash */
    $image = ltrim($image, '/');

    /* Remove project folder prefix */
    if (str_starts_with($image, 'ecommerce_store/')) {
        $image = substr($image, strlen('ecommerce_store/'));
    }

    /* Already has images/ prefix */
    if (str_starts_with($image, 'images/')) {
        return encodeImagePath($image);
    }

    /* Old uploads path */
    if (str_starts_with($image, 'uploads/')) {
        return encodeImagePath('images/' . basename($image));
    }

    /* Just a filename */
    return encodeImagePath('images/' . basename($image));
}


/**
 * Get the correct path to a profile image.
 */
function profileImagePath($image): string
{
    $image = trim(str_replace('\\', '/', (string) $image));

    if ($image === '') {
        return 'images/default-user.png';
    }

    if (preg_match('/^(https?:\/\/|data:image\/)/i', $image)) {
        return $image;
    }

    $image = ltrim($image, '/');

    if (str_starts_with($image, 'ecommerce_store/')) {
        $image = substr($image, strlen('ecommerce_store/'));
    }

    if (str_starts_with($image, 'uploads/')) {
        return encodeImagePath('uploads/' . basename($image));
    }

    return encodeImagePath('uploads/' . basename($image));
}