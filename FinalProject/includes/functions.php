<?php

// functions.php - helpers used on most pages
// apollo is php 5.5 so no strict_types (php 8: declare(strict_types=1);)

// my own exception for task problems
class TaskException extends RuntimeException
{
    // php 8 would be ?Throwable $previous = null, 5.5 doesn't have that
    public function __construct($message, $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

// escape anything before it gets echoed
function h($value)
{
    // php 8: htmlspecialchars(string: $value, flags: ENT_QUOTES, encoding: 'UTF-8')
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// filter_input gives null when missing and false when the filter fails
// php 8 would just use ?? ''
function clean($value)
{
    return ($value === null || $value === false) ? '' : $value;
}

// GET or POST
function request_method()
{
    $method = filter_input(INPUT_SERVER, 'REQUEST_METHOD');
    if ($method === null || $method === false) {
        // some servers don't fill INPUT_SERVER
        $method = $_SERVER['REQUEST_METHOD'];
    }
    return $method;
}

// apollo runs utc so every date shown uses central time
function chicago_tz()
{
    return new DateTimeZone('America/Chicago');
}

function priorities()
{
    return ['low', 'medium', 'high'];
}

function statuses()
{
    return ['pending', 'in_progress', 'done'];
}

// css class for the priority badge
// php 8: return match ($priority) { 'high' => 'p-high', 'medium' => 'p-medium', default => 'p-low' };
function priority_class($priority)
{
    switch ($priority) {
        case 'high':
            return 'p-high';
        case 'medium':
            return 'p-medium';
        default:
            return 'p-low';
    }
}

// in_progress -> In Progress
function status_label($status)
{
    switch ($status) {
        case 'in_progress':
            return 'In Progress';
        case 'done':
            return 'Done';
        default:
            return 'Pending';
    }
}

// categories for the dropdowns
function get_categories($pdo)
{
    $stmt = null;
    $categories = [];
    try {
        $stmt = $pdo->prepare('SELECT id, name FROM categories ORDER BY name');
        $stmt->execute();
        $categories = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Category load failed: ' . $e->getMessage());
    } finally {
        $stmt = null;
    }
    return $categories;
}

// gets one task, but only if it belongs to this user
function load_task($pdo, $task_id, $user_id)
{
    $stmt = null;
    try {
        $stmt = $pdo->prepare(
            'SELECT id, title, description, category_id, priority, status, due_date
             FROM tasks
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute(['id' => $task_id, 'uid' => $user_id]);
        $task = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Task load failed: ' . $e->getMessage());
        throw new TaskException('Could not load that task.', 500, $e);
    } finally {
        $stmt = null;
    }

    if (!$task) {
        throw new TaskException('Task ' . $task_id . ' not found for user ' . $user_id, 404);
    }
    return $task;
}

// reads the add/edit task form
function read_task_form()
{
    return [
        'title' => trim(clean(filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW))),
        'description' => trim(clean(filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW))),
        'category_id' => clean(filter_input(INPUT_POST, 'category_id', FILTER_UNSAFE_RAW)),
        'priority' => clean(filter_input(INPUT_POST, 'priority', FILTER_UNSAFE_RAW)),
        'status' => clean(filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW)),
        'due_date' => trim(clean(filter_input(INPUT_POST, 'due_date', FILTER_UNSAFE_RAW))),
    ];
}

// due date has to be a real Y-M-D date, blank means no due date
function valid_due_date($due)
{
    if ($due === '') {
        return true;
    }
    $date = DateTime::createFromFormat('Y-m-d', $due, chicago_tz());
    // comparing the format back stops dates like 2026-02-31 from rolling over
    return ($date !== false && $date->format('Y-m-d') === $due);
}

// checks the task form, an empty array means it's good
function validate_task($task, $category_ids)
{
    $errors = [];

    $length = strlen($task['title']);
    if ($length < 1 || $length > 200) {
        $errors['title'] = 'Title is required (1-200 characters).';
    }

    if (strlen($task['description']) > 2000) {
        $errors['description'] = 'Description can be up to 2000 characters.';
    }

    // blank category is ok, otherwise it has to be one from the list
    if ($task['category_id'] !== '' && !in_array($task['category_id'], $category_ids, true)) {
        $errors['category_id'] = 'Pick a category from the list.';
    }

    if (!in_array($task['priority'], priorities(), true)) {
        $errors['priority'] = 'Pick low, medium or high.';
    }

    if (!in_array($task['status'], statuses(), true)) {
        $errors['status'] = 'Pick a status from the list.';
    }

    if (!valid_due_date($task['due_date'])) {
        $errors['due_date'] = 'Enter a real date.';
    }

    return $errors;
}
