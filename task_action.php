<?php
// Actions sent by the small forms of the tables: status, archive, delete (POST only)
require __DIR__ . '/includes/bootstrap.php';
require_post();

$id     = positive_int($_POST['id'] ?? null);
$return = safe_return($_POST['return'] ?? null);

if ($id === null) {
    flash('error', 'Unknown task.');
    redirect($return);
}

switch (str_param($_POST['action'] ?? null)) {
    case 'status':
        $statusId = positive_int($_POST['status'] ?? null) ?? 0;
        if (Task::changeStatus($id, $statusId)) {
            flash('success', 'Status updated to “' . Status::all()[$statusId]->name . '”.');
        } else {
            flash('error', 'The status could not be updated.');
        }
        break;

    case 'archive':
        Task::toggleArchive($id)
            ? flash('success', 'The task was moved (archive / active).')
            : flash('error', 'The task could not be archived.');
        break;

    case 'delete':
        Task::delete($id)
            ? flash('success', 'The task was deleted.')
            : flash('error', 'The task could not be deleted.');
        break;

    default:
        flash('error', 'Unknown action.');
}

redirect($return);
