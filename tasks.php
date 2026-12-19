<?php
require __DIR__ . '/includes/bootstrap.php';

// filters and sort are kept in the session, so they stay when you come back
if (isset($_GET['reset'])) {
    unset($_SESSION['task_filters'], $_SESSION['task_sort']);
    redirect('tasks.php');
}
if (isset($_GET['apply'])) {
    $_SESSION['task_filters'] = read_task_filters($_GET);
}
if (isset($_GET['sort'])) {
    $_SESSION['task_sort'] = [
        'by'  => array_key_exists(str_param($_GET['sort']), Task::SORTABLE) ? $_GET['sort'] : Task::DEFAULT_SORT,
        'dir' => ($_GET['dir'] ?? '') === 'desc' ? 'desc' : 'asc',
    ];
}

$filters = $_SESSION['task_filters'] ?? read_task_filters([]);
$sort    = $_SESSION['task_sort'] ?? ['by' => Task::DEFAULT_SORT, 'dir' => 'asc'];
$tasks   = Task::search($filters, $sort['by'], $sort['dir']);

$categories = Category::all();
$priorities = Priority::all();
$statuses   = Status::all();
$tags       = Tag::all();

$activeFilters = count(array_filter($filters, fn($v) => $v !== null && $v !== '' && $v !== false && $v !== '0'));

// link of a column header: click again to change the direction
function sort_link(string $key, string $label, array $sort): string
{
    $isCurrent = $sort['by'] === $key;
    $dir       = $isCurrent && $sort['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow     = $isCurrent ? ($sort['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="sort-link" href="tasks.php?sort=' . $key . '&amp;dir=' . $dir . '">' . h($label)
         . '<span aria-hidden="true">' . $arrow . '</span></a>';
}
function aria_sort(string $key, array $sort): string
{
    return $sort['by'] === $key ? ' aria-sort="' . ($sort['dir'] === 'asc' ? 'ascending' : 'descending') . '"' : '';
}

$pageTitle  = 'Tasks';
$activePage = 'tasks';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Tasks</h1>
        <p class="lead"><?= count($tasks) ?> task<?= count($tasks) === 1 ? '' : 's' ?> found<?= $activeFilters ? " · $activeFilters filter" . ($activeFilters > 1 ? 's' : '') : '' ?></p>
    </div>
    <div class="actions">
        <a class="btn" href="export.php">Export CSV</a>
        <button type="button" class="btn js-print">Print</button>
        <a class="btn btn-primary" href="task_form.php">+ New task</a>
    </div>
</div>

<form class="card filters" method="get" action="tasks.php" aria-label="Filter the tasks">
    <input type="hidden" name="apply" value="1">
    <div class="filter-grid">
        <div class="field field-wide">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= h($filters['q']) ?>" placeholder="Title or description">
        </div>
        <div class="field">
            <label for="f-category">Category</label>
            <select id="f-category" name="category" class="js-autosubmit">
                <option value="">All</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= $category->id ?>"<?= selected($category->id, $filters['category']) ?>><?= h($category->name) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="f-priority">Priority</label>
            <select id="f-priority" name="priority" class="js-autosubmit">
                <option value="">All</option>
                <?php foreach ($priorities as $priority) { ?>
                    <option value="<?= $priority->id ?>"<?= selected($priority->id, $filters['priority']) ?>><?= h($priority->name) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="f-status">Status</label>
            <select id="f-status" name="status" class="js-autosubmit">
                <option value="">All</option>
                <?php foreach ($statuses as $status) { ?>
                    <option value="<?= $status->id ?>"<?= selected($status->id, $filters['status']) ?>><?= h($status->name) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="f-tag">Tag</label>
            <select id="f-tag" name="tag" class="js-autosubmit">
                <option value="">All</option>
                <?php foreach ($tags as $tag) { ?>
                    <option value="<?= $tag->id ?>"<?= selected($tag->id, $filters['tag']) ?>>#<?= h($tag->name) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="field">
            <label for="due_from">Due from</label>
            <input type="date" id="due_from" name="due_from" value="<?= h($filters['due_from']) ?>">
        </div>
        <div class="field">
            <label for="due_to">Due to</label>
            <input type="date" id="due_to" name="due_to" value="<?= h($filters['due_to']) ?>">
        </div>
        <div class="field">
            <label for="f-archived">Show</label>
            <select id="f-archived" name="archived" class="js-autosubmit">
                <option value="0"<?= selected('0', $filters['archived']) ?>>Active tasks</option>
                <option value="1"<?= selected('1', $filters['archived']) ?>>Archived tasks</option>
                <option value="all"<?= selected('all', $filters['archived']) ?>>All tasks</option>
            </select>
        </div>
        <div class="field field-check">
            <input type="checkbox" id="overdue" name="overdue" value="1" class="js-autosubmit"<?= $filters['overdue'] ? ' checked' : '' ?>>
            <label for="overdue">Overdue only</label>
        </div>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Apply filters</button>
        <a class="btn btn-ghost" href="tasks.php?reset=1">Reset</a>
    </div>
</form>

<section class="card" aria-label="Task list">
    <?php if (!$tasks) { ?>
        <p class="empty">No task matches these filters.</p>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="data-table responsive-table">
                <caption class="visually-hidden">Tasks, click a column header to sort</caption>
                <thead>
                    <tr>
                        <th scope="col"<?= aria_sort('title', $sort) ?>><?= sort_link('title', 'Task', $sort) ?></th>
                        <th scope="col"<?= aria_sort('category', $sort) ?>><?= sort_link('category', 'Category', $sort) ?></th>
                        <th scope="col"<?= aria_sort('priority', $sort) ?>><?= sort_link('priority', 'Priority', $sort) ?></th>
                        <th scope="col"<?= aria_sort('due', $sort) ?>><?= sort_link('due', 'Due', $sort) ?></th>
                        <th scope="col"<?= aria_sort('progress', $sort) ?>><?= sort_link('progress', 'Progress', $sort) ?></th>
                        <th scope="col"<?= aria_sort('status', $sort) ?>><?= sort_link('status', 'Status', $sort) ?></th>
                        <th scope="col" class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task) { ?>
                        <tr class="<?= $task->isOverdue() ? 'row-overdue' : '' ?><?= $task->archived ? ' row-archived' : '' ?><?= $task->statusId === Status::CANCELLED ? ' row-cancelled' : '' ?>">
                            <td data-label="Task">
                                <a class="task-title" href="task_form.php?id=<?= $task->id ?>"><?= h($task->title) ?></a>
                                <?php if ($task->description !== '') { ?>
                                    <p class="task-desc"><?= h($task->description) ?></p>
                                <?php } ?>
                                <?= tag_list($task) ?>
                            </td>
                            <td data-label="Category"><?= category_label($task) ?></td>
                            <td data-label="Priority"><?= priority_badge($task) ?></td>
                            <td data-label="Due">
                                <span class="due<?= $task->isOverdue() ? ' due-late' : '' ?>"><?= h($task->dueLabel()) ?></span>
                                <?php if ($task->dueDate && in_array($task->statusId, Status::OPEN, true)) { ?><small class="muted"><?= format_date($task->dueDate) ?></small><?php } ?>
                            </td>
                            <td data-label="Progress"><?= progress_bar($task->progress) ?></td>
                            <td data-label="Status"><?= status_form($task, 'tasks.php') ?></td>
                            <td data-label="Actions" class="no-print">
                                <div class="row-actions">
                                    <a class="btn btn-small" href="task_form.php?id=<?= $task->id ?>">Edit</a>
                                    <form method="post" action="task_action.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="archive">
                                        <input type="hidden" name="id" value="<?= $task->id ?>">
                                        <input type="hidden" name="return" value="tasks.php">
                                        <button type="submit" class="btn btn-small"><?= $task->archived ? 'Restore' : 'Archive' ?></button>
                                    </form>
                                    <form method="post" action="task_action.php" data-confirm="Delete the task “<?= h($task->title) ?>”? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $task->id ?>">
                                        <input type="hidden" name="return" value="tasks.php">
                                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
