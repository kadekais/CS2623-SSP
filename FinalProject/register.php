<?php

// register.php - make a new account
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// already logged in, no need to register
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config.php';
require_once 'includes/functions.php';

$username = '';
$email = '';
$errors = [];

if (request_method() === 'POST') {
    $username = trim(clean(filter_input(INPUT_POST, 'username', FILTER_UNSAFE_RAW)));
    $email = trim(clean(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL)));
    $password = clean(filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW));
    $confirm = clean(filter_input(INPUT_POST, 'confirm', FILTER_UNSAFE_RAW));

    // username: letters, numbers and _, 3-20 long (length check before the regex)
    if (strlen($username) > 20 || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $errors['username'] = 'Username must be 3-20 letters, numbers or underscores.';
    }

    // email: built in filter, no custom regex
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    // password: at least 8 with a letter and a number
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors['password'] = 'Password needs 8+ characters with at least one letter and one number.';
    }

    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords don\'t match.';
    }

    if (!$errors) {
        $stmt = null;
        try {
            // check for a taken username or email before the insert
            $stmt = $pdo->prepare(
                'SELECT id FROM users WHERE username = :username OR email = :email'
            );
            $stmt->execute(['username' => $username, 'email' => $email]);

            if ($stmt->fetch()) {
                $errors['form'] = 'That username or email is already taken.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, created_at)
                     VALUES (:username, :email, :hash, NOW())'
                );
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $new_id = (int) $pdo->lastInsertId();

                // new session id first, then set the session (stops session fixation)
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_id;
                $_SESSION['username'] = $username;

                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Register failed: ' . $e->getMessage());
            $errors['form'] = 'Could not create your account. Please try again.';
        } finally {
            $stmt = null;
        }
    }
}

$page_title = 'Register';
require 'includes/header.php';
?>
<h2>Create an account</h2>

<?php if (isset($errors['form'])): ?>
    <p class="error"><?php echo h($errors['form']); ?></p>
<?php endif; ?>

<form method="post" class="box">
    <p>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="20" autocomplete="username"
            value="<?php echo h($username); ?>">
        <?php if (isset($errors['username'])): ?>
            <span class="error"><?php echo h($errors['username']); ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="150" autocomplete="email"
            value="<?php echo h($email); ?>">
        <?php if (isset($errors['email'])): ?>
            <span class="error"><?php echo h($errors['email']); ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password">
        <?php if (isset($errors['password'])): ?>
            <span class="error"><?php echo h($errors['password']); ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" autocomplete="new-password">
        <?php if (isset($errors['confirm'])): ?>
            <span class="error"><?php echo h($errors['confirm']); ?></span>
        <?php endif; ?>
    </p>
    <p><button type="submit">Register</button></p>
</form>

<p>Already have an account? <a href="login.php">Log in</a></p>

<?php require 'includes/footer.php'; ?>
