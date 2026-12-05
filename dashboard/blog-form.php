<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

try {
  $categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
  $allTags = db()->query('SELECT id, name FROM tags ORDER BY name')->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] blog form lookups: ' . $e->getMessage());
  flash('danger', 'Could not load categories and tags.');
  redirect('blogs.php');
}

// Defaults for a new post
$post = [
  'title' => '', 'slug' => '', 'category_id' => 0, 'excerpt' => '', 'content' => '', 'image' => '',
  'status' => 'published', 'published_at' => date('Y-m-d H:i:00'), 'tag_ids' => [],
];

if ($isEdit) {
  $stmt = db()->prepare('SELECT * FROM blogs WHERE id = :id');
  $stmt->execute([':id' => $id]);
  $existing = $stmt->fetch();
  if (!$existing) {
    flash('warning', 'That post no longer exists.');
    redirect('blogs.php');
  }
  $tagStmt = db()->prepare('SELECT tag_id FROM blog_tag WHERE blog_id = :id');
  $tagStmt->execute([':id' => $id]);
  $post = array_merge($post, $existing, ['tag_ids' => array_map('intval', $tagStmt->fetchAll(PDO::FETCH_COLUMN))]);
}

if (is_post()) {
  verify_csrf();
  $v = new Validator($_POST);

  $title = $v->text('title', 'Title', 5, 200);
  $slug = $v->slug('slug', 'Slug', (string) $title, 220);
  $categoryId = $v->integer('category_id', 'Category', 1, PHP_INT_MAX);
  $excerpt = $v->text('excerpt', 'Excerpt', 20, 300);
  $status = $v->in('status', 'status', ['published', 'draft']);
  $publishedAt = $v->datetime('published_at', 'Publish date');

  $content = sanitize_blog_html($_POST['content'] ?? '');
  if (html_text_length($content) < 50) {
    $v->addError('content', 'Content must be at least 50 characters of text.');
  }

  $categoryIds = array_map('intval', array_column($categories, 'id'));
  if ($categoryId && !in_array($categoryId, $categoryIds, true)) {
    $v->addError('category_id', 'Please choose a valid category.');
  }

  $validTagIds = array_map('intval', array_column($allTags, 'id'));
  $tagIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['tags'] ?? [])))));
  if (array_diff($tagIds, $validTagIds)) {
    $v->addError('tags', 'One or more selected tags no longer exist.');
  }

  if ($slug && !$v->fails()) {
    $dup = db()->prepare('SELECT COUNT(*) FROM blogs WHERE slug = :slug AND id <> :id');
    $dup->execute([':slug' => $slug, ':id' => $id]);
    if ($dup->fetchColumn() > 0) {
      $v->addError('slug', 'Another post already uses this slug. Please change it.');
    }
  }

  // Image: required for new posts, optional when editing (keeps the current one)
  $newImage = handle_image_upload('image', 'blogs', !$isEdit, $v);

  // Keep what was typed so the form can be shown again with errors
  $post = array_merge($post, [
    'title' => (string) $title, 'slug' => (string) $slug, 'category_id' => (int) $categoryId, 'excerpt' => (string) $excerpt,
    'content' => $content, 'status' => (string) $status,
    'published_at' => $publishedAt ?: $post['published_at'], 'tag_ids' => $tagIds,
  ]);

  if (!$v->fails()) {
    $pdo = db();
    try {
      $pdo->beginTransaction();
      $data = [
        ':category_id' => $categoryId, ':title' => $title, ':slug' => $slug, ':excerpt' => $excerpt,
        ':content' => $content, ':status' => $status, ':published_at' => $publishedAt,
      ];
      if ($isEdit) {
        $data[':image'] = $newImage ?: $post['image'];
        $data[':id'] = $id;
        $pdo->prepare('UPDATE blogs SET category_id = :category_id, title = :title, slug = :slug, excerpt = :excerpt, content = :content,
          image = :image, status = :status, published_at = :published_at WHERE id = :id')->execute($data);
        $blogId = $id;
      } else {
        $data[':image'] = $newImage;
        $pdo->prepare('INSERT INTO blogs (category_id, title, slug, excerpt, content, image, status, published_at)
          VALUES (:category_id, :title, :slug, :excerpt, :content, :image, :status, :published_at)')->execute($data);
        $blogId = (int) $pdo->lastInsertId();
      }

      $pdo->prepare('DELETE FROM blog_tag WHERE blog_id = :id')->execute([':id' => $blogId]);
      $insertTag = $pdo->prepare('INSERT INTO blog_tag (blog_id, tag_id) VALUES (:b, :t)');
      foreach ($tagIds as $tagId) {
        $insertTag->execute([':b' => $blogId, ':t' => $tagId]);
      }
      $pdo->commit();

      if ($isEdit && $newImage && $existing['image'] !== $newImage) {
        delete_upload('blogs', $existing['image']);
      }
      if ($isEdit) {
        // In-article images that were removed from the text are no longer needed
        foreach (array_diff(blog_content_image_files($existing['content']), blog_content_image_files($content)) as $unused) {
          delete_upload('blog_content', $unused);
        }
      }
      flash('success', $isEdit ? 'Post updated.' : 'Post created.');
      redirect('blogs.php');
    } catch (PDOException $e) {
      $pdo->rollBack();
      if ($newImage) {
        delete_upload('blogs', $newImage);
      }
      error_log('[xodosoft] blog save: ' . $e->getMessage());
      if (is_duplicate_error($e)) {
        $v->addError('slug', 'Another post already uses this slug. Please change it.');
      } else {
        $v->addError('form', is_constraint_error($e) ? 'The database rejected some values. Please check the form.' : 'The post could not be saved. Please try again.');
      }
    }
  }
  $errors = $v->errors();
}

$pageTitle = $isEdit ? 'Edit Post' : 'New Post';
$activeNav = 'blogs';
$extraHead = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css">';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>'
  . '<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="mb-3">
  <a href="blogs.php" class="small"><i class="bi bi-arrow-left"></i> Back to posts</a>
</div>

<?php if (isset($errors['form'])) : ?>
<div class="alert alert-danger"><?php echo e($errors['form']); ?></div>
<?php elseif ($errors) : ?>
<div class="alert alert-danger">Please fix the highlighted fields below.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate
  action="blog-form.php<?php echo $isEdit ? '?id=' . $id : ''; ?>">
  <?php echo csrf_field(); ?>
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" id="title" name="title" class="form-control<?php echo invalid_class($errors, 'title'); ?>"
              value="<?php echo e($post['title']); ?>" required minlength="5" maxlength="200" data-slug-source="#slug">
            <div class="invalid-feedback"><?php echo e($errors['title'] ?? 'Title must be 5 to 200 characters.'); ?></div>
          </div>
          <div class="mb-3">
            <label for="slug" class="form-label">Slug (web address)</label>
            <div class="input-group has-validation">
              <span class="input-group-text small">blog.php?slug=</span>
              <input type="text" id="slug" name="slug" class="form-control<?php echo invalid_class($errors, 'slug'); ?>"
                value="<?php echo e($post['slug']); ?>" maxlength="220" pattern="[a-z0-9]+(-[a-z0-9]+)*"
                data-auto-slug="<?php echo $isEdit ? '0' : '1'; ?>">
              <div class="invalid-feedback"><?php echo e($errors['slug'] ?? 'Use lowercase letters, numbers and single dashes only.'); ?></div>
            </div>
            <div class="form-text">Filled in automatically from the title. Lowercase letters, numbers and dashes.</div>
          </div>
          <div class="mb-3">
            <label for="excerpt" class="form-label">Excerpt <span class="text-danger">*</span></label>
            <textarea id="excerpt" name="excerpt" rows="3" class="form-control<?php echo invalid_class($errors, 'excerpt'); ?>"
              required minlength="20" maxlength="300" data-counter><?php echo e($post['excerpt']); ?></textarea>
            <div class="invalid-feedback"><?php echo e($errors['excerpt'] ?? 'Excerpt must be 20 to 300 characters.'); ?></div>
            <div class="form-text">Short summary used in search results and previews.</div>
          </div>
          <div class="mb-1">
            <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
            <textarea id="content" name="content" class="form-control js-editor<?php echo invalid_class($errors, 'content'); ?>"
              data-min-text="50" rows="14" data-upload-url="upload-image.php"
              data-max-bytes="<?php echo (int) app_config('uploads')['max_bytes']; ?>"><?php echo e($post['content']); ?></textarea>
            <div data-editor-upload-msg class="small mt-1 text-secondary">Use the picture button (or drag an image into the text) to add images inside the article. JPG, PNG or WEBP, max 2 MB.</div>
            <div class="invalid-feedback<?php echo isset($errors['content']) ? ' d-block' : ''; ?>" data-editor-feedback>
              <?php echo e($errors['content'] ?? 'Content must be at least 50 characters of text.'); ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card mb-3">
        <div class="card-header fw-semibold">Publishing</div>
        <div class="card-body">
          <div class="mb-3">
            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
            <select id="status" name="status" class="form-select<?php echo invalid_class($errors, 'status'); ?>" required>
              <option value="published"<?php echo $post['status'] === 'published' ? ' selected' : ''; ?>>Published</option>
              <option value="draft"<?php echo $post['status'] === 'draft' ? ' selected' : ''; ?>>Draft (hidden from website)</option>
            </select>
            <?php echo field_error($errors, 'status'); ?>
          </div>
          <div class="mb-3">
            <label for="published_at" class="form-label">Publish date <span class="text-danger">*</span></label>
            <input type="datetime-local" id="published_at" name="published_at" class="form-control<?php echo invalid_class($errors, 'published_at'); ?>"
              value="<?php echo e(date('Y-m-d\TH:i', strtotime($post['published_at']))); ?>" required>
            <div class="invalid-feedback"><?php echo e($errors['published_at'] ?? 'Please choose a date and time.'); ?></div>
            <div class="form-text">A future date schedules the post.</div>
          </div>
          <div class="mb-0">
            <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
            <select id="category_id" name="category_id" class="form-select<?php echo invalid_class($errors, 'category_id'); ?>" required>
              <option value="">Choose a category</option>
              <?php foreach ($categories as $c) : ?>
              <option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $post['category_id'] === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?php echo e($errors['category_id'] ?? 'Please choose a category.'); ?></div>
            <?php if (!$categories) : ?><div class="form-text text-danger">Create a category first on the <a href="categories.php">Categories</a> page.</div><?php endif; ?>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
          <span class="fw-semibold">Tags</span>
          <a href="tags.php" class="small">Manage tags</a>
        </div>
        <div class="card-body dash-checklist">
          <?php if (!$allTags) : ?><span class="text-secondary small">No tags yet.</span><?php endif; ?>
          <?php foreach ($allTags as $t) : ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="tags[]" value="<?php echo (int) $t['id']; ?>" id="tag<?php echo (int) $t['id']; ?>"
              <?php echo in_array((int) $t['id'], $post['tag_ids'], true) ? 'checked' : ''; ?>>
            <label class="form-check-label" for="tag<?php echo (int) $t['id']; ?>"><?php echo e($t['name']); ?></label>
          </div>
          <?php endforeach; ?>
          <?php echo field_error($errors, 'tags'); ?>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header fw-semibold">Featured image <?php echo $isEdit ? '' : '<span class="text-danger">*</span>'; ?></div>
        <div class="card-body">
          <img src="<?php echo $post['image'] ? '../' . e(upload_url('blogs', $post['image'])) : ''; ?>" alt="" class="dash-preview mb-2<?php echo $post['image'] ? '' : ' d-none'; ?>" data-preview-for="image">
          <input type="file" id="image" name="image" class="form-control<?php echo invalid_class($errors, 'image'); ?>"
            accept="image/jpeg,image/png,image/webp" data-max-bytes="<?php echo (int) app_config('uploads')['max_bytes']; ?>" <?php echo $isEdit ? '' : 'required'; ?>>
          <div class="invalid-feedback"><?php echo e($errors['image'] ?? 'Please choose a JPG, PNG or WEBP image up to 2 MB.'); ?></div>
          <div class="form-text"><?php echo $isEdit ? 'Leave empty to keep the current image. ' : ''; ?>JPG, PNG or WEBP, max 2 MB.</div>
        </div>
      </div>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?php echo $isEdit ? 'Save changes' : 'Create post'; ?></button>
        <a href="blogs.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </div>
</form>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
