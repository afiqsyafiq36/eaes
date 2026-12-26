<?php
/**
 * Ciri tambahan page login: Cloudflare Turnstile (semakan bot) dan log masuk Google.
 * Kunci disimpan dalam auth_config.php (tidak di-commit). Tanpa kunci, ciri disembunyikan.
 */
function extras_config($key)
{
    static $config = null;
    if ($config === null) {
        $config = is_file(__DIR__ . '/auth_config.php') ? (array) include __DIR__ . '/auth_config.php' : [];
    }
    return trim((string) ($config[$key] ?? ''));
}

function turnstile_on()
{
    return extras_config('turnstile_site_key') !== '' && extras_config('turnstile_secret_key') !== '';
}

function google_on()
{
    return extras_config('google_client_id') !== '';
}

// GET atau POST ke servis luar; null jika server tidak dapat dihubungi
if (!function_exists('eaes_http')) {
    function eaes_http($url, $post = null)
    {
        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
            if ($post !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
            }
            $body = curl_exec($curl);
            curl_close($curl);
        } else {
            $options = ['timeout' => 8];
            if ($post !== null) {
                $options += ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query($post)];
            }
            $body = @file_get_contents($url, false, stream_context_create(['http' => $options]));
        }
        $data = is_string($body) ? json_decode($body, true) : null;
        return is_array($data) ? $data : null;
    }
}

function turnstile_passed()
{
    if (!turnstile_on()) {
        return true;
    }
    $token = (string) ($_POST['cf-turnstile-response'] ?? '');
    if ($token === '') {
        return false;
    }
    $result = eaes_http('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'secret' => extras_config('turnstile_secret_key'),
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]);
    if ($result === null) {
        // Jika hosting tidak dapat hubungi Cloudflare, jangan kunci semua orang; had cubaan login masih berfungsi
        error_log('Turnstile tidak dapat dihubungi');
        return true;
    }
    return !empty($result['success']);
}

function login_widgets_script()
{
    static $added = false;
    if (!$added) {
        $added = true;
        echo '<script src="js/login-widgets.js?v=' . filemtime(__DIR__ . '/js/login-widgets.js') . '" defer></script>';
    }
}

function turnstile_widget()
{
    if (turnstile_on()) {
        echo '<div class="cf-turnstile" data-sitekey="' . eh(extras_config('turnstile_site_key')) . '" data-theme="auto" data-size="flexible"></div>';
        login_widgets_script();
    }
}

function google_button($action = 'prosesgoogle.php', $divider = true, $text = 'signin_with')
{
    if (!google_on()) {
        return;
    }
    if ($divider) {
        echo '<div class="or"><span>atau</span></div>';
    }
    echo '<form id="googleForm" action="' . eh($action) . '" method="post">' . csrf_field();
    echo '<input type="hidden" name="credential"><input type="hidden" name="remember" value="">';
    echo '<div id="googleButton" data-text="' . eh($text) . '" data-client-id="' . eh(extras_config('google_client_id')) . '"></div></form>';
    login_widgets_script();
}

function base64url($value)
{
    return (string) base64_decode(strtr($value, '-_', '+/'));
}

// Sahkan ID token Google: tandatangan, pengeluar, penerima dan tarikh luput
function google_verify($jwt)
{
    $parts = explode('.', (string) $jwt);
    if (count($parts) !== 3 || !google_on()) {
        return null;
    }
    $header = json_decode(base64url($parts[0]), true);
    $claims = json_decode(base64url($parts[1]), true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256') {
        return null;
    }
    $certs = eaes_http('https://www.googleapis.com/oauth2/v1/certs');
    $cert = $certs[(string) ($header['kid'] ?? '')] ?? null;
    if (!$cert || openssl_verify($parts[0] . '.' . $parts[1], base64url($parts[2]), $cert, OPENSSL_ALGO_SHA256) !== 1) {
        return null;
    }
    $valid = in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        && ($claims['aud'] ?? '') === extras_config('google_client_id')
        && (int) ($claims['exp'] ?? 0) > time()
        && !empty($claims['sub']);
    return $valid ? $claims : null;
}

/**
 * Cari akaun pelajar/pensyarah untuk identiti Google.
 * Kali pertama ikut email yang disahkan (mesti tepat satu akaun), selepas itu ikut ID Google.
 */
function google_account($db, array $claims)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS google_links (
        google_sub VARCHAR(64) PRIMARY KEY,
        user_id INT NOT NULL,
        email VARCHAR(190) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $sub = (string) $claims['sub'];
    $link = remember_query($db, 'SELECT * FROM google_links WHERE google_sub = ?', 's', $sub);
    if ($link) {
        $account = remember_account($db, 'pelajar', $link['user_id']);
        // Ikatan terbatal jika email akaun diubah atau akaun dipadam
        if ($account && strcasecmp(trim($account['email']), $link['email']) === 0) {
            return $account;
        }
        remember_query($db, 'DELETE FROM google_links WHERE google_sub = ?', 's', $sub);
    }
    $email = trim((string) ($claims['email'] ?? ''));
    if ($email === '' || !filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        return null;
    }
    $count = remember_query($db, 'SELECT COUNT(*) AS n, MIN(id) AS id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE LOWER(TRIM(email)) = LOWER(?)', 's', $email);
    if ((int) $count['n'] !== 1) {
        return null;
    }
    $account = remember_account($db, 'pelajar', $count['id']);
    remember_query($db, 'INSERT INTO google_links (google_sub, user_id, email) VALUES (?, ?, ?)', 'sis', $sub, (int) $account['id'], trim($account['email']));
    return $account;
}

// Admin: tiada padanan email. Akaun Google mesti dihubungkan dahulu dari profil admin.
function google_admin_table($db)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS google_admin_links (
        google_sub VARCHAR(64) PRIMARY KEY,
        admin_id INT NOT NULL UNIQUE,
        email VARCHAR(190) NOT NULL,
        password_mark CHAR(64) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function google_admin_link($db, $admin_id, array $claims)
{
    google_admin_table($db);
    $account = remember_account($db, 'admin', $admin_id);
    $sub = (string) $claims['sub'];
    // Satu akaun Google untuk satu admin
    remember_query($db, 'DELETE FROM google_admin_links WHERE admin_id = ? OR google_sub = ?', 'is', (int) $admin_id, $sub);
    remember_query($db, 'INSERT INTO google_admin_links (google_sub, admin_id, email, password_mark) VALUES (?, ?, ?, ?)', 'siss', $sub, (int) $admin_id, (string) ($claims['email'] ?? ''), hash('sha256', $account['password']));
}

function google_admin_account($db, array $claims)
{
    google_admin_table($db);
    $link = remember_query($db, 'SELECT * FROM google_admin_links WHERE google_sub = ?', 's', (string) $claims['sub']);
    $account = $link ? remember_account($db, 'admin', $link['admin_id']) : null;
    // Tukar atau reset kata laluan akan memutuskan hubungan Google
    if (!$account || !hash_equals($link['password_mark'], hash('sha256', $account['password']))) {
        return null;
    }
    return $account;
}
