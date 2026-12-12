<?php

// auth_check.php - require this first on every protected page
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

// only start the session if it isn't running already
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
