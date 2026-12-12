<?php
require_once 'auth_check.php';

// dashboard.php - list, filter and search my tasks
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

require_once 'config.php';
require_once 'includes/functions.php';

$user_id = (int) $_SESSION['user_id'];
$tz = chicago_tz();
$today = new DateTime('today', $tz);
$errors = [];

// filters come from the url
$status = clean(filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW));
$priority = clean(filter_input(INPUT_GET, 'priority', FILTER_UNSAFE_RAW));
$keyword = trim(clean(filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW)));

// only allow the real values, anything else gets thrown out
if ($status !== '' && !in_array($status, statuses(), true)) {
    $errors[] = 'Unknown status filter.';
    $status = '';
}
if ($priority !== '' && !in_array($priority, priorities(), true)) {
    $errors[] = 'Unknown priority filter.';
    $priority = '';
}

// length check before the regex so a huge string can't slow it down
if ($keyword !== '') {
    if (strlen($keyword) > 100 || !preg_match("/^[a-zA-Z0-9 .,!?'-]+$/", $keyword)) {
        $errors[] = 'Search can be up to 100 letters, numbers and basic punctuation.';
        $keyword = '';
    }
}

// one query for everything, a *_all value of 1 means don't filter by that
$tasks = [];
$stmt = null;
try {
    $stmt = $pdo->prepare(
        'SELECT t.id, t.title, t.priority, t.status, t.due_date, c.name AS category
         FROM tasks t
         LEFT JOIN categories c ON c.id = t.category_id
         WHERE t.user_id = :uid
           AND (:status_all = 1 OR t.status = :status)
           AND (:priority_all = 1 OR t.priority = :priority)
           AND (:kw_all = 1 OR t.title LIKE :kw)
         ORDER BY t.id DESC'
    );
    $stmt->execute([
        'uid' => $user_id,
        'status_all' => ($status === '') ? 1 : 0,
        'status' => $status,
        'priority_all' => ($priority === '') ? 1 : 0,
        'priority' => $priority,
        'kw_all' => ($keyword === '') ? 1 : 0,
        'kw' => '%' . $keyword . '%',
    ]);
    $rows = $stmt->fetchAll();

    // work out the due date and overdue check before the html
    foreach ($rows as $row) {
        $row['due_text'] = '-';
        $row['overdue'] = false;

        if ($row['due_date'] !== null) {
            $due = new DateTime($row['due_date'], $tz);
            $diff = $today->diff($due);
            // invert is 1 when the due date is before today
            $row['overdue'] = ($diff->invert === 1 && $row['status'] !== 'done');
            $row['due_text'] = $due->format('M j, Y');
        }
        $tasks[] = $row;
    }
} catch (PDOException $e) {
    error_log('Dashboard load failed: ' . $e->getMessage());
    $errors[] = 'Could not load your tasks. Please try again.';
} finally {
    $stmt = null;
}

$filtering = ($status !== '' || $priority !== '' || $keyword !== '');

$page_title = 'Dashboard';
require 'includes/header.php';
?>
<h2>Welcome, <?php echo h($_SESSION['username']); ?>!</h2>
<p>Today is <?php echo h($today->format('l, F j, Y')); ?></p>

<?php foreach ($errors as $err): ?>
    <p class="error"><?php echo h($err); ?></p>
<?php endforeach; ?>

<form method="get" class="filters">
    <label>Status
        <select name="status">
            <option value="">All</option>
            <?php foreach (statuses() as $s): ?>
                <option value="<?php echo h($s); ?>" <?php echo ($s === $status) ? 'selected' : ''; ?>>
                    <?php echo h(status_label($s)); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Priority
        <select name="priority">
            <option value="">All</option>
            <?php foreach (priorities() as $p): ?>
                <option value="<?php echo h($p); ?>" <?php echo ($p === $priority) ? 'selected' : ''; ?>>
                    <?php echo h(ucfirst($p)); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Search title
        <input type="text" name="q" maxlength="100" value="<?php echo h($keyword); ?>">
    </label>
    <button type="submit">Filter</button>
    <?php if ($filtering): ?>
        <a href="dashboard.php">Clear</a>
    <?php endif; ?>
</form>

<p>Tasks: <strong><?php echo count($tasks); ?></strong> &middot; <a href="task_add.php">Add a task</a></p>

<?php if (!$tasks): ?>
    <p>No tasks found.</p>
<?php else: ?>
    <table class="tasks">
        <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Due</th>
            <th></th>
        </tr>
        <?php foreach ($tasks as $task): ?>
            <tr class="<?php echo $task['overdue'] ? 'overdue' : ''; ?>">
                <td><?php echo h($task['title']); ?></td>
                <td><?php echo h($task['category'] === null ? '-' : $task['category']); ?></td>
                <td>
                    <span class="badge <?php echo h(priority_class($task['priority'])); ?>">
                        <?php echo h(strtoupper($task['priority'])); ?>
                    </span>
                </td>
                <td><?php echo h(status_label($task['status'])); ?></td>
                <td>
                    <?php echo h($task['due_text']); ?>
                    <?php if ($task['overdue']): ?>
                        <br><small>Overdue</small>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <a href="task_edit.php?id=<?php echo h($task['id']); ?>">Edit</a>
                    <a href="task_delete.php?id=<?php echo h($task['id']); ?>">Delete</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
