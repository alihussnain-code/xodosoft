<?php
require __DIR__ . '/includes/init.php';
require_login();

if (is_post()) {
  verify_csrf();
  $action = $_POST['action'] ?? '';
  try {
    if ($action === 'delete') {
      $stmt = db()->prepare('DELETE FROM contacts WHERE id = :id');
      $stmt->execute([':id' => (int) ($_POST['id'] ?? 0)]);
      flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Message deleted.' : 'That message no longer exists.');
    } elseif ($action === 'mark_all_read') {
      $count = db()->exec('UPDATE contacts SET is_read = 1 WHERE is_read = 0');
      flash('success', $count . ' message(s) marked as read.');
    }
  } catch (PDOException $e) {
    error_log('[xodosoft] contacts action: ' . $e->getMessage());
    flash('danger', 'The action could not be completed.');
  }
  redirect('contacts.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['unread', 'read'], true) ? $_GET['status'] : '';

$where = [];
$params = [];
if ($q !== '') {
  $where[] = '(name LIKE :q1 OR email LIKE :q2 OR subject LIKE :q3 OR message LIKE :q4)';
  $params[':q1'] = $params[':q2'] = $params[':q3'] = $params[':q4'] = '%' . $q . '%';
}
if ($status !== '') {
  $where[] = 'is_read = ' . ($status === 'read' ? 1 : 0);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$messages = [];
$p = paginate(0, 1, 15);
try {
  $count = db()->prepare("SELECT COUNT(*) FROM contacts $whereSql");
  $count->execute($params);
  $p = paginate((int) $count->fetchColumn(), (int) ($_GET['page'] ?? 1), 15);
  $stmt = db()->prepare("SELECT id, name, email, subject, phone, message, source, is_read, created_at FROM contacts $whereSql
    ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
  foreach ($params as $k => $val) {
    $stmt->bindValue($k, $val);
  }
  $stmt->bindValue(':lim', 15, PDO::PARAM_INT);
  $stmt->bindValue(':off', $p['offset'], PDO::PARAM_INT);
  $stmt->execute();
  $messages = $stmt->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] contacts list: ' . $e->getMessage());
  flash('danger', 'Could not load messages.');
}

$sources = ['contact_page' => 'Contact page', 'home_page' => 'Home page'];
$pageTitle = 'Contact Messages';
$activeNav = 'contacts';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="card">
  <div class="card-header">
    <div class="row g-2 align-items-center">
      <div class="col-lg">
        <form class="row g-2" method="get" action="contacts.php">
          <div class="col-md-6"><input type="search" name="q" class="form-control" placeholder="Search name, email or message" value="<?php echo e($q); ?>" maxlength="100"></div>
          <div class="col-md-3">
            <select name="status" class="form-select" aria-label="Filter by status">
              <option value="">All messages</option>
              <option value="unread"<?php echo $status === 'unread' ? ' selected' : ''; ?>>Unread</option>
              <option value="read"<?php echo $status === 'read' ? ' selected' : ''; ?>>Read</option>
            </select>
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
            <?php if ($q !== '' || $status !== '') : ?><a href="contacts.php" class="btn btn-link">Clear</a><?php endif; ?>
          </div>
        </form>
      </div>
      <?php if ($unreadCount > 0) : ?>
      <div class="col-lg-auto">
        <form method="post" action="contacts.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="mark_all_read">
          <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-check2-all"></i> Mark all as read</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>From</th><th>Message</th><th>Form</th><th>Received</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$messages) : ?>
        <tr><td colspan="5" class="text-center text-secondary py-5">No messages found.</td></tr>
        <?php endif; ?>
        <?php foreach ($messages as $m) : ?>
        <tr class="<?php echo $m['is_read'] ? '' : 'dash-unread'; ?>">
          <td>
            <div class="fw-semibold"><?php if (!$m['is_read']) : ?><span class="dash-dot" title="Unread"></span><?php endif; ?><?php echo e($m['name']); ?></div>
            <div class="small text-secondary"><?php echo e($m['email']); ?></div>
          </td>
          <td style="max-width:380px">
            <a href="contact-view.php?id=<?php echo (int) $m['id']; ?>" class="text-body d-block text-truncate">
              <?php if ($m['subject']) : ?><span class="fw-semibold"><?php echo e($m['subject']); ?></span> &ndash; <?php endif; ?>
              <span class="text-secondary"><?php echo e(mb_strimwidth($m['message'], 0, 100, '...')); ?></span>
            </a>
          </td>
          <td><span class="badge text-bg-light border"><?php echo e($sources[$m['source']] ?? $m['source']); ?></span></td>
          <td class="text-nowrap small"><?php echo e(format_datetime($m['created_at'])); ?></td>
          <td class="text-end text-nowrap">
            <a href="contact-view.php?id=<?php echo (int) $m['id']; ?>" class="btn btn-sm btn-outline-primary" title="Read"><i class="bi bi-envelope-open"></i></a>
            <form method="post" action="contacts.php" class="d-inline" data-confirm="Delete this message from &quot;<?php echo e($m['name']); ?>&quot;?">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <span class="small text-secondary"><?php echo $p['total']; ?> message<?php echo $p['total'] === 1 ? '' : 's'; ?></span>
    <?php echo pagination_links($p); ?>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
