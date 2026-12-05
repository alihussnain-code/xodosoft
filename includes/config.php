<?php
/**
 * Site configuration. Change the database settings here when moving to a live server.
 */
return [
  'db' => [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'name'    => 'xodosoft',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
  ],

  // Image uploads (paths are relative to the project root)
  'uploads' => [
    'blogs'     => 'images/uploads/blogs',
    'blog_content' => 'images/uploads/blogs/content', // images placed inside the article text
    'reviews'   => 'images/uploads/reviews',
    'max_bytes' => 2 * 1024 * 1024, // 2 MB
    'types'     => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
  ],

  // Shown when a blog/review image file is missing
  'placeholder_image' => 'images/resource/blog1-1.jpg',

  'timezone' => 'Asia/Karachi',
];
