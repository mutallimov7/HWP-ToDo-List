# HWP – To Do List (Task Manager)

A task manager written in plain **PHP 8** and **MySQL / MariaDB**, without any framework.
Homework project of the Back-End course (UFAZ).

**Live demo:** https://eldar.alwaysdata.net/hwp/
**Test login:** `demo` / `demo`

## Features

- Create, edit, delete and archive tasks (title, description, category, priority, status, due date, progress, tags)
- Search, filter and sort the task list (done in PHP and SQL, not in JavaScript)
- Dashboard: overdue tasks, tasks due in the next 7 days, completion rate
- Statistics page with Chart.js charts (by status, priority, category and a monthly productivity chart)
- Tags (many-to-many with tasks), categories with colors, CSV export of the filtered list
- Simple login page (bcrypt passwords), responsive layout, print stylesheet

## Business rules

Handled in one method, `Task::applyRules()`:

- **Pending** = 0 %
- **In Progress** = up to 99 %
- **Completed** = 100 % and the completion date is saved
- **Cancelled** is never counted as overdue and is left out of the completion rate

## Structure

```
index.php, tasks.php, task_form.php, task_action.php,
stats.php, settings.php, export.php, login.php, logout.php   pages
classes/     Task, Category, Priority, Status, Tag, User, Database, Statistics
includes/    bootstrap.php, functions.php, header.php, footer.php
config/      db.inc.php (database settings)
sql/         todo_database.sql (tables + sample data), add_users.sql (users table only)
assets/      css, js (app.js, stats.js, vendor: Chart.js and jQuery)
REPORT.md    technical report
```

## Run it on your computer

1. Create a MySQL / MariaDB database named `hwp_todo` and a user that can use it.
2. Import `sql/todo_database.sql` (it creates all the tables, including `users`, with sample data).
3. In `config/db.inc.php`, set the user and the password in the first block (localhost). The password is `XXXXX` in this repository.
4. Start the PHP server and open the page:

```bash
php -S localhost:8000
```

`http://localhost:8000/login.php`, then log in with `demo` / `demo`.

## Security

PDO prepared statements, `htmlspecialchars()` on every output, CSRF token on every POST form,
a whitelist for the sort columns, server-side validation, `password_hash()` / `password_verify()`,
and `.htaccess` files that block `config/`, `classes/`, `includes/` and `sql/`.
