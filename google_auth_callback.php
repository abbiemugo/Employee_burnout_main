<?php



/**

 * Handles Google OAuth redirect; displays refresh_token to paste into config/email.local.php

 * Works with or without Composer (cURL token exchange).

 */



declare(strict_types=1);



session_start();



if (!isset($_GET['code'])) {

    exit('Missing code. Open google_auth_start.php first.');

}



$stateGet = isset($_GET['state']) ? (string) $_GET['state'] : '';

$expected = isset($_SESSION['gmail_oauth_state']) ? (string) $_SESSION['gmail_oauth_state'] : '';

unset($_SESSION['gmail_oauth_state']);



if ($expected === '' || !hash_equals($expected, $stateGet)) {

    exit('OAuth state mismatch. Start again from google_auth_start.php.');

}



$configPath = __DIR__ . '/config/email.local.php';

if (!is_file($configPath)) {

    exit('Missing config/email.local.php.');

}



$cfg = include $configPath;

if (!is_array($cfg)) {

    exit('Invalid email.local.php');

}



$clientId = (string) ($cfg['google_client_id'] ?? '');

$secret = (string) ($cfg['google_client_secret'] ?? '');

$redirect = (string) ($cfg['google_redirect_uri'] ?? '');



if ($clientId === '' || $secret === '' || $redirect === '') {

    exit('Incomplete Google OAuth settings in email.local.php.');

}



$token = null;

$exchangeError = false;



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



    try {

        $token = $client->fetchAccessTokenWithAuthCode((string) $_GET['code']);

    } catch (Throwable $e) {

        exit('OAuth exchange failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));

    }

} else {

    require_once __DIR__ . '/includes/google_oauth_http.php';

    $token = google_oauth_exchange_authorization_code($clientId, $secret, $redirect, (string) $_GET['code']);

    if ($token === null) {

        $exchangeError = true;

    }

}



header('Content-Type: text/html; charset=utf-8');



if ($exchangeError || !is_array($token)) {

    echo '<p>OAuth code exchange failed. Enable PHP <strong>curl</strong>, or run <code>composer install</code> '

        . 'and try again.</p>';

    exit;

}



$refresh = isset($token['refresh_token']) ? (string) $token['refresh_token'] : '';



echo '<p><strong>Copy the refresh_token into</strong> <code>config/email.local.php</code> '

    . '(key <code>google_refresh_token</code>), confirm <code>mail_from_email</code> '

    . 'matches the Google account that signed in, then try “Forgot password” again.</p>';



if ($refresh === '') {

    echo '<div style="margin:16px 0;padding:12px;border:2px solid #c90;">Google did '

        . '<strong>not</strong> return a refresh token — revoke app access once in '

        . '<a href="https://myaccount.google.com/permissions">Google Account → Security '

        . '→ Third-party access</a> and run <code>google_auth_start.php</code> again.</div>';

}



echo '<h3 style="margin-top:24px;font-family:sans-serif">Access token bundle (reference)</h3>';

echo '<pre style="overflow:auto;background:#eee;padding:12px;">';

echo htmlspecialchars(json_encode($token, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');

echo '</pre>';



if ($refresh !== '') {

    echo '<h3 style="margin-top:24px;font-family:sans-serif">Refresh token only</h3>';

    echo '<pre style="overflow:auto;background:#e8fde8;padding:12px;word-break:break-all;">';

    echo htmlspecialchars($refresh, ENT_QUOTES, 'UTF-8');

    echo '</pre>';

}

