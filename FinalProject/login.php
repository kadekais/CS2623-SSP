<?php

// login.php - log in with username and password
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config.php';
require_once 'includes/functions.php';

$username = '';
$error = '';

if (request_method() === 'POST') {
    $username = trim(clean(filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW)));
    $password = clean(filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW));

    if ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $stmt = null;
        try {
            $stmt = $pdo->prepare(
                'SELECT id, username, password_hash FROM users WHERE username = :username'
            );
            $stmt->execute(['username' => $username]);
            $row = $stmt->fetch();

            if ($row && password_verify($password, $row['password_hash'])) {
                // new session id before setting anything in the session
                session_regenerate_id(true);
                // only the id and username go in the session, never the hash
                $_SESSION['user_id'] = (int) $row['id'];
                $_SESSION['username'] = $row['username'];

                header('Location: dashboard.php');
                exit;
            }

            // same message either way so nobody can tell which part was wrong
            $error = 'Invalid credentials';
        } catch (PDOException $e) {
            error_log('Login failed: ' . $e->getMessage());
            $error = 'Could not log in right now. Please try again.';
        } finally {
            $stmt = null;
        }
    }
}

$page_title = 'Login';
require 'includes/header.php';
?>
<h2>Log in</h2>

<?php if ($error !== ''): ?>
    <p class="error"><?php echo h($error); ?></p>
<?php endif; ?>

<form method="post" class="box">
    <p>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" autocomplete="username"
            value="<?php echo h($username); ?>">
    </p>
    <p>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password">
    </p>
    <p><button type="submit">Log in</button></p>
</form>

<p>No account yet? <a href="register.php">Register</a></p>

<?php require 'includes/footer.php'; ?>
