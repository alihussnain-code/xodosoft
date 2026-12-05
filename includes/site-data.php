<?php
/**
 * Read-only queries used by the public website pages.
 * Every function fails safe: if the database is unavailable the page still renders
 * (with empty lists) and the error is written to the PHP error log.
 */
require_once __DIR__ . '/db.php';

const BLOG_PUBLISHED_SQL = "b.status = 'published' AND b.published_at <= NOW()";

function site_safe(callable $fn, $fallback)
{
  try {
    return $fn();
  } catch (Throwable $e) {
    error_log('[xodosoft] ' . $e->getMessage());
    return $fallback;
  }
}

function blog_url($slug)
{
  return 'blog.php?slug=' . rawurlencode($slug);
}

function blog_date($datetime, $format = 'F j, Y')
{
  return date($format, strtotime($datetime));
}

/** Latest published posts (home page, sidebar). */
function site_latest_blogs($limit = 3, $excludeId = 0)
{
  return site_safe(function () use ($limit, $excludeId) {
    $stmt = db()->prepare("SELECT b.id, b.title, b.slug, b.excerpt, b.image, b.published_at
      FROM blogs b WHERE " . BLOG_PUBLISHED_SQL . " AND b.id <> :exclude
      ORDER BY b.published_at DESC, b.id DESC LIMIT :lim");
    $stmt->bindValue(':exclude', (int) $excludeId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
  }, []);
}

/**
 * Paginated blog list with optional filters.
 * $filters: ['category' => slug, 'tag' => slug, 'q' => search text]
 */
function site_blog_list(array $filters, $page = 1, $perPage = 6)
{
  return site_safe(function () use ($filters, $page, $perPage) {
    $where = [BLOG_PUBLISHED_SQL];
    $params = [];
    if (!empty($filters['category'])) {
      $where[] = 'c.slug = :category';
      $params[':category'] = $filters['category'];
    }
    if (!empty($filters['tag'])) {
      $where[] = 'EXISTS (SELECT 1 FROM blog_tag bt JOIN tags t ON t.id = bt.tag_id WHERE bt.blog_id = b.id AND t.slug = :tag)';
      $params[':tag'] = $filters['tag'];
    }
    if (!empty($filters['q'])) {
      $where[] = '(b.title LIKE :q1 OR b.excerpt LIKE :q2)';
      $params[':q1'] = $params[':q2'] = '%' . $filters['q'] . '%';
    }
    $whereSql = implode(' AND ', $where);

    $count = db()->prepare("SELECT COUNT(*) FROM blogs b JOIN categories c ON c.id = b.category_id WHERE $whereSql");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, (int) $page), $pages);

    $stmt = db()->prepare("SELECT b.id, b.title, b.slug, b.excerpt, b.image, b.published_at, c.name AS category_name, c.slug AS category_slug
      FROM blogs b JOIN categories c ON c.id = b.category_id
      WHERE $whereSql ORDER BY b.published_at DESC, b.id DESC LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) {
      $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':lim', (int) $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
  }, ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1]);
}

function site_blog_by_slug($slug)
{
  return site_safe(function () use ($slug) {
    $stmt = db()->prepare("SELECT b.*, c.name AS category_name, c.slug AS category_slug
      FROM blogs b JOIN categories c ON c.id = b.category_id
      WHERE b.slug = :slug AND " . BLOG_PUBLISHED_SQL . " LIMIT 1");
    $stmt->execute([':slug' => $slug]);
    return $stmt->fetch() ?: null;
  }, null);
}

function site_blog_tags($blogId)
{
  return site_safe(function () use ($blogId) {
    $stmt = db()->prepare('SELECT t.name, t.slug FROM tags t JOIN blog_tag bt ON bt.tag_id = t.id WHERE bt.blog_id = :id ORDER BY t.name');
    $stmt->execute([':id' => $blogId]);
    return $stmt->fetchAll();
  }, []);
}

/** Previous (older) and next (newer) published posts. */
function site_blog_neighbors(array $blog)
{
  return site_safe(function () use ($blog) {
    $prev = db()->prepare("SELECT title, slug FROM blogs b WHERE " . BLOG_PUBLISHED_SQL . "
      AND (b.published_at < :d1 OR (b.published_at = :d2 AND b.id < :id1)) ORDER BY b.published_at DESC, b.id DESC LIMIT 1");
    $prev->execute([':d1' => $blog['published_at'], ':d2' => $blog['published_at'], ':id1' => $blog['id']]);
    $next = db()->prepare("SELECT title, slug FROM blogs b WHERE " . BLOG_PUBLISHED_SQL . "
      AND (b.published_at > :d1 OR (b.published_at = :d2 AND b.id > :id1)) ORDER BY b.published_at ASC, b.id ASC LIMIT 1");
    $next->execute([':d1' => $blog['published_at'], ':d2' => $blog['published_at'], ':id1' => $blog['id']]);
    return ['prev' => $prev->fetch() ?: null, 'next' => $next->fetch() ?: null];
  }, ['prev' => null, 'next' => null]);
}

/** Categories that have at least one published post, with post counts. */
function site_categories()
{
  return site_safe(function () {
    return db()->query("SELECT c.name, c.slug, COUNT(b.id) AS posts
      FROM categories c JOIN blogs b ON b.category_id = c.id AND " . BLOG_PUBLISHED_SQL . "
      GROUP BY c.id, c.name, c.slug ORDER BY c.name")->fetchAll();
  }, []);
}

/** Tags used by at least one published post. */
function site_tags()
{
  return site_safe(function () {
    return db()->query("SELECT DISTINCT t.name, t.slug
      FROM tags t JOIN blog_tag bt ON bt.tag_id = t.id JOIN blogs b ON b.id = bt.blog_id AND " . BLOG_PUBLISHED_SQL . "
      ORDER BY t.name")->fetchAll();
  }, []);
}

function site_category_name($slug)
{
  return site_safe(function () use ($slug) {
    $stmt = db()->prepare('SELECT name FROM categories WHERE slug = :s');
    $stmt->execute([':s' => $slug]);
    return $stmt->fetchColumn() ?: null;
  }, null);
}

function site_tag_name($slug)
{
  return site_safe(function () use ($slug) {
    $stmt = db()->prepare('SELECT name FROM tags WHERE slug = :s');
    $stmt->execute([':s' => $slug]);
    return $stmt->fetchColumn() ?: null;
  }, null);
}

/** Visible reviews for the home page slider, newest first. */
function site_reviews()
{
  return site_safe(function () {
    return db()->query('SELECT name, designation, rating, review_text, photo FROM reviews WHERE is_visible = 1 ORDER BY created_at DESC, id DESC')->fetchAll();
  }, []);
}

/** Average rating of visible reviews (one decimal), e.g. 4.8 */
function site_review_average(array $reviews)
{
  if (!$reviews) {
    return null;
  }
  return number_format(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

/** Five star icons, filled up to $rating (uses the theme's Font Awesome). */
function rating_stars($rating)
{
  $html = '';
  for ($i = 1; $i <= 5; $i++) {
    $html .= $i <= (int) $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
  }
  return $html;
}
