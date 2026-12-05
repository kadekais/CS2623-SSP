<?php

// ex 20-01 - error handling and exceptions
// apollo is php 5.5 so no strict_types, no ?->, no | in catch and no Throwable

// custom exception
class DatabaseException extends RuntimeException
{
    public function __construct($message, $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

// connects to the database, a failed connection becomes a DatabaseException
function connectDatabase()
{
    try {
        // change the user and password to match your database
        $pdo = new PDO('mysql:host=localhost;dbname=testdb;charset=utf8mb4', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        // log the real reason, don't show it in the page
        error_log('DB connection failed: ' . $e->getMessage());
        throw new DatabaseException('Database unavailable', 503, $e);
    }
}

$db_message = '';
$rows = [];
$count = 0;
$pdo = null;
$stmt = null;
$result = null;

// 1. connect to the database
try {
    $pdo = connectDatabase();
} catch (DatabaseException $e) {
    error_log('Database problem: ' . $e->getMessage());
    $db_message = 'A database error occurred. Please try again.';
}

// 2. run the queries, finally cleans up
try {
    // php 8 would write $pdo?->prepare(), this is just for 5.5
    $stmt = ($pdo !== null)
        ? $pdo->prepare('SELECT id, name FROM users WHERE active = :active')
        : null;
    if ($stmt !== null) {
        $stmt->execute(['active' => 1]);
        $rows = $stmt->fetchAll();
    }

    // same thing for $pdo?->query()
    $result = ($pdo !== null) ? $pdo->query('SELECT COUNT(*) FROM users') : null;
    $count = ($result !== null) ? (int) $result->fetchColumn() : 0;
} catch (PDOException $e) {
    error_log('Query error: ' . $e->getMessage());
    $rows = [];
    $db_message = 'A database error occurred. Please try again.';
} finally {
    $stmt = null;
    $result = null;
}

// 3. read a file, finally closes it
$file_text = '';
$file_message = '';
$handle = null;
try {
    $path = __DIR__ . '/data.txt';
    // is_file() checks the path first so php doesn't print a warning
    if (!is_file($path)) {
        throw new RuntimeException('Cannot open file');
    }
    $handle = fopen($path, 'r');
    if ($handle === false) {
        throw new RuntimeException('Cannot open file');
    }
    $file_text = fread($handle, 4096);
} catch (PDOException $e) {
    // php 7.1 and up can write catch (PDOException | RuntimeException $e)
    // 5.5 needs a separate catch for each
    error_log('Resource error: ' . $e->getMessage());
    $file_message = 'The requested resource is temporarily unavailable.';
} catch (RuntimeException $e) {
    error_log('Resource error: ' . $e->getMessage());
    $file_message = 'The requested resource is temporarily unavailable.';
} finally {
    if ($handle) {
        fclose($handle);
    }
}

// apollo runs UTC so use central time
$now = new DateTime('now', new DateTimeZone('America/Chicago'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CS2623 SSP10 Ex 20-01: Johnston</title>
    <link rel="stylesheet" href="../../SSP01/main.css">
</head>
<body>
    <main>
        <h1>Exercise 20-01: Error Handling</h1>

        <h2>Database</h2>
        <?php if ($db_message !== ''): ?>
            <p><?php echo htmlspecialchars($db_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <p>Total users: <?php echo (int) $count; ?></p>
            <table border="1" cellpadding="6" cellspacing="0">
                <tr><th>ID</th><th>Name</th></tr>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h2>File</h2>
        <?php if ($file_message !== ''): ?>
            <p><?php echo htmlspecialchars($file_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <p><?php echo nl2br(htmlspecialchars($file_text, ENT_QUOTES, 'UTF-8')); ?></p>
        <?php endif; ?>

        <p>Page loaded at:
            <?php echo htmlspecialchars($now->format('Y-m-d H:i:s T'), ENT_QUOTES, 'UTF-8'); ?></p>
    </main>
</body>
</html>
