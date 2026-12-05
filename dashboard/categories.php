<?php
require __DIR__ . '/includes/init.php';

$tax = [
  'table'   => 'categories',
  'label'   => 'category',
  'plural'  => 'categories',
  'file'    => 'categories.php',
  'nav'     => 'categories',
  'maxName' => 60,
  'maxSlug' => 80,
  'countSql' => 'SELECT COUNT(*) FROM blogs b WHERE b.category_id = x.id',
  // Posts must always have a category, so a category that is in use cannot be deleted
  'deleteBlockedWhenUsed' => true,
];

require __DIR__ . '/includes/taxonomy-page.php';
