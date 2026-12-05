<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$review = ['name' => '', 'designation' => '', 'rating' => 5, 'review_text' => '', 'photo' => '', 'is_visible' => 1];

if ($isEdit) {
  $stmt = db()->prepare('SELECT * FROM reviews WHERE id = :id');
  $stmt->execute([':id' => $id]);
  $existing = $stmt->fetch();
  if (!$existing) {
    flash('warning', 'That review no longer exists.');
    redirect('reviews.php');
  }
  $review = array_merge($review, $existing);
}

if (is_post()) {
  verify_csrf();
  $v = new Validator($_POST);
  $name = $v->text('name', 'Client name', 2, 100);
  $designation = $v->text('designation', 'Designation', 2, 100);
  $rating = $v->integer('rating', 'Rating', 1, 5);
  $text = $v->text('review_text', 'Review', 20, 1000);
  $visible = isset($_POST['is_visible']) ? 1 : 0;

  $newPhoto = handle_image_upload('photo', 'reviews', !$isEdit, $v);

  $review = array_merge($review, [
    'name' => (string) $name, 'designation' => (string) $designation, 'rating' => (int) $rating,
    'review_text' => (string) $text, 'is_visible' => $visible,
  ]);

  if (!$v->fails()) {
    try {
      $data = [':name' => $name, ':designation' => $designation, ':rating' => $rating, ':text' => $text, ':visible' => $visible];
      if ($isEdit) {
        $data[':photo'] = $newPhoto ?: $review['photo'];
        $data[':id'] = $id;
        db()->prepare('UPDATE reviews SET name = :name, designation = :designation, rating = :rating, review_text = :text,
          photo = :photo, is_visible = :visible WHERE id = :id')->execute($data);
        if ($newPhoto && $existing['photo'] !== $newPhoto) {
          delete_upload('reviews', $existing['photo']);
        }
      } else {
        $data[':photo'] = $newPhoto;
        db()->prepare('INSERT INTO reviews (name, designation, rating, review_text, photo, is_visible)
          VALUES (:name, :designation, :rating, :text, :photo, :visible)')->execute($data);
      }
      flash('success', $isEdit ? 'Review updated.' : 'Review added.');
      redirect('reviews.php');
    } catch (PDOException $e) {
      if ($newPhoto) {
        delete_upload('reviews', $newPhoto);
      }
      error_log('[xodosoft] review save: ' . $e->getMessage());
      $v->addError('form', is_constraint_error($e) ? 'The database rejected some values. Please check the form.' : 'The review could not be saved. Please try again.');
    }
  }
  $errors = $v->errors();
}

$pageTitle = $isEdit ? 'Edit Review' : 'New Review';
$activeNav = 'reviews';
require __DIR__ . '/includes/layout-start.php';
?>
<div class="mb-3"><a href="reviews.php" class="small"><i class="bi bi-arrow-left"></i> Back to reviews</a></div>

<?php if (isset($errors['form'])) : ?>
<div class="alert alert-danger"><?php echo e($errors['form']); ?></div>
<?php elseif ($errors) : ?>
<div class="alert alert-danger">Please fix the highlighted fields below.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate action="review-form.php<?php echo $isEdit ? '?id=' . $id : ''; ?>">
  <?php echo csrf_field(); ?>
  <div class="row g-3">
    <div class="col-xl-8">
      <div class="card">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="name" class="form-label">Client name <span class="text-danger">*</span></label>
              <input type="text" id="name" name="name" class="form-control<?php echo invalid_class($errors, 'name'); ?>" value="<?php echo e($review['name']); ?>" required minlength="2" maxlength="100">
              <div class="invalid-feedback"><?php echo e($errors['name'] ?? 'Name must be 2 to 100 characters.'); ?></div>
            </div>
            <div class="col-md-6">
              <label for="designation" class="form-label">Designation / company <span class="text-danger">*</span></label>
              <input type="text" id="designation" name="designation" class="form-control<?php echo invalid_class($errors, 'designation'); ?>" value="<?php echo e($review['designation']); ?>" required minlength="2" maxlength="100" placeholder="e.g. Operations Manager">
              <div class="invalid-feedback"><?php echo e($errors['designation'] ?? 'Designation must be 2 to 100 characters.'); ?></div>
            </div>
            <div class="col-md-6">
              <label for="rating" class="form-label">Rating <span class="text-danger">*</span></label>
              <select id="rating" name="rating" class="form-select<?php echo invalid_class($errors, 'rating'); ?>" required>
                <?php for ($i = 5; $i >= 1; $i--) : ?>
                <option value="<?php echo $i; ?>"<?php echo (int) $review['rating'] === $i ? ' selected' : ''; ?>><?php echo $i; ?> star<?php echo $i > 1 ? 's' : ''; ?></option>
                <?php endfor; ?>
              </select>
              <div class="invalid-feedback"><?php echo e($errors['rating'] ?? 'Please choose a rating.'); ?></div>
            </div>
            <div class="col-md-6 d-flex align-items-end">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="is_visible" name="is_visible" value="1" <?php echo $review['is_visible'] ? 'checked' : ''; ?>>
                <label class="form-check-label" for="is_visible">Show on the website</label>
              </div>
            </div>
            <div class="col-12">
              <label for="review_text" class="form-label">Review <span class="text-danger">*</span></label>
              <textarea id="review_text" name="review_text" rows="5" class="form-control<?php echo invalid_class($errors, 'review_text'); ?>" required minlength="20" maxlength="1000" data-counter><?php echo e($review['review_text']); ?></textarea>
              <div class="invalid-feedback"><?php echo e($errors['review_text'] ?? 'Review must be 20 to 1000 characters.'); ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="card mb-3">
        <div class="card-header fw-semibold">Client photo <?php echo $isEdit ? '' : '<span class="text-danger">*</span>'; ?></div>
        <div class="card-body">
          <img src="<?php echo $review['photo'] ? '../' . e(upload_url('reviews', $review['photo'])) : ''; ?>" alt="" class="dash-preview dash-preview--square mb-2<?php echo $review['photo'] ? '' : ' d-none'; ?>" data-preview-for="photo">
          <input type="file" id="photo" name="photo" class="form-control<?php echo invalid_class($errors, 'photo'); ?>" accept="image/jpeg,image/png,image/webp"
            data-max-bytes="<?php echo (int) app_config('uploads')['max_bytes']; ?>" <?php echo $isEdit ? '' : 'required'; ?>>
          <div class="invalid-feedback"><?php echo e($errors['photo'] ?? 'Please choose a JPG, PNG or WEBP image up to 2 MB.'); ?></div>
          <div class="form-text">Used for the small avatar and the large image on the home page. A portrait photo works best. <?php echo $isEdit ? 'Leave empty to keep the current photo.' : ''; ?></div>
        </div>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?php echo $isEdit ? 'Save changes' : 'Add review'; ?></button>
        <a href="reviews.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </div>
</form>
<?php require __DIR__ . '/includes/layout-end.php'; ?>
