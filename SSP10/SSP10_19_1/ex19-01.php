<?php

// ex 19-01 - regular expression validation

function clean($value)
{
    return ($value === null || $value === false) ? '' : $value;
}

$method = $_SERVER['REQUEST_METHOD'];

// read the form data
$username = clean(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS));
$email = clean(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
$phone = clean(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS));
$zip = clean(filter_input(INPUT_POST, 'zip', FILTER_SANITIZE_SPECIAL_CHARS));
$url = clean(filter_input(INPUT_POST, 'url', FILTER_SANITIZE_URL));

// validation errors array
$errors = [];

// only validate after the form is submitted
if ($method === 'POST') {
    // username: letters and digits, 3-20 chars (length check first)
    if (strlen($username) > 20 || !preg_match('/^[a-zA-Z0-9]{3,20}$/', $username)) {
        $errors['username'] = 'Username: 3-20 letters and digits only.';
    }

    // email: built-in filter
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email address is required.';
    }

    // phone: 555-867-5309, (555)867-5309 or 5558675309
    if (strlen($phone) > 20 || !preg_match('/^\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}$/', $phone)) {
        $errors['phone'] = 'Enter a valid US phone number.';
    }

    // zip: 12345 or 12345-6789
    if (strlen($zip) > 10 || !preg_match('/^\d{5}(-\d{4})?$/', $zip)) {
        $errors['zip'] = 'Enter a 5-digit or ZIP+4 code.';
    }

    // url: built-in filter
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        $errors['url'] = 'Enter a valid URL (include https://).';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CS2623 SSP10 Ex 19-01: Johnston</title>
    <link rel="stylesheet" href="../../SSP01/main.css">
</head>
<body>
    <main>
        <h1>Exercise 19-01: Regular Expressions</h1>

        <?php foreach ($errors as $field => $msg): ?>
            <p class="error"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endforeach; ?>

        <form method="post">
            <p><label>Username: <input type="text" name="username"></label></p>
            <p><label>Email: <input type="text" name="email"></label></p>
            <p><label>US phone: <input type="text" name="phone"></label></p>
            <p><label>ZIP code: <input type="text" name="zip"></label></p>
            <p><label>URL: <input type="text" name="url"></label></p>
            <p><button type="submit">Validate</button></p>
        </form>

        <?php if ($method === 'POST' && !$errors): ?>
            <h2>All fields valid</h2>
            <table border="1" cellpadding="6" cellspacing="0">
                <tr><th>Field</th><th>Value</th></tr>
                <tr>
                    <td>Username</td>
                    <td><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td><?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td>Phone</td>
                    <td><?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td>ZIP</td>
                    <td><?php echo htmlspecialchars($zip, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <td>URL</td>
                    <td><?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
