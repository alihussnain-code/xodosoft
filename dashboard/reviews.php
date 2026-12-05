<?php
require __DIR__ . '/includes/init.php';
require_login();

if (is_post()) {
  verify_csrf();
  $action = $_POST['action'] ?? '';
  $id = (int) ($_POST['id'] ?? 0);
  try {
    $stmt = db()->prepare('SELECT name, photo, is_visible FROM reviews WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $review = $stmt->fetch();
    if (!$review) {
      flash('warning', 'That review no longer exists.');
    } elseif ($action === 'toggle') {
      db()->prepare('UPDATE reviews SET is_visible = 1 - is_visible WHERE id = :id')->execute([':id' => $id]);
      flash('success', 'Review by ' . $review['name'] . ($review['is_visible'] ? ' is now hidden from the website.' : ' is now shown on the website.'));
    } elseif ($action === 'delete') {
      db()->prepare('DELETE FROM reviews WHERE id = :id')->execute([':id' => $id]);
      delete_upload('reviews', $review['photo']);
      flash('success', 'Review by ' . $review['name'] . ' was deleted.');
    }
  } catch (PDOException $e) {
    error_log('[xodosoft] review action: ' . $e->getMessage());
    flash('danger', 'The action could not be completed.');
  }
  redirect('reviews.php');
}

$reviews = [];
try {
  $reviews = db()->query('SELECT id, name, designation, rating, review_text, photo, is_visible, created_at FROM reviews ORDER BY created_at DESC, id DESC')->fetchAll();
} catch (PDOException $e) {
  error_log('[xodosoft] review list: ' . $e->getMessage());
  flash('danger', 'Could not load reviews.');
}
$visible = array_filter($reviews, function ($r) { return $r['is_visible']; });
$average = $visible ? number_format(array_sum(array_column($visible, 'rating')) / count($visible), 1) : '-';

$pageTitle = 'Reviews';
$activeNav = 'reviews';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="card">
  <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <span class="small text-secondary">
      <?php echo count($visible); ?> of <?php echo count($reviews); ?> shown on the website &middot; average rating
      <strong class="text-body"><?php echo e($average); ?></strong> (shown in the home page "rating" box)
    </span>
    <a href="review-form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New review</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th style="width:70px">Photo</th><th>Client</th><th>Rating</th><th>Review</th><th>Website</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (!$reviews) : ?>
        <tr><td colspan="6" class="text-center text-secondary py-5">No reviews yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($reviews as $r) : ?>
        <tr>
          <td><img src="../<?php echo e(upload_url('reviews', $r['photo'])); ?>" alt="" class="dash-avatar"></td>
          <td>
            <div class="fw-semibold"><?php echo e($r['name']); ?></div>
            <div class="small text-secondary"><?php echo e($r['designation']); ?></div>
          </td>
          <td class="text-nowrap dash-stars" aria-label="<?php echo (int) $r['rating']; ?> out of 5">
            <?php for ($i = 1; $i <= 5; $i++) : ?><i class="bi <?php echo $i <= $r['rating'] ? 'bi-star-fill' : 'bi-star'; ?>"></i><?php endfor; ?>
          </td>
          <td class="small" style="max-width:360px"><?php echo e(mb_strimwidth($r['review_text'], 0, 120, '...')); ?></td>
          <td>
            <form method="post" action="reviews.php" class="d-inline">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
              <button type="submit" class="btn btn-sm <?php echo $r['is_visible'] ? 'btn-success' : 'btn-outline-secondary'; ?>" title="Click to <?php echo $r['is_visible'] ? 'hide' : 'show'; ?>">
                <i class="bi <?php echo $r['is_visible'] ? 'bi-eye' : 'bi-eye-slash'; ?>"></i> <?php echo $r['is_visible'] ? 'Shown' : 'Hidden'; ?>
              </button>
            </form>
          </td>
          <td class="text-end text-nowrap">
            <a href="review-form.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" action="reviews.php" class="d-inline" data-confirm="Delete the review by &quot;<?php echo e($r['name']); ?>&quot;?">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
