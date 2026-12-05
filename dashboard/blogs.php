<?php
require __DIR__ . '/includes/init.php';
require_login();

// ---- Delete -------------------------------------------------------------------
if (is_post() && ($_POST['action'] ?? '') === 'delete') {
  verify_csrf();
  $id = (int) ($_POST['id'] ?? 0);
  try {
    $stmt = db()->prepare('SELECT image, title, content FROM blogs WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $post = $stmt->fetch();
    if ($post) {
      db()->prepare('DELETE FROM blogs WHERE id = :id')->execute([':id' => $id]); // blog_tag rows cascade
      delete_upload('blogs', $post['image']);
      foreach (blog_content_image_files($post['content']) as $contentImage) {
        delete_upload('blog_content', $contentImage);
      }
      flash('success', 'Post "' . $post['title'] . '" was deleted.');
    } else {
      flash('warning', 'That post no longer exists.');
    }
  } catch (PDOException $e) {
    error_log('[xodosoft] blog delete: ' . $e->getMessage());
    flash('danger', 'The post could not be deleted.');
  }
  redirect('blogs.php');
}

// ---- List ---------------------------------------------------------------------
$q = trim((string) ($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['published', 'draft'], true) ? $_GET['status'] : '';
$categoryId = (int) ($_GET['category'] ?? 0);

$where = [];
$params = [];
if ($q !== '') {
  $where[] = '(b.title LIKE :q1 OR b.slug LIKE :q2)';
  $params[':q1'] = $params[':q2'] = '%' . $q . '%';
}
if ($status !== '') {
  $where[] = 'b.status = :status';
  $params[':status'] = $status;
}
if ($categoryId > 0) {
  $where[] = 'b.category_id = :cat';
  $params[':cat'] = $categoryId;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$posts = [];
$categories = [];
$p = paginate(0, 1, 10);
try {
  $categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
  $count = db()->prepare("SELECT COUNT(*) FROM blogs b $whereSql");
  $count->execute($params);
  $p = paginate((int) $count->fetchColumn(), (int) ($_GET['page'] ?? 1), 10);

  $stmt = db()->prepare("SELECT b.id, b.title, b.slug, b.image, b.status, b.published_at, c.name AS category,
      (SELECT COUNT(*) FROM blog_tag bt WHERE bt.blog_id = b.id) AS tag_count
    FROM blogs b JOIN categories c ON c.id = b.category_id $whereSql
    ORDER BY b.published_at DESC, b.id DESC LIMIT :lim OFFSET :off");
  foreach ($params as $k => $val) {
    $stmt->bindValue($k, $val);
  }
  $stmt->bindValue(':lim', 10, PDO::PARAM_INT);
  $stmt->bindValue(':off', $p['offset'], PDO::PARAM_INT);
  $stmt->execute();
  $posts = $stmt->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] blog list: ' . $e->getMessage());
  flash('danger', 'Could not load posts from the database.');
}

$pageTitle = 'Blog Posts';
$activeNav = 'blogs';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="card">
  <div class="card-header">
    <form class="row g-2 align-items-center" method="get" action="blogs.php">
      <div class="col-md-4">
        <input type="search" name="q" class="form-control" placeholder="Search title or slug" value="<?php echo e($q); ?>" maxlength="100">
      </div>
      <div class="col-md-3">
        <select name="category" class="form-select" aria-label="Filter by category">
          <option value="">All categories</option>
          <?php foreach ($categories as $c) : ?>
          <option value="<?php echo (int) $c['id']; ?>"<?php echo $categoryId === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select" aria-label="Filter by status">
          <option value="">All statuses</option>
          <option value="published"<?php echo $status === 'published' ? ' selected' : ''; ?>>Published</option>
          <option value="draft"<?php echo $status === 'draft' ? ' selected' : ''; ?>>Draft</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
        <?php if ($q !== '' || $status !== '' || $categoryId) : ?><a href="blogs.php" class="btn btn-link">Clear</a><?php endif; ?>
        <a href="blog-form.php" class="btn btn-primary ms-auto text-nowrap"><i class="bi bi-plus-lg"></i> New post</a>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Image</th>
          <th>Title</th>
          <th>Category</th>
          <th>Status</th>
          <th>Publish date</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$posts) : ?>
        <tr><td colspan="6" class="text-center text-secondary py-5">No posts found.</td></tr>
        <?php endif; ?>
        <?php foreach ($posts as $post) : ?>
        <tr>
          <td><img src="../<?php echo e(upload_url('blogs', $post['image'])); ?>" alt="" class="dash-thumb"></td>
          <td>
            <a href="blog-form.php?id=<?php echo (int) $post['id']; ?>" class="fw-semibold text-body"><?php echo e($post['title']); ?></a>
            <div class="small text-secondary"><?php echo e($post['slug']); ?> &middot; <?php echo (int) $post['tag_count']; ?> tag<?php echo $post['tag_count'] == 1 ? '' : 's'; ?></div>
          </td>
          <td><?php echo e($post['category']); ?></td>
          <td>
            <?php $isLive = $post['status'] === 'published' && strtotime($post['published_at']) <= time(); ?>
            <span class="badge <?php echo $post['status'] === 'draft' ? 'text-bg-secondary' : ($isLive ? 'text-bg-success' : 'text-bg-info'); ?>">
              <?php echo $post['status'] === 'draft' ? 'Draft' : ($isLive ? 'Published' : 'Scheduled'); ?>
            </span>
          </td>
          <td class="text-nowrap"><?php echo e(format_datetime($post['published_at'])); ?></td>
          <td class="text-end text-nowrap">
            <?php if ($isLive) : ?>
            <a href="../blog.php?slug=<?php echo e(rawurlencode($post['slug'])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="View on website"><i class="bi bi-eye"></i></a>
            <?php endif; ?>
            <a href="blog-form.php?id=<?php echo (int) $post['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" action="blogs.php" class="d-inline" data-confirm="Delete the post &quot;<?php echo e($post['title']); ?>&quot;? This cannot be undone.">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int) $post['id']; ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <span class="small text-secondary"><?php echo $p['total']; ?> post<?php echo $p['total'] === 1 ? '' : 's'; ?></span>
    <?php echo pagination_links($p); ?>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
