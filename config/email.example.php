<?php

/**
 * Copy this file to email.local.php and fill in secrets.
 * Never commit email.local.php.
 *
 * Google Cloud setup (summary):
 * 1. Create a project → APIs & Services → Enable "Gmail API".
 * 2. OAuth consent screen (External or Internal). Add scope: .../auth/gmail.send
 * 3. Credentials → Create OAuth client → type "Web application".
 *    Authorized redirect URI must match MAIL_GOOGLE_REDIRECT_URI below exactly
 *    (e.g. http://127.0.0.1:8000/google_auth_callback.php while testing).
 * 4. Open google_auth_start.php once (while php -S is running), sign in with the
 *    Google account that will send mail, approve scopes, copy refresh_token into this file.
 *    Composer is optional — without vendor/, authorize still works via the browser redirect;
 *    the callback needs PHP curl.
 * 5. Set mail_from_email to that same Google account address (Gmail sends as “me”).
 *
 * Optional: run `composer install` to use Google's official PHP client (`vendor/`). If you don't
 * use Composer, the app will still send through Gmail REST as long as PHP has the curl extension.
 */

declare(strict_types=1);

return [
    'use_gmail_api' => true,

    'google_client_id' => 'YOUR_CLIENT_ID.apps.googleusercontent.com',
    'google_client_secret' => 'YOUR_CLIENT_SECRET',

    /** From google_auth_callback.php after first OAuth completion */
    'google_refresh_token' => '',

    /** Must match Authorized redirect URIs in Google Cloud (web client) */
    'google_redirect_uri' => 'http://127.0.0.1:8000/google_auth_callback.php',

    /** Sending mailbox (usually your Gmail address) */
    'mail_from_email' => 'you@gmail.com',
    'mail_from_name' => 'Burnout Care',

    /**
     * If non-empty: google_auth_start.php must include ?key=... (avoid random visitors starting OAuth).
     * Example URL: google_auth_start.php?key=your-secret
     */
    'oauth_setup_secret' => '',
];
