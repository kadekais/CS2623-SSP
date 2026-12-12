<?php

// index.php - send people to the dashboard or the login page
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
