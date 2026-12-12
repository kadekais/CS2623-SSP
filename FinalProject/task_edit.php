<?php
require_once 'auth_check.php';

// task_edit.php - edit one of my tasks
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

require_once 'config.php';
require_once 'includes/functions.php';

$user_id = (int) $_SESSION['user_id'];
$categories = get_categories($pdo);

// php 8: array_map(fn($row) => (string) $row['id'], $categories)
$category_ids = array_map(function ($row) {
    return (string) $row['id'];
}, $categories);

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

// make sure it's my task before showing or saving anything
try {
    $saved = load_task($pdo, $task_id, $user_id);
} catch (TaskException $e) {
    error_log('Edit blocked: ' . $e->getMessage());
    header('Location: dashboard.php');
    exit;
}

// fill the form with what's saved
$task = [
    'title' => $saved['title'],
    'description' => (string) $saved['description'],
    'category_id' => ($saved['category_id'] === null) ? '' : (string) $saved['category_id'],
    'priority' => $saved['priority'],
    'status' => $saved['status'],
    'due_date' => (string) $saved['due_date'],
];
$errors = [];

if (request_method() === 'POST') {
    $task = read_task_form();
    $errors = validate_task($task, $category_ids);

    if (!$errors) {
        $stmt = null;
        try {
            $stmt = $pdo->prepare(
                'UPDATE tasks
                 SET title = :title, description = :desc, category_id = :cat,
                     priority = :priority, status = :status, due_date = :due,
                     updated_at = NOW()
                 WHERE id = :id AND user_id = :uid'
            );
            $stmt->execute([
                'title' => $task['title'],
                'desc' => ($task['description'] === '') ? null : $task['description'],
                'cat' => ($task['category_id'] === '') ? null : (int) $task['category_id'],
                'priority' => $task['priority'],
                'status' => $task['status'],
                'due' => ($task['due_date'] === '') ? null : $task['due_date'],
                'id' => $task_id,
                'uid' => $user_id,
            ]);

            // php 8: $count = $stmt?->rowCount() ?? 0;
            $count = ($stmt !== null) ? $stmt->rowCount() : 0;
            if ($count === 0) {
                // ownership was checked above, so this just means nothing changed
                error_log('Task ' . $task_id . ' update changed 0 rows for user_id ' . $user_id);
            }

            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            error_log('Task update failed: ' . $e->getMessage());
            $errors['form'] = 'Could not save task. Please try again.';
        } finally {
            $stmt = null;
        }
    }
}

$page_title = 'Edit Task';
require 'includes/header.php';
?>
<h2>Edit task</h2>

<form method="post" class="box">
    <input type="hidden" name="id" value="<?php echo h($task_id); ?>">
    <?php if (isset($errors['form'])): ?>
        <p class="error"><?php echo h($errors['form']); ?></p>
    <?php endif; ?>

    <p>
        <label for="title">Title</label>
        <input type="text" id="title" name="title" maxlength="200" required
            value="<?php echo h($task['title']); ?>">
        <?php if (isset($errors['title'])): ?>
            <span class="error"><?php echo h($errors['title']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="4"><?php echo h($task['description']); ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <span class="error"><?php echo h($errors['description']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id">
            <option value="">None</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo h($cat['id']); ?>"
                    <?php echo ((string) $cat['id'] === $task['category_id']) ? 'selected' : ''; ?>>
                    <?php echo h($cat['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?>
            <span class="error"><?php echo h($errors['category_id']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
            <?php foreach (priorities() as $p): ?>
                <option value="<?php echo h($p); ?>" <?php echo ($p === $task['priority']) ? 'selected' : ''; ?>>
                    <?php echo h(ucfirst($p)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['priority'])): ?>
            <span class="error"><?php echo h($errors['priority']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <label for="status">Status</label>
        <select id="status" name="status">
            <?php foreach (statuses() as $s): ?>
                <option value="<?php echo h($s); ?>" <?php echo ($s === $task['status']) ? 'selected' : ''; ?>>
                    <?php echo h(status_label($s)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error"><?php echo h($errors['status']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <label for="due_date">Due date (optional)</label>
        <input type="date" id="due_date" name="due_date" value="<?php echo h($task['due_date']); ?>">
        <?php if (isset($errors['due_date'])): ?>
            <span class="error"><?php echo h($errors['due_date']); ?></span>
        <?php endif; ?>
    </p>

    <p>
        <button type="submit">Save Changes</button>
        <a href="dashboard.php">Cancel</a>
    </p>
</form>

<?php require 'includes/footer.php'; ?>
