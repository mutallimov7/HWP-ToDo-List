<?php
// CSV export of the task list, with the same filters and sort as tasks.php
require __DIR__ . '/includes/bootstrap.php';

$filters = $_SESSION['task_filters'] ?? read_task_filters([]);
$sort    = $_SESSION['task_sort'] ?? ['by' => Task::DEFAULT_SORT, 'dir' => 'asc'];
$tasks   = Task::search($filters, $sort['by'], $sort['dir']);

// a cell starting with = + - @ (or tab / carriage return) could be run as a formula by Excel
function csv_cell(string $value): string
{
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="tasks_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM, so Excel shows the accents correctly
fputcsv($out, ['ID', 'Title', 'Description', 'Category', 'Priority', 'Status', 'Progress (%)',
               'Due date', 'Tags', 'Created', 'Completed', 'Archived'], ';', '"', '');
foreach ($tasks as $task) {
    fputcsv($out, [
        $task->id,
        csv_cell($task->title),
        csv_cell($task->description),
        csv_cell($task->categoryName),
        $task->priorityName,
        $task->statusName,
        $task->progress,
        $task->dueDate ?? '',
        csv_cell(implode(', ', $task->tags)),
        $task->createdAt,
        $task->completedAt ?? '',
        $task->archived ? 'yes' : 'no',
    ], ';', '"', '');
}
fclose($out);
