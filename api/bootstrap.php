<?php
/**
 * Shared setup for the public JSON endpoints (contact form, newsletter).
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/validator.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function json_response($status, array $payload)
{
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  json_response(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

// Only accept submissions sent from this website (blocks cross-site form posts)
$origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origin !== '') {
  $originHost = parse_url($origin, PHP_URL_HOST);
  $serverHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
  if ($originHost !== $serverHost) {
    json_response(403, ['ok' => false, 'message' => 'Invalid request origin.']);
  }
}

// Honeypot: real visitors never fill the hidden "website" field
if (trim($_POST['website'] ?? '') !== '') {
  json_response(200, ['ok' => true, 'message' => 'Thank you!']);
}

/** Simple rate limit: at most $max rows from this IP in the last $minutes. */
function too_many_requests($table, $max, $minutes)
{
  $stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE ip_address = :ip AND created_at > (NOW() - INTERVAL :m MINUTE)");
  $stmt->bindValue(':ip', client_ip());
  $stmt->bindValue(':m', (int) $minutes, PDO::PARAM_INT);
  $stmt->execute();
  return (int) $stmt->fetchColumn() >= $max;
}
