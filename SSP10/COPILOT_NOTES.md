# CS-2623 Week 7

## SSP10 - Ex 19-01
| Suggestion | Action | Reason |
|---|---|---|
| `??` to default missing form fields | Improved | Apollo is PHP 5.5 and has no `??`, so it wrote a small `clean()` function that returns '' for null or false |
| `declare(strict_types=1)` | Rejected | PHP 5.5 gives a parse error on it |
| Type declarations on functions | Rejected | Not supported in PHP 5.5 |

## SSP10 - Ex 20-01 (Error Handling)
| Suggestion | Action | Reason |
|---|---|---|
| `catch (A \| B $e)` union catch | Improved | PHP 5.5 has no union catch, copilot used two separate catch blocks |
| `$pdo?->prepare()` nullsafe | Improved | PHP 5.5 has no `?->`, so it used `($pdo !== null) ? ... : null` |
| `?Throwable $previous` in the custom exception | Improved | PHP 5.5 has no `?` types or Throwable, copilot used `Exception $previous = null` |
