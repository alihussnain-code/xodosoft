<?php
require_once __DIR__ . '/includes/site-data.php';

// Filters from the URL: blogs.php?category=slug | ?tag=slug | ?q=search, plus &page=N
$filters = [
  'category' => isset($_GET['category']) ? slugify($_GET['category']) : '',
  'tag'      => isset($_GET['tag']) ? slugify($_GET['tag']) : '',
  'q'        => isset($_GET['q']) ? mb_substr(trim((string) $_GET['q']), 0, 100) : '',
];
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$list = site_blog_list($filters, $page, 6);

$filterLabel = '';
if ($filters['category'] !== '') {
  $filterLabel = 'Category: ' . (site_category_name($filters['category']) ?? $filters['category']);
} elseif ($filters['tag'] !== '') {
  $filterLabel = 'Tag: ' . (site_tag_name($filters['tag']) ?? $filters['tag']);
} elseif ($filters['q'] !== '') {
  $filterLabel = 'Search: "' . $filters['q'] . '"';
}

function blogs_page_url($p)
{
  global $filters;
  $query = array_filter($filters, 'strlen');
  if ($p > 1) {
    $query['page'] = $p;
  }
  return 'blogs.php' . ($query ? '?' . http_build_query($query) : '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>XodoSoft | Blog</title>
  <!-- Stylesheets -->
  <link href="css/bootstrap.min.css" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/theme.css" rel="stylesheet" />
  <link href="css/custom.css" rel="stylesheet" />

  <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon" />
  <link rel="icon" href="images/favicon.ico" type="image/x-icon" />

  <!-- Responsive -->
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

</head>

<body class="tm-magic-cursor">
  <div class="page-wrapper">


    <?php $currentPage = 'blogs'; include 'includes/header.php'; ?>

  <div id="smooth-wrapper">
    <div id="smooth-content">

      <!-- Start main-content -->
      <section class="page-title">
        <div class="bg bg-video"><video autoplay muted loop playsinline><source src="images/resource/bg-video1.mp4" type="video/mp4"></video></div>
        <div class="container">
          <div class="title-outer text-center">
            <h1 class="title">Blogs</h1>
            <ul class="page-breadcrumb">
              <li><a href="index.php">Home</a></li>
              <li>Blogs</li>
            </ul>
          </div>
        </div>
      </section>
      <!-- end main-content -->

      <!-- Blog Section -->
      <section class="blog-section denge-fade pb-90">
        <div class="container">
          <?php if ($filterLabel !== '') : ?>
          <div class="xodo-blog-filter">
            <span><?php echo e($filterLabel); ?> <small>(<?php echo (int) $list['total']; ?> <?php echo $list['total'] === 1 ? 'post' : 'posts'; ?>)</small></span>
            <a href="blogs.php" class="xodo-blog-filter__clear">Show all posts <i class="fa-light fa-xmark"></i></a>
          </div>
          <?php endif; ?>

          <?php if (!$list['items']) : ?>
          <div class="xodo-empty-state">
            <div class="h4">No posts found</div>
            <p class="text">There are no articles here yet. Please check back soon<?php echo $filterLabel !== '' ? ' or <a href="blogs.php">browse all posts</a>' : ''; ?>.</p>
          </div>
          <?php else : ?>
          <div class="row g-24">
            <?php foreach ($list['items'] as $post) : $postUrl = blog_url($post['slug']); $postImg = upload_url('blogs', $post['image']); ?>
            <div class="col-xxl-4 col-lg-6">
              <div class="blog-block denge-fade">
                <div class="inner-block">
                  <div class="image"><a href="<?php echo e($postUrl); ?>"><img src="<?php echo e($postImg); ?>" alt="<?php echo e($post['title']); ?>"><img src="<?php echo e($postImg); ?>" alt=""></a></div>
                  <div class="content">
                    <div class="inner">
                      <div class="post-meta"><span class="date"><?php echo e(blog_date($post['published_at'])); ?></span></div>
                      <div class="h4 title"><a href="<?php echo e($postUrl); ?>"><?php echo e($post['title']); ?></a></div>
                      <a href="<?php echo e($postUrl); ?>" class="read-more">Read More</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <?php if ($list['pages'] > 1) : ?>
          <nav class="xodo-pagination" aria-label="Blog pages">
            <?php if ($list['page'] > 1) : ?>
            <a href="<?php echo e(blogs_page_url($list['page'] - 1)); ?>" class="xodo-pagination__link" aria-label="Previous page"><i class="fa-light fa-arrow-left"></i></a>
            <?php endif; ?>
            <?php for ($p = 1; $p <= $list['pages']; $p++) : ?>
            <a href="<?php echo e(blogs_page_url($p)); ?>" class="xodo-pagination__link<?php echo $p === $list['page'] ? ' is-active' : ''; ?>"<?php echo $p === $list['page'] ? ' aria-current="page"' : ''; ?>><?php echo $p; ?></a>
            <?php endfor; ?>
            <?php if ($list['page'] < $list['pages']) : ?>
            <a href="<?php echo e(blogs_page_url($list['page'] + 1)); ?>" class="xodo-pagination__link" aria-label="Next page"><i class="fa-light fa-arrow-right"></i></a>
            <?php endif; ?>
          </nav>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>
      <!-- Blog Section -->

        <?php $footerClass = 'mt-0'; include 'includes/footer.php'; ?>
    </div>
  </div>

  </div>
<!-- End Page Wrapper -->

<script src="js/jquery.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.fancybox.js"></script>
<script src="js/jquery-ui.js"></script>
<script src="js/wow.js"></script>
<script src="js/select2.min.js"></script>
<script src="js/appear.js"></script>
<script src="js/bxslider.js"></script>
<script src="js/knob.js"></script>
<script src="js/swiper.min.js"></script>
<script src="js/aos.js"></script>
<script src="js/gsap.min.js"></script>
<script src="js/ScrollTrigger.min.js"></script>
<script src="js/splitType.js"></script>
<script src="js/gsap-scroll-smoother.js"></script>
<script src="js/gsap-scroll-to-plugin.js"></script>
<script src="js/SplitText.min.js"></script>
<script src="js/custom-gsap.js"></script>
<script src="js/script.js"></script>
<script src="js/custom.js"></script>
<script src="js/site-forms.js"></script>
</body>
</html>
