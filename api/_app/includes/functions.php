<?php
/*
 * functions.php
 * -------------
 * Small helper functions that many pages need.
 * Keeping them in one place avoids writing the same code again and again.
 */

// Safely print user data in HTML (stops XSS attacks)
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Send the browser to another page and stop the script
function redirect($page)
{
    header('Location: ' . BASE_URL . $page);
    exit;
}

// ---------- Flash messages (one-time success / error messages) ----------
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // show only once
        echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
}

// ---------- Login checks ----------
// Users and admins are stored under DIFFERENT session keys:
//   user  -> $_SESSION['user_id'],  $_SESSION['user_name']
//   admin -> $_SESSION['admin_id'], $_SESSION['admin_name']
// So a user and the admin can both be logged in at the same time (e.g. in two tabs),
// and logging out of one does not log out the other.

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['admin_id']);
}

// Use at the top of pages that need a logged-in user
function require_login()
{
    if (!is_logged_in()) {
        set_flash('error', 'Please login first.');
        redirect('login.php');
    }
}

// Use at the top of every admin page
function require_admin()
{
    if (!is_admin()) {
        redirect('admin/login.php');   // not logged in as admin -> show the admin login page
    }
}

// ---------- CSRF protection ----------
// A secret token is placed in every form. When the form is submitted we check it,
// so other websites cannot secretly submit forms on behalf of our users.
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf()
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        die('Invalid request (security token mismatch). Please go back and try again.');
    }
}

// ---------- Appointment helpers ----------

// The time slots a user can choose from (9 AM to 5 PM)
function time_slots()
{
    return ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
}

// 14:00:00  ->  02:00 PM
function format_time($time)
{
    return date('h:i A', strtotime($time));
}

// 2026-12-30 -> 30 Dec 2026
function format_date($date)
{
    return date('d M Y', strtotime($date));
}

// Coloured label for an appointment status
function status_badge($status)
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}
