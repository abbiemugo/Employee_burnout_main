<?php

declare(strict_types=1);

/**
 * Minimal Google OAuth “web client” flow without google/apiclient (for one-time refresh token setup).
 */

function google_oauth_authorize_url(
    string $clientId,
    string $redirectUri,
    string $state,
    string $scope = 'https://www.googleapis.com/auth/gmail.send'
): string {
    $params = [
        'response_type' => 'code',
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'scope' => $scope,
        'access_type' => 'offline',
        'prompt' => 'consent',
        'state' => $state,
    ];

    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/**
 * @return array<string, mixed>|null Decoded token payload, or null on failure
 */
function google_oauth_exchange_authorization_code(
    string $clientId,
    string $clientSecret,
    string $redirectUri,
    string $code
): ?array {
    if (!extension_loaded('curl')) {
        return null;
    }

    $payload = http_build_query([
        'code' => $code,
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code',
    ], '', '&');

    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) {
        return null;
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    google_oauth_curl_http_version($ch);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_TIMEOUT, 35);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded',
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err !== '' || !is_string($body) || ($status ?? 0) < 200 || ($status ?? 0) >= 300) {
        return null;
    }

    $decoded = json_decode($body, true);

    return is_array($decoded) ? $decoded : null;
}

/** @param resource|\CurlHandle $ch */
function google_oauth_curl_http_version(mixed $ch): void
{
    if (defined('CURL_HTTP_VERSION_2TLS')) {
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2TLS);
    } else {
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    }
}
