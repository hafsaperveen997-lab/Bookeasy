<?php
/*
 * logout.php - Logs out the USER only
 * Removes only the user keys from the session, so the admin panel
 * (if open in another tab) stays logged in.
 */
require_once 'includes/config.php';

unset($_SESSION['user_id'], $_SESSION['user_name']);

set_flash('success', 'You have been logged out successfully.');
redirect('login.php');
