<?php
/*
 * config.php  (VERCEL VERSION)
 * ----------------------------
 * Included at the top of EVERY page.
 * 1. Connects PHP to the MySQL database (TiDB Cloud, over a secure SSL connection).
 * 2. Starts the session, stored in the database (see session_handler.php).
 * 3. Creates the admin account the first time the site runs.
 *
 * No passwords are written in this file. All secret values come from
 * "Environment Variables" that you set in the Vercel dashboard:
 *   DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, ADMIN_EMAIL, ADMIN_PASSWORD
 */

date_default_timezone_set('Asia/Karachi');

// Read an environment variable, or use a default value
function env($key, $default = null)
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

// ---- Database settings (from Vercel Environment Variables) ----
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int)env('DB_PORT', 4000));      // TiDB Cloud uses port 4000
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'bookeasy'));
define('DB_SSL',  env('DB_SSL', 'true') === 'true'); // TiDB Cloud requires SSL

// The site runs at the root of the domain (https://your-site.vercel.app/)
define('BASE_URL', '/');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_init();
    $flags = 0;
    if (DB_SSL) {
        // Use the server's list of trusted certificates to verify the database (secure connection)
        $ca = env('DB_SSL_CA', '/etc/pki/tls/certs/ca-bundle.crt');
        $conn->ssl_set(null, null, is_file($ca) ? $ca : null, null, null);
        $flags = MYSQLI_CLIENT_SSL;
    }
    $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT, null, $flags);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Do not show technical details to visitors
    error_log('Database connection failed: ' . $e->getMessage());
    die('<h2 style="font-family:sans-serif;color:#b91c1c">Database connection failed</h2>'
      . '<p style="font-family:sans-serif">Check the database Environment Variables in Vercel '
      . 'and make sure <b>database/bookeasy.sql</b> was run in TiDB Cloud.</p>');
}

// ---- Sessions saved in the database ----
require_once __DIR__ . '/session_handler.php';
session_set_save_handler(new DbSessionHandler($conn), true);

$isHttps = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS']);
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,  // cookie only sent over https on Vercel
    'httponly' => true,      // JavaScript cannot read the session cookie
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Create the admin account the first time the site runs ----
// The admin email/password come from the ADMIN_EMAIL and ADMIN_PASSWORD environment variables.
$adminEmail = env('ADMIN_EMAIL');
$adminPlain = env('ADMIN_PASSWORD');
if ($adminEmail && $adminPlain) {
    $result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
    if ((int)$result->fetch_assoc()['total'] === 0) {
        $adminName = 'Administrator';
        $adminPass = password_hash($adminPlain, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->bind_param('sss', $adminName, $adminEmail, $adminPass);
        $stmt->execute();
        $stmt->close();
    }
}

// Load the helper functions used by all pages
require_once __DIR__ . '/functions.php';
