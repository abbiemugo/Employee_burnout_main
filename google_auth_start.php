<?php

/**
 * Starts Google OAuth to obtain a refresh token for Gmail API (once per workspace).
 * Works with or without Composer (manual authorize URL).
 * Restrict or disable in production after configuration is finished.
 */

declare(strict_types=1);

session_start();

$configPath = __DIR__ . '/config/email.local.php';
if (!is_file($configPath)) {
    exit('Missing config/email.local.php — copy config/email.example.php first.');
}

$cfg = include $configPath;
if (!is_array($cfg)) {
    exit('Invalid config/email.local.php');
}

$setupSecret = trim((string) ($cfg['oauth_setup_secret'] ?? ''));
if ($setupSecret === '') {
    $fromEnv = getenv('GOOGLE_OAUTH_SETUP_SECRET');
    if ($fromEnv !== false && $fromEnv !== '') {
        $setupSecret = (string) $fromEnv;
    }
}
if ($setupSecret !== '' && ($_GET['key'] ?? '') !== $setupSecret) {
    http_response_code(403);
    exit('Forbidden.');
}

$clientId = (string) ($cfg['google_client_id'] ?? '');
$secret = (string) ($cfg['google_client_secret'] ?? '');
$redirect = (string) ($cfg['google_redirect_uri'] ?? '');

if ($clientId === '' || $secret === '' || $redirect === '') {
    exit('Configure google_client_id, google_client_secret, and google_redirect_uri in email.local.php');
}

$state = bin2hex(random_bytes(16));
$_SESSION['gmail_oauth_state'] = $state;

$autoload = __DIR__ . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;

    $client = new Google\Client();
    $client->setApplicationName('Burnout Care mail');
    $client->setClientId($clientId);
    $client->setClientSecret($secret);
    $client->setRedirectUri($redirect);
    $client->addScope('https://www.googleapis.com/auth/gmail.send');
    $client->setAccessType('offline');
    $client->setPrompt('consent');
    $client->setState($state);

    header('Location: ' . $client->createAuthUrl());
    exit;
}

require_once __DIR__ . '/includes/google_oauth_http.php';
header('Location: ' . google_oauth_authorize_url($clientId, $redirect, $state));
