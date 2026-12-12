<?php

// logout.php - clear the session and go back to login
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// empty everything in the session
$_SESSION = [];
session_unset();

// delete the session cookie too
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'],
    $params['secure'], $params['httponly']);

session_destroy();

header('Location: login.php');
exit;
