<?php
/**
 * Allow-list HTML sanitizer for blog content written in the dashboard editor.
 * Keeps basic formatting, removes everything else (scripts, styles, event handlers, javascript: links).
 * Images are kept only when they were uploaded through the dashboard editor.
 */
require_once __DIR__ . '/db.php';

function sanitize_blog_html($html)
{
  $allowed = [
    'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
    'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [],
    'blockquote' => [], 'a' => ['href', 'target', 'rel'], 'hr' => [], 'code' => [], 'pre' => [],
    'img' => ['src', 'alt'],
  ];
  // Elements whose content must be dropped entirely, not just unwrapped
  $dropWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'noscript', 'template'];

  $html = trim((string) $html);
  if ($html === '') {
    return '';
  }

  $doc = new DOMDocument();
  $previous = libxml_use_internal_errors(true);
  $doc->loadHTML('<?xml encoding="utf-8"?><div id="xodo-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
  libxml_clear_errors();
  libxml_use_internal_errors($previous);

  $root = $doc->getElementById('xodo-root');
  if (!$root) {
    return '';
  }

  $clean = function (DOMNode $node) use (&$clean, $allowed, $dropWithContent) {
    for ($child = $node->firstChild; $child !== null; $child = $next) {
      $next = $child->nextSibling;

      if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
        $node->removeChild($child);
        continue;
      }
      if (!($child instanceof DOMElement)) {
        continue; // text nodes are kept (they are escaped on output by DOM)
      }

      $tag = strtolower($child->nodeName);
      if (in_array($tag, $dropWithContent, true)) {
        $node->removeChild($child);
        continue;
      }

      $clean($child);

      if (!isset($allowed[$tag])) {
        // Unknown tag (div, span, font, ...): keep its children, drop the tag itself
        while ($child->firstChild) {
          $node->insertBefore($child->firstChild, $child);
        }
        $node->removeChild($child);
        continue;
      }

      foreach (iterator_to_array($child->attributes) as $attr) {
        if (!in_array(strtolower($attr->name), $allowed[$tag], true)) {
          $child->removeAttribute($attr->name);
        }
      }

      if ($tag === 'img') {
        // Only images uploaded through the dashboard editor are allowed (no external or data: URLs)
        $src = blog_content_image_src($child->getAttribute('src'));
        if ($src === null) {
          $node->removeChild($child);
          continue;
        }
        $child->setAttribute('src', $src);
        $child->setAttribute('alt', mb_substr(trim($child->getAttribute('alt')), 0, 150));
      }

      if ($tag === 'a') {
        $href = trim($child->getAttribute('href'));
        if ($href === '' || !preg_match('~^(https?://|mailto:|tel:|/|#|[a-z0-9\-_.]+\.php)~i', $href)) {
          $child->removeAttribute('href');
        }
        if (strtolower($child->getAttribute('target')) === '_blank') {
          $child->setAttribute('rel', 'noopener noreferrer');
        } else {
          $child->removeAttribute('target');
          $child->removeAttribute('rel');
        }
      }
    }
  };
  $clean($root);

  $out = '';
  foreach ($root->childNodes as $child) {
    $out .= $doc->saveHTML($child);
  }
  return trim($out);
}

/**
 * Normalise an in-article image src to "images/uploads/blogs/content/<file>".
 * Accepts the dashboard form "../images/..." too. Returns null for anything else.
 */
function blog_content_image_src($src)
{
  $src = preg_replace('~^(\.\./)+~', '', trim((string) $src));
  $dir = app_config('uploads')['blog_content'];
  if (preg_match('~^' . preg_quote($dir, '~') . '/([A-Za-z0-9_\-]+\.(?:jpe?g|png|webp))$~', $src, $m)) {
    return $dir . '/' . $m[1];
  }
  return null;
}

/** File names of all in-article images used in a post's HTML. */
function blog_content_image_files($html)
{
  $dir = preg_quote(app_config('uploads')['blog_content'], '~');
  preg_match_all('~src="(?:\.\./)*' . $dir . '/([A-Za-z0-9_\-]+\.(?:jpe?g|png|webp))"~', (string) $html, $m);
  return array_values(array_unique($m[1]));
}

/** Plain-text length of HTML content (used for "content is too short" checks). */
function html_text_length($html)
{
  return mb_strlen(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8'))));
}
