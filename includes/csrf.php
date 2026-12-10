<?php

/* =========================================================
   GLOWCARE — CSRF PROTECTION
========================================================= */

require_once __DIR__ . '/session.php';


/**
 * Get or create the CSRF token for the current session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Return a hidden input field containing the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}


/**
 * Verify the CSRF token on a POST request.
 * Dies with 403 if the token is missing or wrong.
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        die('Security token expired. Please refresh the page and try again.');
    }
}


/**
 * Backwards-compatible alias — returns bool instead of dying.
 * Use this when you want to handle the failure yourself (e.g. flash + redirect).
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || $token === null || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}