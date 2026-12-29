<?php
/*
 * local-dev/router.php - Run the Vercel version on your own computer
 * It copies what vercel.json does: /assets/* are normal files, everything else goes to api/index.php.
 *
 * Usage (from the bookeasy-vercel folder):
 *   php -S localhost:8000 local-dev/router.php
 * with environment variables DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, DB_SSL=false, ADMIN_EMAIL, ADMIN_PASSWORD
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = dirname(__DIR__);

if (strpos($path, '/assets/') === 0 && is_file($root . $path)) {
    return false; // serve CSS / JS as normal files
}

$_GET['__path'] = (strpos($path, '/api/') === 0) ? '/not-found' : $path;
require $root . '/api/index.php';
