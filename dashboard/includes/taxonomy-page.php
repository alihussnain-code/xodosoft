<?php
/**
 * Shared page for Categories and Tags (list + add + edit + delete on one page).
 * The including file sets $tax:
 *   table, label, plural, file, nav, maxName, maxSlug, countSql, deleteBlockedWhenUsed (bool)
 */
require_login();

$table = $tax['table'];
$errors = [];
$form = ['id' => 0, 'name' => '', 'slug' => ''];

if (is_post()) {
  verify_csrf();
  $action = $_POST['action'] ?? '';

  if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    try {
      $stmt = db()->prepare("SELECT name, ({$tax['countSql']}) AS posts FROM $table x WHERE x.id = :id");
      $stmt->execute([':id' => $id]);
      $row = $stmt->fetch();
      if (!$row) {
        flash('warning', "That {$tax['label']} no longer exists.");
      } elseif ($tax['deleteBlockedWhenUsed'] && $row['posts'] > 0) {
        flash('danger', "\"{$row['name']}\" is used by {$row['posts']} post(s). Move those posts to another {$tax['label']} first.");
      } else {
        db()->prepare("DELETE FROM $table WHERE id = :id")->execute([':id' => $id]);
        flash('success', ucfirst($tax['label']) . " \"{$row['name']}\" was deleted.");
      }
    } catch (PDOException $e) {
      error_log("[xodosoft] $table delete: " . $e->getMessage());
      flash('danger', is_constraint_error($e)
        ? "This {$tax['label']} is still used by posts and cannot be deleted."
        : "The {$tax['label']} could not be deleted.");
    }
    redirect($tax['file']);
  }

  if ($action === 'save') {
    $v = new Validator($_POST);
    $id = (int) ($_POST['id'] ?? 0);
    $name = $v->text('name', 'Name', 2, $tax['maxName']);
    $slug = $v->slug('slug', 'Slug', (string) $name, $tax['maxSlug']);
    $form = ['id' => $id, 'name' => (string) $name, 'slug' => (string) $slug];

    if (!$v->fails()) {
      $dup = db()->prepare("SELECT name, slug FROM $table WHERE (name = :n OR slug = :s) AND id <> :id LIMIT 1");
      $dup->execute([':n' => $name, ':s' => $slug, ':id' => $id]);
      if ($found = $dup->fetch()) {
        $v->addError(strcasecmp($found['name'], $name) === 0 ? 'name' : 'slug', "A {$tax['label']} with this " . (strcasecmp($found['name'], $name) === 0 ? 'name' : 'slug') . ' already exists.');
      }
    }

    if (!$v->fails()) {
      try {
        if ($id > 0) {
          $stmt = db()->prepare("UPDATE $table SET name = :n, slug = :s WHERE id = :id");
          $stmt->execute([':n' => $name, ':s' => $slug, ':id' => $id]);
          flash('success', ucfirst($tax['label']) . ' updated.');
        } else {
          db()->prepare("INSERT INTO $table (name, slug) VALUES (:n, :s)")->execute([':n' => $name, ':s' => $slug]);
          flash('success', ucfirst($tax['label']) . ' added.');
        }
        redirect($tax['file']);
      } catch (PDOException $e) {
        error_log("[xodosoft] $table save: " . $e->getMessage());
        $v->addError(is_duplicate_error($e) ? 'name' : 'form', is_duplicate_error($e)
          ? "A {$tax['label']} with this name or slug already exists."
          : "The {$tax['label']} could not be saved.");
      }
    }
    $errors = $v->errors();
  }
}

// Edit mode: ?edit=ID loads the row into the form
if (!$errors && isset($_GET['edit'])) {
  $stmt = db()->prepare("SELECT id, name, slug FROM $table WHERE id = :id");
  $stmt->execute([':id' => (int) $_GET['edit']]);
  if ($row = $stmt->fetch()) {
    $form = $row;
  }
}

$rows = [];
try {
  $rows = db()->query("SELECT x.id, x.name, x.slug, x.created_at, ({$tax['countSql']}) AS posts FROM $table x ORDER BY x.name")->fetchAll();
} catch (PDOException $e) {
  error_log("[xodosoft] $table list: " . $e->getMessage());
  flash('danger', "Could not load {$tax['plural']}.");
}

$isEditing = (int) $form['id'] > 0;
$pageTitle = ucfirst($tax['plural']);
$activeNav = $tax['nav'];
require __DIR__ . '/layout-start.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header fw-semibold"><?php echo $isEditing ? 'Edit ' . e($tax['label']) : 'Add ' . e($tax['label']); ?></div>
      <div class="card-body">
        <?php if (isset($errors['form'])) : ?><div class="alert alert-danger py-2"><?php echo e($errors['form']); ?></div><?php endif; ?>
        <form method="post" action="<?php echo e($tax['file']); ?>" class="needs-validation" novalidate>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
          <div class="mb-3">
            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" id="name" name="name" class="form-control<?php echo invalid_class($errors, 'name'); ?>"
              value="<?php echo e($form['name']); ?>" required minlength="2" maxlength="<?php echo (int) $tax['maxName']; ?>" data-slug-source="#slug">
            <div class="invalid-feedback"><?php echo e($errors['name'] ?? 'Name must be 2 to ' . $tax['maxName'] . ' characters.'); ?></div>
          </div>
          <div class="mb-3">
            <label for="slug" class="form-label">Slug</label>
            <input type="text" id="slug" name="slug" class="form-control<?php echo invalid_class($errors, 'slug'); ?>"
              value="<?php echo e($form['slug']); ?>" maxlength="<?php echo (int) $tax['maxSlug']; ?>" pattern="[a-z0-9]+(-[a-z0-9]+)*"
              data-auto-slug="<?php echo $isEditing ? '0' : '1'; ?>">
            <div class="invalid-feedback"><?php echo e($errors['slug'] ?? 'Use lowercase letters, numbers and single dashes only.'); ?></div>
            <div class="form-text">Used in website links. Filled in from the name.</div>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><?php echo $isEditing ? 'Save changes' : 'Add ' . e($tax['label']); ?></button>
            <?php if ($isEditing) : ?><a href="<?php echo e($tax['file']); ?>" class="btn btn-outline-secondary">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Name</th><th>Slug</th><th class="text-center">Posts</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php if (!$rows) : ?>
            <tr><td colspan="4" class="text-center text-secondary py-5">No <?php echo e($tax['plural']); ?> yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row) : ?>
            <tr<?php echo (int) $form['id'] === (int) $row['id'] ? ' class="table-active"' : ''; ?>>
              <td class="fw-semibold"><?php echo e($row['name']); ?></td>
              <td class="text-secondary"><?php echo e($row['slug']); ?></td>
              <td class="text-center"><a href="blogs.php<?php echo $tax['nav'] === 'categories' ? '?category=' . (int) $row['id'] : ''; ?>"><?php echo (int) $row['posts']; ?></a></td>
              <td class="text-end text-nowrap">
                <a href="<?php echo e($tax['file']); ?>?edit=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <form method="post" action="<?php echo e($tax['file']); ?>" class="d-inline"
                  data-confirm="Delete &quot;<?php echo e($row['name']); ?>&quot;?<?php echo !$tax['deleteBlockedWhenUsed'] && $row['posts'] > 0 ? ' It will be removed from ' . (int) $row['posts'] . ' post(s).' : ''; ?>">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout-end.php'; ?>
