<?php
require __DIR__ . '/includes/bootstrap.php';

// edit mode when ?id= is given, otherwise a new task
$task = new Task();
if (isset($_GET['id'])) {
    $id   = positive_int($_GET['id']);
    $task = $id ? Task::find($id) : null;
    if ($task === null) {
        flash('error', 'This task does not exist.');
        redirect('tasks.php');
    }
}
$isEdit = $task->id !== null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $task->fillFromForm($_POST);
    $errors = $task->validate();

    if (!$errors) {
        try {
            $task->save();
            flash('success', $isEdit ? 'The task was updated.' : 'The task was created.');
            redirect(isset($_POST['save_new']) ? 'task_form.php' : 'tasks.php');
        } catch (PDOException $e) {
            error_log('Save task: ' . $e->getMessage());
            $errors['form'] = 'The task could not be saved. Please try again.';
        }
    }
}

$categories = Category::all();
$priorities = Priority::all();
$statuses   = Status::all();
$allTags    = Tag::all();

// error message under a field + aria attributes
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="err-' . $field . '">' . h($errors[$field]) . '</p>' : '';
}
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . $field . '"' : '';
}

$pageTitle  = $isEdit ? 'Edit task' : 'New task';
$activePage = $isEdit ? 'tasks' : 'new';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit task' : 'New task' ?></h1>
        <?php if ($isEdit) { ?>
            <p class="lead">
                Created <?= format_datetime($task->createdAt) ?>
                <?php if ($task->updatedAt) { ?> · Last modified <?= format_datetime($task->updatedAt) ?><?php } ?>
                <?php if ($task->completedAt) { ?> · Completed <?= format_datetime($task->completedAt) ?><?php } ?>
            </p>
        <?php } ?>
    </div>
    <a class="btn btn-ghost" href="tasks.php">← Back to tasks</a>
</div>

<?php if ($errors) { ?>
    <div class="flash flash-error" role="alert">
        <span><?= isset($errors['form']) ? h($errors['form']) : 'Please correct the fields marked in red.' ?></span>
    </div>
<?php } ?>

<form class="card task-form" method="post" novalidate>
    <?= csrf_field() ?>

    <div class="field field-wide">
        <label for="title" class="required">Title</label>
        <input type="text" id="title" name="title" maxlength="<?= Task::TITLE_MAX ?>" required
               value="<?= h($task->title) ?>"<?= invalid($errors, 'title') ?> autofocus>
        <?= field_error($errors, 'title') ?>
    </div>

    <div class="field field-wide">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="<?= Task::DESCRIPTION_MAX ?>"<?= invalid($errors, 'description') ?>><?= h($task->description) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="category" class="required">Category</label>
            <select id="category" name="category" required<?= invalid($errors, 'category') ?>>
                <option value="">-- Choose a category --</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= $category->id ?>"<?= selected($category->id, $task->categoryId) ?>><?= h($category->name) ?></option>
                <?php } ?>
            </select>
            <?= field_error($errors, 'category') ?>
        </div>

        <div class="field">
            <label for="priority" class="required">Priority</label>
            <select id="priority" name="priority" required<?= invalid($errors, 'priority') ?>>
                <?php foreach ($priorities as $priority) { ?>
                    <option value="<?= $priority->id ?>"<?= selected($priority->id, $task->priorityId) ?>><?= h($priority->name) ?></option>
                <?php } ?>
            </select>
            <?= field_error($errors, 'priority') ?>
        </div>

        <div class="field">
            <label for="status" class="required">Status</label>
            <select id="status" name="status" required<?= invalid($errors, 'status') ?>>
                <?php foreach ($statuses as $status) { ?>
                    <option value="<?= $status->id ?>"<?= selected($status->id, $task->statusId) ?>><?= h($status->name) ?></option>
                <?php } ?>
            </select>
            <?= field_error($errors, 'status') ?>
        </div>

        <div class="field">
            <label for="due_date">Due date <span class="optional">(optional)</span></label>
            <input type="date" id="due_date" name="due_date" value="<?= h($task->dueDate) ?>"<?= invalid($errors, 'due_date') ?>>
            <?= field_error($errors, 'due_date') ?>
        </div>
    </div>

    <div class="field field-wide">
        <label for="progress">Progress: <output for="progress" id="progress-output"><?= $task->progress ?>%</output></label>
        <input type="range" id="progress" name="progress" min="0" max="100" step="5" value="<?= $task->progress ?>"
               aria-describedby="progress-help"<?= invalid($errors, 'progress') ?>>
        <p class="help" id="progress-help">Pending = 0 %, Completed = 100 %. In progress or cancelled: up to 99 %.</p>
        <?= field_error($errors, 'progress') ?>
    </div>

    <div class="field field-wide">
        <label for="tags">Tags <span class="optional">(separated by commas)</span></label>
        <input type="text" id="tags" name="tags" list="tag-suggestions" value="<?= h(implode(', ', $task->tags)) ?>"
               placeholder="ufaz, php, urgent"<?= invalid($errors, 'tags') ?>>
        <datalist id="tag-suggestions">
            <?php foreach ($allTags as $tag) { ?><option value="<?= h($tag->name) ?>"><?php } ?>
        </datalist>
        <?= field_error($errors, 'tags') ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create task' ?></button>
        <?php if (!$isEdit) { ?>
            <button type="submit" name="save_new" value="1" class="btn">Create and add another</button>
        <?php } ?>
        <a class="btn btn-ghost" href="tasks.php">Cancel</a>
    </div>
</form>

<?php if ($isEdit) { ?>
    <form class="danger-zone" method="post" action="task_action.php" data-confirm="Delete this task? This cannot be undone.">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $task->id ?>">
        <input type="hidden" name="return" value="tasks.php">
        <button type="submit" class="btn btn-danger">Delete this task</button>
    </form>
<?php } ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
