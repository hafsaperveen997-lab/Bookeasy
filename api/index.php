<?php
/*
 * api/index.php - The ONE entry point Vercel runs for every page
 * ---------------------------------------------------------------
 * Vercel's free plan limits how many PHP "functions" a project can have, so instead of
 * 17 separate functions, every request comes here and this file loads the right page
 * from the api/_app folder (the normal project files, unchanged).
 *
 *   /                -> _app/index.php
 *   /book.php        -> _app/book.php
 *   /admin/          -> _app/admin/index.php
 *   /admin/users.php -> _app/admin/users.php
 */

$app = __DIR__ . '/_app';

// The page the visitor asked for (vercel.json passes it as ?__path=...)
$path = $_GET['__path'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
unset($_GET['__path']);

// Keep the visitor's own query values (e.g. ?status=pending) in case the rewrite dropped them
parse_str((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY), $originalQuery);
unset($originalQuery['__path']);
$_GET += $originalQuery;
$_REQUEST = $_GET + $_POST;
$path = '/' . ltrim(rawurldecode((string)$path), '/');

if ($path === '/') {
    $path = '/index.php';
}
if ($path === '/admin') {                  // add the trailing slash so relative links work
    header('Location: /admin/');
    exit;
}
if ($path === '/admin/') {
    $path = '/admin/index.php';
}

// Only real pages are allowed: /page.php or /admin/page.php (never includes/ or other files)
if (!preg_match('#^/(admin/)?[a-z_]+\.php$#', $path) || !is_file($app . $path)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Page not found</title>'
       . '<link rel="stylesheet" href="/assets/css/style.css"></head><body>'
       . '<main class="main"><div class="container"><div class="empty-state">'
       . '<h3>Page not found</h3><p>The page you are looking for does not exist.</p>'
       . '<a class="btn btn-primary" href="/">Go to Homepage</a></div></div></main></body></html>';
    exit;
}

$file = $app . $path;

// Make the page think it was opened directly (header.php uses PHP_SELF for the menu)
$_SERVER['PHP_SELF']        = $path;
$_SERVER['SCRIPT_NAME']     = $path;
$_SERVER['SCRIPT_FILENAME'] = $file;

// Run the page from its own folder, so its require_once '../includes/...' paths work
chdir(dirname($file));
require $file;
