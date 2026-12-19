<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = str_param($_POST['action'] ?? null);
    $name   = trim(str_param($_POST['name'] ?? null));
    $color  = trim(str_param($_POST['color'] ?? '#4a6fa5'));
    $id     = positive_int($_POST['id'] ?? null);

    if ($action === 'add_category' || ($action === 'update_category' && $id)) {
        $errors = Category::validate($name, $color, $id);
        if ($errors) {
            flash('error', implode(' ', $errors));
        } elseif ($action === 'add_category') {
            Category::create($name, $color);
            flash('success', "Category “{$name}” added.");
        } else {
            Category::update($id, $name, $color);
            flash('success', "Category “{$name}” updated.");
        }
    } elseif ($action === 'delete_category' && $id) {
        if (Category::find($id) === null) {
            flash('error', 'This category does not exist.');
        } elseif (Category::delete($id)) {
            flash('success', 'Category deleted.');
        } else {
            flash('error', 'This category still has tasks. Move or delete them first.');
        }
    } elseif ($action === 'delete_tag' && $id) {
        Tag::delete($id) ? flash('success', 'Tag deleted.') : flash('error', 'The tag could not be deleted.');
    } elseif ($action === 'delete_unused_tags') {
        $count = Tag::deleteUnused();
        flash('success', $count . ' unused tag' . ($count === 1 ? '' : 's') . ' deleted.');
    }
    redirect('settings.php');
}

$categories = Category::all();
$tags       = Tag::all();
$unusedTags = count(array_filter($tags, fn(Tag $t) => $t->taskCount === 0));

$pageTitle  = 'Categories & tags';
$activePage = 'settings';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Categories &amp; tags</h1>
        <p class="lead">A task has one category (one-to-many) and can have many tags (many-to-many).</p>
    </div>
</div>

<div class="grid-2 grid-settings">
    <section class="card" aria-labelledby="cat-title">
        <h2 id="cat-title" class="card-title">Categories <span class="count"><?= count($categories) ?></span></h2>

        <ul class="settings-list">
            <?php foreach ($categories as $category) { ?>
                <li>
                    <form method="post" class="inline-edit">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_category">
                        <input type="hidden" name="id" value="<?= $category->id ?>">
                        <label class="visually-hidden" for="color-<?= $category->id ?>">Color of <?= h($category->name) ?></label>
                        <input type="color" id="color-<?= $category->id ?>" name="color" value="<?= h($category->color) ?>">
                        <label class="visually-hidden" for="name-<?= $category->id ?>">Name</label>
                        <input type="text" id="name-<?= $category->id ?>" name="name" value="<?= h($category->name) ?>" maxlength="50" required>
                        <span class="muted nowrap"><?= $category->taskCount ?> task<?= $category->taskCount === 1 ? '' : 's' ?></span>
                        <button type="submit" class="btn btn-small">Save</button>
                    </form>
                    <form method="post" data-confirm="Delete the category “<?= h($category->name) ?>”?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= $category->id ?>">
                        <button type="submit" class="btn btn-small btn-danger"<?= $category->taskCount > 0 ? ' disabled title="Used by tasks"' : '' ?>>Delete</button>
                    </form>
                </li>
            <?php } ?>
        </ul>

        <form method="post" class="add-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <h3>Add a category</h3>
            <div class="inline-edit">
                <label class="visually-hidden" for="new-color">Color</label>
                <input type="color" id="new-color" name="color" value="#4a6fa5">
                <label class="visually-hidden" for="new-name">Name</label>
                <input type="text" id="new-name" name="name" maxlength="50" placeholder="e.g. Travel" required>
                <button type="submit" class="btn btn-primary btn-small">Add</button>
            </div>
        </form>
    </section>

    <section class="card" aria-labelledby="tag-title">
        <div class="card-head">
            <h2 id="tag-title" class="card-title">Tags <span class="count"><?= count($tags) ?></span></h2>
            <?php if ($unusedTags) { ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_unused_tags">
                    <button type="submit" class="btn btn-small">Delete <?= $unusedTags ?> unused</button>
                </form>
            <?php } ?>
        </div>
        <p class="help">Tags are created from the task form. Click a tag to see its tasks.</p>
        <ul class="tag-cloud">
            <?php foreach ($tags as $tag) { ?>
                <li>
                    <a href="tasks.php?apply=1&amp;archived=all&amp;tag=<?= $tag->id ?>">#<?= h($tag->name) ?> <span class="count"><?= $tag->taskCount ?></span></a>
                    <form method="post" data-confirm="Delete the tag #<?= h($tag->name) ?>? It will be removed from its tasks.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_tag">
                        <input type="hidden" name="id" value="<?= $tag->id ?>">
                        <button type="submit" class="tag-delete" aria-label="Delete tag <?= h($tag->name) ?>">×</button>
                    </form>
                </li>
            <?php } ?>
        </ul>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
