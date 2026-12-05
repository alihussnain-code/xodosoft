<?php
/**
 * POST dashboard/upload-image.php - uploads an image placed inside a blog article (rich text editor).
 * Requires a logged-in admin and the CSRF token (sent in the X-CSRF-Token header).
 * Responds with JSON: {"ok":true,"url":"../images/uploads/blogs/content/<file>"}
 */
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');

function upload_json($status, array $payload)
{
  http_response_code($status);
  echo json_encode($payload);
  exit;
}

if (!is_post()) {
  upload_json(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
if (!current_admin()) {
  upload_json(401, ['ok' => false, 'message' => 'Your session has expired. Please log in again.']);
}
if (empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
  upload_json(413, ['ok' => false, 'message' => 'The image must be 2 MB or smaller.']);
}
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
  upload_json(400, ['ok' => false, 'message' => 'Security token mismatch. Please reload the page.']);
}

$v = new Validator($_POST);
$file = handle_image_upload('image', 'blog_content', true, $v);
if (!$file) {
  upload_json(422, ['ok' => false, 'message' => $v->errors()['image'] ?? 'The image could not be uploaded.']);
}

upload_json(200, ['ok' => true, 'url' => '../' . app_config('uploads')['blog_content'] . '/' . $file]);
