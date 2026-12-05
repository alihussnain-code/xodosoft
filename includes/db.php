<?php
/**
 * Database connection (PDO) and small shared helpers.
 * Used by the public website, the api/ endpoints and the dashboard.
 */

if (!defined('XODO_ROOT')) {
  define('XODO_ROOT', dirname(__DIR__));
}

function app_config($key = null)
{
  static $config = null;
  if ($config === null) {
    $config = require __DIR__ . '/config.php';
    date_default_timezone_set($config['timezone']);
  }
  return $key === null ? $config : ($config[$key] ?? null);
}

/** Shared PDO connection: exceptions on error, real prepared statements. */
function db()
{
  static $pdo = null;
  if ($pdo === null) {
    $c = app_config('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
  }
  return $pdo;
}

if (!function_exists('e')) {
  /** Escape text for HTML output. */
  function e($text)
  {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
  }
}

/** Turn any text into a URL slug: "Hello World!" -> "hello-world" */
function slugify($text)
{
  $text = strtolower(trim((string) $text));
  $text = preg_replace('/[^a-z0-9]+/', '-', $text);
  return trim($text, '-');
}

/** Public URL of an uploaded image, with a placeholder fallback when the file is missing. */
function upload_url($type, $file)
{
  $dir = app_config('uploads')[$type] ?? '';
  if ($file !== '' && $file !== null && is_file(XODO_ROOT . '/' . $dir . '/' . $file)) {
    return $dir . '/' . rawurlencode($file);
  }
  return app_config('placeholder_image');
}

function client_ip()
{
  return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/** Is this PDOException a duplicate-key error? */
function is_duplicate_error($e)
{
  return $e instanceof PDOException && ($e->errorInfo[1] ?? 0) == 1062;
}

/** Is this PDOException a CHECK / foreign key constraint failure? */
function is_constraint_error($e)
{
  return $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [4025, 1451, 1452, 3819], true);
}
