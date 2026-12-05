<?php
require __DIR__ . '/includes/init.php';
require_login();

$stats = ['posts' => 0, 'drafts' => 0, 'reviews' => 0, 'unread' => 0, 'subscribers' => 0];
$latestMessages = [];
$latestPosts = [];
try {
  $pdo = db();
  $stats['posts'] = (int) $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'published'")->fetchColumn();
  $stats['drafts'] = (int) $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'draft'")->fetchColumn();
  $stats['reviews'] = (int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE is_visible = 1')->fetchColumn();
  $stats['unread'] = (int) $pdo->query('SELECT COUNT(*) FROM contacts WHERE is_read = 0')->fetchColumn();
  $stats['subscribers'] = (int) $pdo->query('SELECT COUNT(*) FROM subscribers')->fetchColumn();
  $latestMessages = $pdo->query('SELECT id, name, email, subject, message, is_read, created_at FROM contacts ORDER BY created_at DESC LIMIT 5')->fetchAll();
  $latestPosts = $pdo->query('SELECT b.id, b.title, b.status, b.published_at, c.name AS category FROM blogs b JOIN categories c ON c.id = b.category_id ORDER BY b.updated_at DESC LIMIT 5')->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] overview: ' . $e->getMessage());
  flash('danger', 'Could not load statistics from the database.');
}

$pageTitle = 'Overview';
$activeNav = 'dashboard';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Published posts', $stats['posts'], 'bi-journal-richtext', 'blogs.php', $stats['drafts'] . ' draft' . ($stats['drafts'] === 1 ? '' : 's')],
    ['Visible reviews', $stats['reviews'], 'bi-star', 'reviews.php', 'Shown on the home page'],
    ['Unread messages', $stats['unread'], 'bi-envelope', 'contacts.php?status=unread', 'From the contact forms'],
    ['Subscribers', $stats['subscribers'], 'bi-people', 'subscribers.php', 'Newsletter signups'],
  ];
  foreach ($cards as [$label, $value, $icon, $href, $hint]) : ?>
  <div class="col-sm-6 col-xl-3">
    <a href="<?php echo $href; ?>" class="dash-stat card h-100 text-decoration-none">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="dash-stat__icon"><i class="bi <?php echo $icon; ?>"></i></span>
        <div>
          <div class="dash-stat__value"><?php echo $value; ?></div>
          <div class="dash-stat__label"><?php echo e($label); ?></div>
          <div class="small text-secondary"><?php echo e($hint); ?></div>
        </div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-xl-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Latest messages</span>
        <a href="contacts.php" class="small">View all</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$latestMessages) : ?>
        <div class="list-group-item text-secondary">No messages yet.</div>
        <?php endif; ?>
        <?php foreach ($latestMessages as $m) : ?>
        <a href="contact-view.php?id=<?php echo (int) $m['id']; ?>" class="list-group-item list-group-item-action">
          <div class="d-flex justify-content-between gap-2">
            <span class="<?php echo $m['is_read'] ? '' : 'fw-bold'; ?>">
              <?php if (!$m['is_read']) : ?><span class="dash-dot" title="Unread"></span><?php endif; ?>
              <?php echo e($m['name']); ?>
            </span>
            <small class="text-secondary text-nowrap"><?php echo e(format_datetime($m['created_at'], 'M j, g:i A')); ?></small>
          </div>
          <div class="small text-secondary text-truncate"><?php echo e($m['subject'] ?: mb_strimwidth($m['message'], 0, 90, '...')); ?></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recently updated posts</span>
        <a href="blog-form.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New post</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$latestPosts) : ?>
        <div class="list-group-item text-secondary">No posts yet.</div>
        <?php endif; ?>
        <?php foreach ($latestPosts as $p) : ?>
        <a href="blog-form.php?id=<?php echo (int) $p['id']; ?>" class="list-group-item list-group-item-action">
          <div class="d-flex justify-content-between gap-2">
            <span class="text-truncate"><?php echo e($p['title']); ?></span>
            <span class="badge <?php echo $p['status'] === 'published' ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?php echo e(ucfirst($p['status'])); ?></span>
          </div>
          <div class="small text-secondary"><?php echo e($p['category']); ?> &middot; <?php echo e(format_datetime($p['published_at'], 'M j, Y')); ?></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
