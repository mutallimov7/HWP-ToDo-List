<?php
require __DIR__ . '/includes/bootstrap.php';

// "Hide completed tasks" is remembered in the session (like the toggle of the front-end version)
if (isset($_GET['hide_completed'])) {
    $_SESSION['hide_completed'] = $_GET['hide_completed'] === '1';
    redirect('index.php#summary');
}
$hideCompleted = $_SESSION['hide_completed'] ?? false;

$overview = Statistics::overview();
$overdue  = Task::search(['overdue' => true], 'due', 'asc');
$upcoming = Task::search(['upcoming' => 7], 'due', 'asc');
$tasks    = Task::search($hideCompleted ? ['exclude_status' => Status::COMPLETED] : [], Task::DEFAULT_SORT);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="lead">Today is <?= date('l, d F Y') ?>.</p>
    </div>
    <a class="btn btn-primary" href="task_form.php">+ New task</a>
</div>

<section aria-labelledby="kpi-title">
    <h2 id="kpi-title" class="visually-hidden">Number of tasks per status</h2>
    <div class="kpi-grid">
        <a class="kpi" href="tasks.php?apply=1">
            <span class="kpi-label">All tasks</span>
            <span class="kpi-value"><?= $overview['total'] ?></span>
        </a>
        <a class="kpi kpi-pending" href="tasks.php?apply=1&amp;status=<?= Status::PENDING ?>">
            <span class="kpi-label">Pending</span>
            <span class="kpi-value"><?= $overview['pending'] ?></span>
        </a>
        <a class="kpi kpi-progress" href="tasks.php?apply=1&amp;status=<?= Status::IN_PROGRESS ?>">
            <span class="kpi-label">In progress</span>
            <span class="kpi-value"><?= $overview['inProgress'] ?></span>
        </a>
        <a class="kpi kpi-completed" href="tasks.php?apply=1&amp;status=<?= Status::COMPLETED ?>">
            <span class="kpi-label">Completed</span>
            <span class="kpi-value"><?= $overview['completed'] ?></span>
        </a>
        <a class="kpi kpi-cancelled" href="tasks.php?apply=1&amp;status=<?= Status::CANCELLED ?>">
            <span class="kpi-label">Cancelled</span>
            <span class="kpi-value"><?= $overview['cancelled'] ?></span>
        </a>
        <a class="kpi kpi-overdue" href="tasks.php?apply=1&amp;overdue=1">
            <span class="kpi-label">Overdue</span>
            <span class="kpi-value"><?= $overview['overdue'] ?></span>
        </a>
        <div class="kpi kpi-rate">
            <span class="kpi-label">Completion rate</span>
            <span class="kpi-value"><?= $overview['completionRate'] ?>%</span>
            <?= progress_bar($overview['completionRate']) ?>
        </div>
    </div>
</section>

<div class="grid-2">
    <section class="card" aria-labelledby="overdue-title">
        <h2 id="overdue-title" class="card-title">Overdue <span class="count count-danger"><?= $overview['overdue'] ?></span></h2>
        <?php if (!$overdue) { ?>
            <p class="empty">Nothing is late. Well done!</p>
        <?php } else { ?>
            <ul class="task-mini-list">
                <?php foreach ($overdue as $task) { ?>
                    <li>
                        <a href="task_form.php?id=<?= $task->id ?>"><?= h($task->title) ?></a>
                        <span class="due due-late"><?= h($task->dueLabel()) ?></span>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <section class="card" aria-labelledby="upcoming-title">
        <h2 id="upcoming-title" class="card-title">Next 7 days <span class="count"><?= $overview['dueSoon'] ?></span></h2>
        <?php if (!$upcoming) { ?>
            <p class="empty">No task is due in the next 7 days.</p>
        <?php } else { ?>
            <ul class="task-mini-list">
                <?php foreach ($upcoming as $task) { ?>
                    <li>
                        <a href="task_form.php?id=<?= $task->id ?>"><?= h($task->title) ?></a>
                        <span class="due"><?= h($task->dueLabel()) ?></span>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>
</div>

<section class="card" id="summary" aria-labelledby="summary-title">
    <div class="card-head">
        <h2 id="summary-title" class="card-title">Task summary <span class="count"><?= count($tasks) ?></span></h2>
        <a class="toggle-link" href="index.php?hide_completed=<?= $hideCompleted ? '0' : '1' ?>">
            <?= $hideCompleted ? 'Show completed tasks' : 'Hide completed tasks' ?>
        </a>
    </div>

    <?php if (!$tasks) { ?>
        <p class="empty">No task yet. <a href="task_form.php">Create your first task</a>.</p>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="data-table responsive-table">
                <caption class="visually-hidden">All active tasks: open tasks first, sorted by due date</caption>
                <thead>
                    <tr>
                        <th scope="col">Task</th>
                        <th scope="col">Category</th>
                        <th scope="col">Priority</th>
                        <th scope="col">Due</th>
                        <th scope="col">Progress</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task) { ?>
                        <tr class="<?= $task->isOverdue() ? 'row-overdue' : '' ?><?= $task->statusId === Status::COMPLETED ? ' row-done' : '' ?><?= $task->statusId === Status::CANCELLED ? ' row-cancelled' : '' ?>">
                            <td data-label="Task">
                                <a class="task-title" href="task_form.php?id=<?= $task->id ?>"><?= h($task->title) ?></a>
                                <?= tag_list($task) ?>
                            </td>
                            <td data-label="Category"><?= category_label($task) ?></td>
                            <td data-label="Priority"><?= priority_badge($task) ?></td>
                            <td data-label="Due">
                                <span class="due<?= $task->isOverdue() ? ' due-late' : '' ?>"><?= h($task->dueLabel()) ?></span>
                            </td>
                            <td data-label="Progress"><?= progress_bar($task->progress) ?></td>
                            <td data-label="Status"><?= status_form($task, 'index.php') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
