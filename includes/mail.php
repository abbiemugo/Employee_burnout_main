<?php

declare(strict_types=1);

/** @var array<string, mixed>|null */
$GLOBALS['_mail_config_cache'] = null;

/** @return array<string, mixed> */
function mail_load_config(): array
{
    if ($GLOBALS['_mail_config_cache'] !== null) {
        return $GLOBALS['_mail_config_cache'];
    }

    $defaults = [
        'use_gmail_api' => false,
        'google_client_id' => '',
        'google_client_secret' => '',
        'google_refresh_token' => '',
        'google_redirect_uri' => '',
        'mail_from_email' => '',
        'mail_from_name' => 'Burnout Care',
    ];

    $local = dirname(__DIR__) . '/config/email.local.php';
    $fileCfg = is_file($local) ? include $local : [];
    if (!is_array($fileCfg)) {
        $fileCfg = [];
    }

    $cfg = array_merge($defaults, $fileCfg);

    $envBool = static function (?string $v): bool {
        if ($v === null || $v === '') {
            return false;
        }
        $v = strtolower(trim($v));

        return in_array($v, ['1', 'true', 'yes', 'on'], true);
    };

    foreach (
        [
            'google_client_id' => 'GOOGLE_CLIENT_ID',
            'google_client_secret' => 'GOOGLE_CLIENT_SECRET',
            'google_refresh_token' => 'GOOGLE_REFRESH_TOKEN',
            'google_redirect_uri' => 'GOOGLE_REDIRECT_URI',
            'mail_from_email' => 'MAIL_FROM_EMAIL',
            'mail_from_name' => 'MAIL_FROM_NAME',
        ] as $key => $envKey
    ) {
        $ev = getenv($envKey);
        if ($ev !== false && $ev !== '') {
            $cfg[$key] = $ev;
        }
    }

    $apiEnv = getenv('MAIL_USE_GMAIL_API');
    if ($apiEnv !== false && $apiEnv !== '') {
        $cfg['use_gmail_api'] = $envBool($apiEnv);
    }

    $GLOBALS['_mail_config_cache'] = $cfg;

    return $cfg;
}

/** @param array<string, mixed> $cfg */
function mail_gmail_credentials_ready(array $cfg): bool
{
    if (empty($cfg['use_gmail_api'])) {
        return false;
    }

    return $cfg['google_client_id'] !== ''
        && $cfg['google_client_secret'] !== ''
        && $cfg['google_refresh_token'] !== ''
        && $cfg['mail_from_email'] !== '';
}

/** @param array<string, mixed> $cfg */
function mail_send_via_gmail_api(array $cfg, string $to, string $subject, string $bodyText): bool
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    $rawMime = mail_build_gmail_raw(
        (string) $cfg['mail_from_email'],
        (string) $cfg['mail_from_name'],
        $to,
        $subject,
        $bodyText
    );
    $rawB64 = rtrim(strtr(base64_encode($rawMime), '+/', '-_'), '=');

    if (is_file($autoload)) {
        require_once $autoload;

        $client = new Google\Client();
        $client->setClientId((string) $cfg['google_client_id']);
        $client->setClientSecret((string) $cfg['google_client_secret']);
        if (trim((string) $cfg['google_redirect_uri']) !== '') {
            $client->setRedirectUri((string) $cfg['google_redirect_uri']);
        }
        $client->addScope('https://www.googleapis.com/auth/gmail.send');
        $client->setAccessType('offline');
        $client->fetchAccessTokenWithRefreshToken((string) $cfg['google_refresh_token']);

        $access = $client->getAccessToken();
        if (!is_array($access) || empty($access['access_token'])) {
            return false;
        }

        $service = new Google\Service\Gmail($client);
        $message = new Google\Service\Gmail\Message();
        $message->setRaw($rawB64);
        $service->users_messages->send('me', $message);

        return true;
    }

    return mail_send_via_gmail_rest_curl((string) $cfg['google_client_id'], (string) $cfg['google_client_secret'], (string) $cfg['google_refresh_token'], $rawB64);
}

/**
 * When vendor/autoload.php is absent: Gmail REST via cURL only (Composer optional).
 *
 * On Windows curl may need SSL_CERT_FILE if corporate MITM certs break verification.
 */
function mail_send_via_gmail_rest_curl(
    string $clientId,
    string $clientSecret,
    string $refreshToken,
    string $rawMessageBase64Url
): bool {
    if (!extension_loaded('curl')) {
        throw new RuntimeException(
            'Gmail sending needs Composer (vendor/google/apiclient) or the PHP curl extension enabled.'
        );
    }

    $access = gmail_refresh_access_token_curl($clientId, $clientSecret, $refreshToken);
    if ($access === '') {
        return false;
    }

    $payload = json_encode(['raw' => $rawMessageBase64Url], JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        return false;
    }

    $ch = curl_init('https://gmail.googleapis.com/gmail/v1/users/me/messages/send');
    if ($ch === false) {
        return false;
    }

    gmail_set_default_curl_opts($ch);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $access,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $body = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    log_gmail_transport_error_if_any($curlErr !== '', is_string($body) ? $body : '', $status);

    $decoded = is_string($body) ? json_decode($body, true) : null;

    return $curlErr === '' && ($status ?? 0) >= 200 && ($status ?? 0) < 300
        && is_array($decoded)
        && isset($decoded['id']);
}

function gmail_refresh_access_token_curl(string $clientId, string $clientSecret, string $refreshToken): string
{
    $payload = http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'refresh_token' => $refreshToken,
        'grant_type' => 'refresh_token',
    ], '', '&');

    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) {
        return '';
    }

    gmail_set_default_curl_opts($ch);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $body = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    log_gmail_transport_error_if_any($curlErr !== '', is_string($body) ? $body : '', $status);

    if ($curlErr !== '' || ($status ?? 0) < 200 || ($status ?? 0) >= 300 || !is_string($body)) {
        return '';
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded) || empty($decoded['access_token'])) {
        return '';
    }

    return (string) $decoded['access_token'];
}

/** @param resource|\CurlHandle $ch result of curl_init() */
function gmail_set_default_curl_opts(mixed $ch): void
{
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if (defined('CURL_HTTP_VERSION_2TLS')) {
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2TLS);
    } else {
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    }
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_TIMEOUT, 35);
}

/**
 * Logs non-success Gmail / OAuth responses (and transport errors).
 */
function log_gmail_transport_error_if_any(bool $curlErr, string $body, mixed $status): void
{
    $okHttp = is_numeric($status) && (int) $status >= 200 && (int) $status < 300;
    if (!$curlErr && $okHttp) {
        return;
    }

    if ($curlErr) {
        error_log('Gmail transport error (curl) HTTP status: ' . (string) ($status ?? '?'));
    }

    if ($body === '') {
        return;
    }

    $preview = preg_replace('/\s+/', ' ', substr((string) $body, 0, 380)) ?: $body;

    error_log('Gmail / OAuth HTTP ' . (string) ($status ?? '?') . ' — ' . $preview);
}

function mail_build_gmail_raw(
    string $fromEmail,
    string $fromName,
    string $to,
    string $subject,
    string $plainBody
): string {
    $boundary = '__burnout_boundary_' . bin2hex(random_bytes(8));

    $encSubject = sprintf('=?UTF-8?B?%s?=', base64_encode($subject));
    $encFromName = sprintf('=?UTF-8?B?%s?=', base64_encode($fromName));
    $body = preg_replace("/\r\n|\r/", "\n", $plainBody) ?? $plainBody;
    $b64 = chunk_split(base64_encode($body), 76, "\r\n");

    return implode("\r\n", [
        'MIME-Version: 1.0',
        'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        'Subject: ' . $encSubject,
        'From: ' . $encFromName . ' <' . $fromEmail . '>',
        'To: ' . $to,
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        '',
        '--' . $boundary,
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim((string) $b64),
        '--' . $boundary . '--',
    ]) . "\r\n";
}

/**
 * Sends one plain-text email via Gmail API when configured; otherwise falls back to mail().
 */
function app_send_mail(string $to, string $subject, string $bodyText): bool
{
    $cfg = mail_load_config();

    if (mail_gmail_credentials_ready($cfg)) {
        try {
            return mail_send_via_gmail_api($cfg, $to, $subject, $bodyText);
        } catch (Throwable $e) {
            error_log('Gmail send failed: ' . $e->getMessage());

            return false;
        }
    }

    $fromEmail = trim((string) $cfg['mail_from_email']);
    $fromEmail = $fromEmail !== '' ? $fromEmail : 'noreply@localhost';
    $fromName = trim((string) $cfg['mail_from_name']);

    $mimeName = sprintf('=?UTF-8?B?%s?=', base64_encode($fromName !== '' ? $fromName : 'Burnout Care'));
    $mimeSubj = sprintf('=?UTF-8?B?%s?=', base64_encode($subject));
    $headers = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "From: {$mimeName} <{$fromEmail}>\r\n";

    return @mail($to, $mimeSubj, $bodyText, $headers);
}
