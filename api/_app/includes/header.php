<?php
/*
 * header.php
 * ----------
 * Top part of every page: <head>, CSS link and the navigation bar.
 * Each page sets $pageTitle before including this file.
 * The menu changes depending on who is logged in (guest, user or admin).
 */
$pageTitle  = $pageTitle ?? 'BookEasy';
$currentPage = basename($_SERVER['PHP_SELF']);
$inAdmin     = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;

// Returns "active" for the menu link of the page we are on
function nav_active($file, $adminLink = false)
{
    global $currentPage, $inAdmin;
    return ($currentPage === $file && $inAdmin === $adminLink) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | BookEasy</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container nav-inner">
        <a href="<?= BASE_URL ?><?= $inAdmin ? 'admin/index.php' : 'index.php' ?>" class="logo">
            <span class="logo-icon">B</span> BookEasy
            <?php if ($inAdmin): ?><span class="badge badge-admin">Admin</span><?php endif; ?>
        </a>

        <!-- Hamburger button (only visible on small screens) -->
        <button class="nav-toggle" id="navToggle" aria-label="Open menu">&#9776;</button>

        <ul class="nav-links" id="navLinks">
            <?php if ($inAdmin && is_admin()): ?>
                <!-- Admin panel menu -->
                <li><a class="<?= nav_active('index.php', true) ?>" href="<?= BASE_URL ?>admin/index.php">Dashboard</a></li>
                <li><a class="<?= nav_active('appointments.php', true) ?>" href="<?= BASE_URL ?>admin/appointments.php">Appointments</a></li>
                <li><a class="<?= nav_active('services.php', true) ?>" href="<?= BASE_URL ?>admin/services.php">Services</a></li>
                <li><a class="<?= nav_active('users.php', true) ?>" href="<?= BASE_URL ?>admin/users.php">Users</a></li>
                <li><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>admin/logout.php">Logout</a></li>
            <?php elseif ($inAdmin): ?>
                <!-- Admin login page (not logged in yet) -->
                <li><a href="<?= BASE_URL ?>index.php">&larr; Back to Website</a></li>
            <?php elseif (is_logged_in()): ?>
                <!-- Logged-in user menu -->
                <li><a class="<?= nav_active('index.php') ?>" href="<?= BASE_URL ?>index.php">Home</a></li>
                <li><a class="<?= nav_active('services.php') ?>" href="<?= BASE_URL ?>services.php">Services</a></li>
                <li><a class="<?= nav_active('book.php') ?>" href="<?= BASE_URL ?>book.php">Book Now</a></li>
                <li><a class="<?= nav_active('my_appointments.php') ?>" href="<?= BASE_URL ?>my_appointments.php">My Appointments</a></li>
                <li class="nav-user">Hi, <?= e(explode(' ', $_SESSION['user_name'] ?? 'User')[0]) ?></li>
                <li><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>logout.php">Logout</a></li>
            <?php else: ?>
                <!-- Guest menu -->
                <li><a class="<?= nav_active('index.php') ?>" href="<?= BASE_URL ?>index.php">Home</a></li>
                <li><a class="<?= nav_active('services.php') ?>" href="<?= BASE_URL ?>services.php">Services</a></li>
                <li><a class="<?= nav_active('login.php') ?>" href="<?= BASE_URL ?>login.php">Login</a></li>
                <li><a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>register.php">Register</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<main class="main">
