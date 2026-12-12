<?php
require_once 'auth_check.php';

// task_delete.php - ask first, then delete on POST
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

require_once 'config.php';
require_once 'includes/functions.php';

$user_id = (int) $_SESSION['user_id'];

// id comes from the link on GET and from the hidden field on POST
if (request_method() === 'POST') {
    $task_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
} else {
    $task_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}

if (!$task_id) {
    header('Location: dashboard.php');
    exit;
}

$task = null;
$error = '';
$stmt = null;

try {
    // checks it's mine and gets the title for the question
    $task = load_task($pdo, $task_id, $user_id);

    if (request_method() === 'POST') {
        // user_id in the where too so you can only ever delete your own
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $task_id, 'uid' => $user_id]);

        if ($stmt->rowCount() === 0) {
            // task not found or doesn't belong to this user
            error_log('Unauthorized delete attempt by user_id ' . $user_id);
        }

        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    // php 8 would be one block: catch (PDOException | TaskException $e)
    error_log('Task delete failed: ' . $e->getMessage());
    $error = 'That task could not be deleted.';
    $task = null;
} catch (TaskException $e) {
    error_log('Task delete failed: ' . $e->getMessage());
    $error = 'That task could not be deleted.';
    $task = null;
} finally {
    $stmt = null;
}

$page_title = 'Delete Task';
require 'includes/header.php';
?>
<h2>Delete task</h2>

<?php if ($error !== ''): ?>
    <p class="error"><?php echo h($error); ?></p>
    <p><a href="dashboard.php">Back to dashboard</a></p>
<?php else: ?>
    <form method="post" class="box">
        <p>Are you sure you want to delete <strong><?php echo h($task['title']); ?></strong>?</p>
        <input type="hidden" name="id" value="<?php echo h($task_id); ?>">
        <p>
            <button type="submit" class="danger">Yes, delete it</button>
            <a href="dashboard.php">Cancel</a>
        </p>
    </form>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
