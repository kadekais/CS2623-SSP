# CS-2623 Final Project - GitHub Copilot Awareness Log

## Database / config.php
| Suggestion | Action | Reason |
|---|---|---|
| `mysql_connect()` for the connection | Rejected | removed in php 7, using PDO |
| `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` | Accepted | rows come back as normal arrays |
| `die($e->getMessage())` in the catch | Rejected | shows database info on the page, used `error_log()` and a safe message instead |

## Register / Login / Logout
| Suggestion | Action | Reason |
|---|---|---|
| `password_hash($password, PASSWORD_DEFAULT)` | Accepted | works on php 5.5 and never stores the real password |
| reading `$_POST['username']` directly | Rejected | project says to use filter_input for everything |
| login said "username not found" or "wrong password" | Improved | changed it to just "Invalid credentials" |
| no `session_regenerate_id()` after login | Improved | added `session_regenerate_id(true)` on login and register |
| logout only called `session_destroy()` | Improved | also cleared `$_SESSION` and deleted the session cookie |

## Dashboard
| Suggestion | Action | Reason |
|---|---|---|
| `SELECT * FROM tasks` | Rejected | only picked the columns i actually show |
| `"AND status = '" . $status . "'"` for the filter | Rejected | sql injection, used placeholders instead |
| search keyword went straight into LIKE | Improved | added a strlen check and preg_match first |
| `date('Y-m-d')` for overdue | Improved | apollo is utc so i used `DateTimeZone('America/Chicago')` |
| `match ($priority)` for the badge color | Improved | apollo is php 5.5, no match, used a switch |

## Add / Edit / Delete
| Suggestion | Action | Reason |
|---|---|---|
| `DELETE FROM tasks WHERE id = :id` | Improved | added `AND user_id = :uid` so you can only delete your own |
| `$stmt?->rowCount() ?? 0` in task_edit | Improved | no `?->` or `??` in 5.5, used `($stmt !== null) ? $stmt->rowCount() : 0` |
| `catch (PDOException \| TaskException $e)` | Improved | 5.5 has no union catch so i used two catch blocks |
