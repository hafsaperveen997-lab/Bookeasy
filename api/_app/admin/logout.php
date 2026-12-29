<?php
/*
 * admin/logout.php - Logs out the ADMIN only
 * Removes only the admin keys from the session, so a user who is logged in
 * on the website (in another tab) stays logged in.
 */
require_once '../includes/config.php';

unset($_SESSION['admin_id'], $_SESSION['admin_name']);

set_flash('success', 'Admin logged out successfully.');
redirect('admin/login.php');
