<?php
/**
 * Dashboard bootstrap: database, session, authentication, CSRF, flash messages, helpers.
 * Every dashboard page starts with: require __DIR__ . '/includes/init.php';
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/validator.php';
require_once __DIR__ . '/../../includes/html-sanitizer.php';
require_once __DIR__ . '/uploads.php';

const ADMIN_IDLE_TIMEOUT = 7200;      // log out after 2 hours without activity
const LOGIN_MAX_ATTEMPTS = 5;         // failed logins allowed ...
const LOGIN_LOCK_MINUTES = 15;        // ... per IP address within this many minutes

// ---- Secure session ---------------------------------------------------------
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('xodo_admin');
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'secure'   => $isHttps,
  'httponly' => true,
  'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');

// ---- Authentication ---------------------------------------------------------
function current_admin()
{
  if (empty($_SESSION['admin_id'])) {
    return null;
  }
  if (time() - ($_SESSION['last_activity'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
    logout_admin();
    flash('warning', 'You were logged out after a period of inactivity. Please log in again.');
    return null;
  }
  $_SESSION['last_activity'] = time();
  return ['id' => (int) $_SESSION['admin_id'], 'email' => $_SESSION['admin_email']];
}

function require_login()
{
  if (!current_admin()) {
    if (empty($_SESSION['flash'])) {
      flash('warning', 'Please log in to continue.');
    }
    redirect('login.php');
  }
}

function login_admin(array $admin)
{
  session_regenerate_id(true);
  $_SESSION['admin_id'] = (int) $admin['id'];
  $_SESSION['admin_email'] = $admin['email'];
  $_SESSION['last_activity'] = time();
}

function logout_admin()
{
  $_SESSION = [];
  session_regenerate_id(true);
}

// ---- CSRF -----------------------------------------------------------------
function csrf_token()
{
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function csrf_field()
{
  return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Stops the request if the token is missing or wrong. */
function verify_csrf()
{
  // A file larger than PHP's post_max_size empties $_POST entirely - explain that instead of a CSRF error
  if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('danger', 'The upload was too large. Images must be 2 MB or smaller.');
    redirect($_SERVER['REQUEST_URI'] ?? 'index.php');
  }
  $token = $_POST['csrf_token'] ?? '';
  if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    http_response_code(400);
    flash('danger', 'Your session expired or the form was sent twice. Please try again.');
    redirect($_SERVER['REQUEST_URI'] ?? 'index.php');
  }
}

// ---- Flash messages & redirects ---------------------------------------------
function flash($type, $message)
{
  $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes()
{
  $messages = $_SESSION['flash'] ?? [];
  unset($_SESSION['flash']);
  return $messages;
}

function redirect($url)
{
  header('Location: ' . $url);
  exit;
}

function is_post()
{
  return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

// ---- Form helpers -------------------------------------------------------------
function invalid_class(array $errors, $field)
{
  return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, $field)
{
  return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
}

// ---- Pagination ---------------------------------------------------------------
function paginate($total, $page, $perPage)
{
  $pages = max(1, (int) ceil($total / $perPage));
  $page = min(max(1, (int) $page), $pages);
  return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'total' => (int) $total];
}

/** Bootstrap pagination that keeps the current query string (search, filters). */
function pagination_links(array $p)
{
  if ($p['pages'] <= 1) {
    return '';
  }
  $query = $_GET;
  $html = '<nav aria-label="Pages"><ul class="pagination pagination-sm mb-0">';
  for ($i = 1; $i <= $p['pages']; $i++) {
    $query['page'] = $i;
    $active = $i === $p['page'];
    $html .= '<li class="page-item' . ($active ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($query)) . '"' . ($active ? ' aria-current="page"' : '') . '>' . $i . '</a></li>';
  }
  return $html . '</ul></nav>';
}

function format_datetime($value, $format = 'M j, Y g:i A')
{
  return $value ? date($format, strtotime($value)) : '-';
}

function unread_contacts_count()
{
  try {
    return (int) db()->query('SELECT COUNT(*) FROM contacts WHERE is_read = 0')->fetchColumn();
  } catch (Throwable $e) {
    return 0;
  }
}
