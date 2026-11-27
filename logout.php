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

logout_with_message('success', 'You have been logged out.');
