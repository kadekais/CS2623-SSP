<?php

// header.php - top of every page
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$logged_in = isset($_SESSION['user_id']);

// each page sets $page_title before including this
if (!isset($page_title)) {
    $page_title = 'Task Tracker';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($page_title); ?> - CS2623 Final: Johnston</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Task Tracker</h1>
    </header>
    <nav id="top-nav">
        <?php if ($logged_in): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="task_add.php">Add Task</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
    <main>
