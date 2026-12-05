<?php
require __DIR__ . '/includes/init.php';

// Logging out only via POST with a valid CSRF token (a link elsewhere cannot log the admin out)
if (!is_post()) {
  redirect('index.php');
}
verify_csrf();
logout_admin();
flash('success', 'You have been logged out.');
redirect('login.php');
