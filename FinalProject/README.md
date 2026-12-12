# CS2623 Final Project - Task Tracker

Kaden Johnston - CS-2623 PHP and MySQL, Fall 2026

A task tracker where you can register, log in, and add, edit, delete, filter and search
your own tasks. Overdue tasks show up in red on the dashboard.

## Setup (XAMPP)

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin, click Import, choose `database.sql` and click Import.
3. `config.php` already uses the XAMPP login (root, no password) when it runs locally.
4. Go to `http://localhost/CS2623-SSP/FinalProject/`

## Setup (Apollo)

`config.php` checks which server it's on and uses the XAMPP login locally and the
Apollo login on Apollo, so the same file works in both places.

1. Put your Apollo MySQL login in the Apollo part of `config.php`.
2. Upload the `FinalProject` folder with FileZilla.
3. Load `database.sql` with `db_import.php`, then delete `db_import.php`.
4. Go to `http://apollo.occc.edu/user2268/FinalProject/`

## PHP version

Apollo is PHP 5.5.12 so I couldn't use the PHP 8 features (strict_types, match, `?->`,
arrow functions, union catch, named arguments). I wrote them the 5.5 way and left a comment showing the PHP 8 version where each one would go.
