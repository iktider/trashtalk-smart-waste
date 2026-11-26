<?php
/**
 * FILE    : logout.php
 * OWNER   : Member 1
 * WHO     : Any logged-in person
 * KIND    : action
 * PURPOSE : End the session and go back to the login page.
 * STATUS  : DONE (Member 1)
 * The navbar uses a normal link, so this file accepts GET as well as POST.
 */
require_once __DIR__ . '/includes/auth.php';

logout_session();

// Start a brand-new session only to carry the "logged out" message to the login page.
session_id(bin2hex(random_bytes(16)));
session_start();
flash_set('success', 'You have been logged out.');
redirect('login.php');
