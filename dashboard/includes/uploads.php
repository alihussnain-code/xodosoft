<?php
/**
 * Image uploads for blog posts and reviews.
 * Files are checked by real content (not just the extension), renamed randomly and stored in
 * images/uploads/blogs or images/uploads/reviews (see includes/config.php).
 */

/**
 * Validate and store an uploaded image.
 * Returns the stored file name, or null when nothing was uploaded / validation failed (error added to $v).
 */
function handle_image_upload($field, $type, $required, Validator $v)
{
  $cfg = app_config('uploads');
  $file = $_FILES[$field] ?? null;

  if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    if ($required) {
      $v->addError($field, 'Please choose an image.');
    }
    return null;
  }

  if (is_array($file['error'])) {
    $v->addError($field, 'Please upload a single image.');
    return null;
  }

  if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > $cfg['max_bytes']) {
    $v->addError($field, 'The image must be 2 MB or smaller.');
    return null;
  }
  if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    $v->addError($field, 'The image could not be uploaded. Please try again.');
    return null;
  }

  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
  if (!isset($cfg['types'][$mime]) || @getimagesize($file['tmp_name']) === false) {
    $v->addError($field, 'Only JPG, PNG or WEBP images are allowed.');
    return null;
  }

  // Do not move the file while other fields still have errors
  if ($v->fails()) {
    return null;
  }

  $dir = XODO_ROOT . '/' . $cfg[$type];
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    $v->addError($field, 'The upload folder is not writable.');
    return null;
  }

  $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $cfg['types'][$mime];
  if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
    $v->addError($field, 'The image could not be saved. Please try again.');
    return null;
  }
  return $name;
}

/** Delete a previously uploaded image (only plain file names inside the upload folder). */
function delete_upload($type, $fileName)
{
  $fileName = (string) $fileName;
  if ($fileName === '' || basename($fileName) !== $fileName) {
    return;
  }
  $path = XODO_ROOT . '/' . app_config('uploads')[$type] . '/' . $fileName;
  if (is_file($path)) {
    @unlink($path);
  }
}
