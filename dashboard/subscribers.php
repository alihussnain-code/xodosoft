<?php
require __DIR__ . '/includes/init.php';
require_login();

// ---- CSV export (all subscribers, or the current search) ------------------------
$q = trim((string) ($_GET['q'] ?? ''));
$where = $q !== '' ? 'WHERE email LIKE :q' : '';
$params = $q !== '' ? [':q' => '%' . $q . '%'] : [];

if (($_GET['export'] ?? '') === 'csv') {
  $stmt = db()->prepare("SELECT email, created_at FROM subscribers $where ORDER BY created_at DESC");
  $stmt->execute($params);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="xodosoft-subscribers-' . date('Y-m-d') . '.csv"');
  $out = fopen('php://output', 'w');
  fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows characters correctly
  fputcsv($out, ['Email', 'Subscribed at']);
  while ($row = $stmt->fetch()) {
    // Prevent spreadsheet formula injection (values starting with = + - @)
    $email = preg_match('/^[=+\-@]/', $row['email']) ? "'" . $row['email'] : $row['email'];
    fputcsv($out, [$email, $row['created_at']]);
  }
  fclose($out);
  exit;
}

// ---- Delete -------------------------------------------------------------------
if (is_post() && ($_POST['action'] ?? '') === 'delete') {
  verify_csrf();
  try {
    $stmt = db()->prepare('DELETE FROM subscribers WHERE id = :id');
    $stmt->execute([':id' => (int) ($_POST['id'] ?? 0)]);
    flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Subscriber removed.' : 'That subscriber no longer exists.');
  } catch (PDOException $e) {
    error_log('[xodosoft] subscriber delete: ' . $e->getMessage());
    flash('danger', 'The subscriber could not be removed.');
  }
  redirect('subscribers.php');
}

// ---- List ---------------------------------------------------------------------
$subscribers = [];
$p = paginate(0, 1, 20);
try {
  $count = db()->prepare("SELECT COUNT(*) FROM subscribers $where");
  $count->execute($params);
  $p = paginate((int) $count->fetchColumn(), (int) ($_GET['page'] ?? 1), 20);
  $stmt = db()->prepare("SELECT id, email, created_at FROM subscribers $where ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
  foreach ($params as $k => $val) {
    $stmt->bindValue($k, $val);
  }
  $stmt->bindValue(':lim', 20, PDO::PARAM_INT);
  $stmt->bindValue(':off', $p['offset'], PDO::PARAM_INT);
  $stmt->execute();
  $subscribers = $stmt->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] subscriber list: ' . $e->getMessage());
  flash('danger', 'Could not load subscribers.');
}

$pageTitle = 'Newsletter Subscribers';
$activeNav = 'subscribers';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="card">
  <div class="card-header">
    <form class="row g-2 align-items-center" method="get" action="subscribers.php">
      <div class="col-md-5"><input type="search" name="q" class="form-control" placeholder="Search email" value="<?php echo e($q); ?>" maxlength="100"></div>
      <div class="col-md-7 d-flex gap-2">
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Search</button>
        <?php if ($q !== '') : ?><a href="subscribers.php" class="btn btn-link">Clear</a><?php endif; ?>
        <a href="subscribers.php?<?php echo e(http_build_query(array_filter(['q' => $q, 'export' => 'csv']))); ?>" class="btn btn-success ms-auto">
          <i class="bi bi-download"></i> Export CSV
        </a>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>#</th><th>Email</th><th>Subscribed</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$subscribers) : ?>
        <tr><td colspan="4" class="text-center text-secondary py-5">No subscribers found.</td></tr>
        <?php endif; ?>
        <?php foreach ($subscribers as $i => $s) : ?>
        <tr>
          <td class="text-secondary small"><?php echo $p['offset'] + $i + 1; ?></td>
          <td><a href="mailto:<?php echo e(rawurlencode($s['email'])); ?>" class="text-body"><?php echo e($s['email']); ?></a></td>
          <td class="small text-nowrap"><?php echo e(format_datetime($s['created_at'])); ?></td>
          <td class="text-end">
            <form method="post" action="subscribers.php" class="d-inline" data-confirm="Remove <?php echo e($s['email']); ?> from the newsletter list?">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <span class="small text-secondary"><?php echo $p['total']; ?> subscriber<?php echo $p['total'] === 1 ? '' : 's'; ?></span>
    <?php echo pagination_links($p); ?>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
