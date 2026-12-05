<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

if (is_post()) {
  verify_csrf();
  $action = $_POST['action'] ?? '';
  try {
    if ($action === 'delete') {
      db()->prepare('DELETE FROM contacts WHERE id = :id')->execute([':id' => $id]);
      flash('success', 'Message deleted.');
      redirect('contacts.php');
    }
    if ($action === 'mark_unread') {
      db()->prepare('UPDATE contacts SET is_read = 0 WHERE id = :id')->execute([':id' => $id]);
      flash('success', 'Message marked as unread.');
      redirect('contacts.php');
    }
  } catch (PDOException $e) {
    error_log('[xodosoft] contact view action: ' . $e->getMessage());
    flash('danger', 'The action could not be completed.');
  }
  redirect('contact-view.php?id=' . $id);
}

$stmt = db()->prepare('SELECT * FROM contacts WHERE id = :id');
$stmt->execute([':id' => $id]);
$m = $stmt->fetch();
if (!$m) {
  flash('warning', 'That message no longer exists.');
  redirect('contacts.php');
}
if (!$m['is_read']) {
  db()->prepare('UPDATE contacts SET is_read = 1 WHERE id = :id')->execute([':id' => $id]);
}

$sources = ['contact_page' => 'Contact page form', 'home_page' => 'Home page form'];
$replySubject = 'Re: ' . ($m['subject'] ?: 'Your message to XodoSoft');
$pageTitle = 'Message';
$activeNav = 'contacts';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="mb-3"><a href="contacts.php" class="small"><i class="bi bi-arrow-left"></i> Back to messages</a></div>

<div class="card">
  <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <div>
      <div class="fw-semibold fs-5"><?php echo e($m['subject'] ?: '(No subject)'); ?></div>
      <div class="small text-secondary"><?php echo e($sources[$m['source']] ?? $m['source']); ?> &middot; <?php echo e(format_datetime($m['created_at'], 'l, F j, Y \a\t g:i A')); ?></div>
    </div>
    <div class="d-flex gap-2">
      <a href="mailto:<?php echo e(rawurlencode($m['email'])); ?>?subject=<?php echo e(rawurlencode($replySubject)); ?>" class="btn btn-primary btn-sm"><i class="bi bi-reply"></i> Reply by email</a>
      <form method="post" action="contact-view.php?id=<?php echo $id; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="mark_unread">
        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-envelope"></i> Mark unread</button>
      </form>
      <form method="post" action="contact-view.php?id=<?php echo $id; ?>" data-confirm="Delete this message? This cannot be undone.">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
      </form>
    </div>
  </div>
  <div class="card-body">
    <dl class="row mb-4">
      <dt class="col-sm-2">Name</dt><dd class="col-sm-10"><?php echo e($m['name']); ?></dd>
      <dt class="col-sm-2">Email</dt><dd class="col-sm-10"><a href="mailto:<?php echo e(rawurlencode($m['email'])); ?>"><?php echo e($m['email']); ?></a></dd>
      <dt class="col-sm-2">Phone</dt><dd class="col-sm-10"><?php echo $m['phone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $m['phone'])) . '">' . e($m['phone']) . '</a>' : '<span class="text-secondary">Not provided</span>'; ?></dd>
    </dl>
    <div class="dash-message"><?php echo nl2br(e($m['message'])); ?></div>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
