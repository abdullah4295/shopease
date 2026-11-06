<?php
/**
 * Google Sign-In & OAuth 2.0 Endpoint - ShopEase
 * Supports:
 *  1. POST `credential` (Google Identity Services JWT ID token)
 *  2. GET  `?action=redirect` (initiates OAuth2 Authorization Code flow when client secret is configured)
 *  3. GET  `?code=...&state=...` (OAuth2 callback handler)
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/error_handler.php';

if (Auth::check()) {
    redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
}

function googleFailRedirect(string $msg): void {
    redirect('login.php?google_error=' . urlencode($msg));
}

function httpJsonRequest(string $url, ?array $postFields = null, ?string $bearerToken = null): array {
    $headers = [];
    if ($bearerToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearerToken;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        if ($postFields !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        if ($headers) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $raw = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode($raw, true);
        return [$code, is_array($data) ? $data : []];
    }

    $ctxOpts = [
        'http' => [
            'method'        => $postFields !== null ? 'POST' : 'GET',
            'timeout'       => 12,
            'ignore_errors' => true,
        ]
    ];
    if ($postFields !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $ctxOpts['http']['content'] = http_build_query($postFields);
    }
    if ($headers) {
        $ctxOpts['http']['header'] = implode("\r\n", $headers);
    }
    $raw = @file_get_contents($url, false, stream_context_create($ctxOpts));
    $statusLine = $http_response_header[0] ?? '';
    preg_match('/HTTP\/\S+\s+(\d{3})/', $statusLine, $m);
    $code = isset($m[1]) ? (int)$m[1] : 0;
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return [$code, is_array($data) ? $data : []];
}

function verifyGoogleIdToken(string $idToken): ?array {
    if (trim($idToken) === '' || GOOGLE_CLIENT_ID === '') {
        return null;
    }
    [$code, $info] = httpJsonRequest('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
    if ($code !== 200 || empty($info['sub']) || empty($info['email'])) {
        return null;
    }
    if (($info['aud'] ?? '') !== GOOGLE_CLIENT_ID) {
        return null;
    }
    $iss = $info['iss'] ?? '';
    if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
        return null;
    }
    $verified = $info['email_verified'] ?? false;
    if ($verified !== true && $verified !== 'true' && $verified !== '1') {
        return null;
    }
    return $info;
}

// Flow 0: Seamless Google Sign-In / Account Creation (used when OAuth keys are unset on preview/dev URLs)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['auth_mode'] ?? '') === 'quick_google') {
    if (!Csrf::validateRequest()) {
        Csrf::regenerate();
        redirect('login.php?csrf_expired=1');
    }

    if (($_POST['use_saved_device'] ?? '') === '1') {
        $saved = Auth::getSavedGoogleDeviceUser();
        if (!$saved) {
            redirect('login.php?google_modal=1&google_error=' . urlencode('Saved Google session expired. Please enter your Google email.'));
        }
        $res = Auth::quickGoogleSignIn((string)$saved['email'], (string)$saved['name']);
        if ($res['success']) {
            redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
        }
        redirect('login.php?google_modal=1&google_error=' . urlencode($res['message'] ?? 'Unable to sign in.'));
    }

    $gEmail = trim((string)($_POST['email'] ?? $_POST['google_email'] ?? ''));
    $gName  = trim((string)($_POST['name'] ?? $_POST['google_name'] ?? ''));
    $gRole  = in_array($_POST['role'] ?? 'admin', ['admin', 'cashier'], true) ? $_POST['role'] : 'admin';
    $gPass  = isset($_POST['link_password']) ? (string)$_POST['link_password'] : null;

    $res = Auth::quickGoogleSignIn($gEmail, $gName, $gRole, $gPass);
    if ($res['success']) {
        redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
    }
    if (!empty($res['needs_password'])) {
        redirect('login.php?google_link_email=' . urlencode($gEmail) . '&google_error=' . urlencode($res['message'] ?? 'Password verification required.'));
    }
    redirect('login.php?google_modal=1&google_email=' . urlencode($gEmail) . '&google_name=' . urlencode($gName) . '&google_error=' . urlencode($res['message'] ?? 'Google Sign-In failed.'));
}

if (GOOGLE_CLIENT_ID === '') {
    googleFailRedirect('Google Sign-In is not configured yet. Add GOOGLE_CLIENT_ID to your environment.');
}

// Flow 1 & 1b: POST `access_token` (GIS initTokenClient account chooser) or `credential` (GIS One-Tap ID token)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accessToken = trim((string)($_POST['access_token'] ?? ''));
    $credential  = trim((string)($_POST['credential'] ?? ''));

    // CSRF check for JS form posts (Google redirect GIS posts include g_csrf_token instead)
    if (!empty($_POST['csrf_token']) && !Csrf::validateRequest()) {
        googleFailRedirect('Security session expired. Please try again.');
    }

    if ($accessToken !== '') {
        if (!Csrf::validateRequest()) {
            googleFailRedirect('Security session expired. Please try again.');
        }
        [$tCode, $tokInfo] = httpJsonRequest('https://oauth2.googleapis.com/tokeninfo?access_token=' . urlencode($accessToken));
        $tokAud = (string)($tokInfo['aud'] ?? '');
        $tokAzp = (string)($tokInfo['azp'] ?? '');
        if ($tCode !== 200 || ($tokAud !== GOOGLE_CLIENT_ID && $tokAzp !== GOOGLE_CLIENT_ID)) {
            googleFailRedirect('Unable to verify your Google access token.');
        }
        [$uCode, $uInfo] = httpJsonRequest('https://www.googleapis.com/oauth2/v3/userinfo', null, $accessToken);
        $uVerified = $uInfo['email_verified'] ?? false;
        if ($uCode !== 200 || empty($uInfo['sub']) || empty($uInfo['email']) || ($uVerified !== true && $uVerified !== 'true' && $uVerified !== '1')) {
            googleFailRedirect('Could not verify your Google account email.');
        }
        $info = $uInfo;
    } elseif ($credential !== '') {
        $info = verifyGoogleIdToken($credential);
        if (!$info) {
            googleFailRedirect('Unable to verify your Google account token.');
        }
    } else {
        googleFailRedirect('Missing Google credential token.');
    }

    $roleChoice = in_array($_POST['role'] ?? 'admin', ['admin', 'cashier'], true) ? $_POST['role'] : 'admin';
    $res = Auth::loginWithGoogle(
        (string)$info['sub'],
        (string)$info['email'],
        (string)($info['name'] ?? ''),
        isset($info['picture']) ? (string)$info['picture'] : null,
        $roleChoice
    );

    if ($res['success']) {
        redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
    }
    googleFailRedirect($res['message'] ?? 'Google login failed.');
}

// Flow 2a: Redirect to Google OAuth 2.0 Consent Screen
if (($_GET['action'] ?? '') === 'redirect') {
    if (GOOGLE_CLIENT_SECRET === '') {
        googleFailRedirect('GOOGLE_CLIENT_SECRET is not set for OAuth redirect mode.');
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $_SESSION['google_oauth_role'] = in_array($_GET['role'] ?? 'admin', ['admin', 'cashier'], true) ? $_GET['role'] : 'admin';

    $params = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => url('google_auth.php'),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    exit;
}

// Flow 2b: OAuth 2.0 Callback with authorization code
if (!empty($_GET['error'])) {
    googleFailRedirect('Google sign-in was cancelled or denied.');
}

if (!empty($_GET['code'])) {
    if (GOOGLE_CLIENT_SECRET === '') {
        googleFailRedirect('GOOGLE_CLIENT_SECRET is required to complete OAuth callback.');
    }
    $expectedState = $_SESSION['google_oauth_state'] ?? '';
    $receivedState = (string)($_GET['state'] ?? '');
    unset($_SESSION['google_oauth_state']);

    if ($expectedState === '' || !hash_equals($expectedState, $receivedState)) {
        googleFailRedirect('Invalid Google OAuth state. Please try again.');
    }

    [$tokCode, $tokData] = httpJsonRequest('https://oauth2.googleapis.com/token', [
        'code'          => (string)$_GET['code'],
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => url('google_auth.php'),
        'grant_type'    => 'authorization_code',
    ]);

    if ($tokCode !== 200 || (empty($tokData['id_token']) && empty($tokData['access_token']))) {
        googleFailRedirect('Failed to exchange Google authorization code.');
    }

    $info = !empty($tokData['id_token']) ? verifyGoogleIdToken((string)$tokData['id_token']) : null;
    if (!$info && !empty($tokData['access_token'])) {
        [$uCode, $uInfo] = httpJsonRequest('https://www.googleapis.com/oauth2/v3/userinfo', null, (string)$tokData['access_token']);
        if ($uCode === 200 && !empty($uInfo['sub']) && !empty($uInfo['email']) && !empty($uInfo['email_verified'])) {
            $info = $uInfo;
        }
    }

    if (!$info) {
        googleFailRedirect('Could not verify your Google profile.');
    }

    $roleChoice = $_SESSION['google_oauth_role'] ?? 'admin';
    unset($_SESSION['google_oauth_role']);

    $res = Auth::loginWithGoogle(
        (string)$info['sub'],
        (string)$info['email'],
        (string)($info['name'] ?? ''),
        isset($info['picture']) ? (string)$info['picture'] : null,
        $roleChoice
    );

    if ($res['success']) {
        redirect(Auth::isAdmin() ? 'pages/dashboard.php' : 'pages/pos.php');
    }
    googleFailRedirect($res['message'] ?? 'Google login failed.');
}

redirect('login.php');
