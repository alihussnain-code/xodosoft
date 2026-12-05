<?php
require __DIR__ . '/includes/init.php';

$tax = [
  'table'   => 'tags',
  'label'   => 'tag',
  'plural'  => 'tags',
  'file'    => 'tags.php',
  'nav'     => 'tags',
  'maxName' => 40,
  'maxSlug' => 60,
  'countSql' => 'SELECT COUNT(*) FROM blog_tag bt WHERE bt.tag_id = x.id',
  // Deleting a tag simply removes it from its posts
  'deleteBlockedWhenUsed' => false,
];

require __DIR__ . '/includes/taxonomy-page.php';
