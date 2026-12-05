<?php
/**
 * POST api/subscribe.php - newsletter signup from the footer form.
 */
require __DIR__ . '/bootstrap.php';

$v = new Validator($_POST);
$email = $v->email('email');

if ($v->fails()) {
  json_response(422, ['ok' => false, 'message' => $v->errors()['email'], 'errors' => $v->errors()]);
}

try {
  if (too_many_requests('subscribers', 5, 10)) {
    json_response(429, ['ok' => false, 'message' => 'Too many signups from your connection. Please try again later.']);
  }

  $stmt = db()->prepare('INSERT INTO subscribers (email, ip_address) VALUES (:email, :ip)');
  $stmt->execute([':email' => $email, ':ip' => client_ip()]);
} catch (PDOException $e) {
  if (is_duplicate_error($e)) {
    json_response(200, ['ok' => true, 'message' => 'You are already subscribed. Thank you!']);
  }
  error_log('[xodosoft] subscribe: ' . $e->getMessage());
  json_response(500, ['ok' => false, 'message' => 'Sorry, we could not subscribe you right now. Please try again later.']);
}

json_response(200, ['ok' => true, 'message' => 'Thanks for subscribing! You will receive our latest insights.']);
