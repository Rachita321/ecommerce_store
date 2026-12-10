<?php

require_once 'vendor/autoload.php';

$client = new Google\Client();

// Load your downloaded JSON credentials
$client->setAuthConfig(__DIR__ . '/config/google_credentials.json');

// Permissions we need
$client->addScope("email");
$client->addScope("profile");

// Redirect URL (must match Google Cloud)
$client->setRedirectUri("http://localhost/ecommerce_store/google-callback.php");

// Prompt user to choose an account
$client->setPrompt("select_account");