<?php
require_once __DIR__ . '/includes/site-data.php';
require_once __DIR__ . '/includes/html-sanitizer.php';

$slug = isset($_GET['slug']) ? slugify($_GET['slug']) : '';
$blog = $slug !== '' ? site_blog_by_slug($slug) : null;

if (!$blog) {
  http_response_code(404);
}

$tags = $blog ? site_blog_tags($blog['id']) : [];
$neighbors = $blog ? site_blog_neighbors($blog) : ['prev' => null, 'next' => null];
$latestPosts = site_latest_blogs(3, $blog ? $blog['id'] : 0);
$categories = site_categories();
$allTags = site_tags();
$pageTitle = $blog ? $blog['title'] : 'Post Not Found';
$shareUrl = (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '#') : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>XodoSoft | <?php echo e($pageTitle); ?></title>
  <?php if ($blog) : ?>
  <meta name="description" content="<?php echo e($blog['excerpt']); ?>" />
  <?php endif; ?>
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
            <h1 class="title">Blog Details</h1>
            <ul class="page-breadcrumb">
              <li><a href="index.php">Home</a></li>
              <li><a href="blogs.php">Blogs</a></li>
              <li><?php echo e($blog ? $blog['category_name'] : 'Not Found'); ?></li>
            </ul>
          </div>
        </div>
      </section>
      <!-- end main-content -->

      <!--Blog Details Start-->
      <section class="blog-details pt-120 pb-120">
        <div class="container">
          <div class="row">
            <div class="col-xl-8 col-lg-7">
              <div class="blog-details__left">
                <?php if (!$blog) : ?>
                <div class="xodo-empty-state">
                  <div class="h3">This post could not be found</div>
                  <p class="text">It may have been moved or is no longer available.</p>
                  <a href="blogs.php" class="theme-btn-one">Browse all posts <i class="fa-light fa-arrow-up-right"></i></a>
                </div>
                <?php else : ?>
                <div class="blog-details__img">
                  <img src="<?php echo e(upload_url('blogs', $blog['image'])); ?>" alt="<?php echo e($blog['title']); ?>">
                  <div class="blog-details__date">
                    <span class="day"><?php echo e(blog_date($blog['published_at'], 'd')); ?></span>
                    <span class="month"><?php echo e(blog_date($blog['published_at'], 'M')); ?></span>
                  </div>
                </div>
                <div class="blog-details__content">
                  <ul class="list-unstyled blog-details__meta">
                    <li><span><i class="fas fa-user-circle"></i> XodoSoft Team</span></li>
                    <li><a href="blogs.php?category=<?php echo e(rawurlencode($blog['category_slug'])); ?>"><i class="fas fa-folder"></i> <?php echo e($blog['category_name']); ?></a></li>
                  </ul>
                  <h2 class="h3 blog-details__title"><?php echo e($blog['title']); ?></h2>
                  <div class="blog-details__body">
                    <?php echo sanitize_blog_html($blog['content']); ?>
                  </div>
                </div>
                <div class="blog-details__bottom">
                  <p class="blog-details__tags">
                    <?php if ($tags) : ?>
                    <span>Tags</span>
                    <?php foreach ($tags as $tag) : ?>
                    <a href="blogs.php?tag=<?php echo e(rawurlencode($tag['slug'])); ?>"><?php echo e($tag['name']); ?></a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                  </p>
                  <div class="blog-details__social-list">
                    <a href="https://x.com/intent/post?url=<?php echo e(rawurlencode($shareUrl)); ?>&amp;text=<?php echo e(rawurlencode($blog['title'])); ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><svg class="x-icon" viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" /></svg></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo e(rawurlencode($shareUrl)); ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo e(rawurlencode($shareUrl)); ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                  </div>
                </div>
                <?php if ($neighbors['prev'] || $neighbors['next']) : ?>
                <div class="nav-links">
                  <div class="prev">
                    <?php if ($neighbors['prev']) : ?>
                    <a href="<?php echo e(blog_url($neighbors['prev']['slug'])); ?>" rel="prev"><?php echo e($neighbors['prev']['title']); ?></a>
                    <?php endif; ?>
                  </div>
                  <div class="next">
                    <?php if ($neighbors['next']) : ?>
                    <a href="<?php echo e(blog_url($neighbors['next']['slug'])); ?>" rel="next"><?php echo e($neighbors['next']['title']); ?></a>
                    <?php endif; ?>
                  </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-xl-4 col-lg-5">
              <div class="sidebar">
                <div class="sidebar__single sidebar__search">
                  <form action="blogs.php" method="get" class="sidebar__search-form" role="search">
                    <input type="search" name="q" placeholder="Search here" maxlength="100" aria-label="Search blog posts" required>
                    <button type="submit" aria-label="Search"><i class="lnr-icon-search"></i></button>
                  </form>
                </div>
                <?php if ($latestPosts) : ?>
                <div class="sidebar__single sidebar__post">
                  <div class="h3 sidebar__title">Latest Posts</div>
                  <ul class="sidebar__post-list list-unstyled">
                    <?php foreach ($latestPosts as $post) : ?>
                    <li>
                      <div class="sidebar__post-image"> <img src="<?php echo e(upload_url('blogs', $post['image'])); ?>" alt="<?php echo e($post['title']); ?>"> </div>
                      <div class="sidebar__post-content">
                        <div class="h3">
                          <span class="sidebar__post-content-meta">
                          <i class="fas fa-calendar"></i><?php echo e(blog_date($post['published_at'], 'M j, Y')); ?></span>
                          <a href="<?php echo e(blog_url($post['slug'])); ?>"><?php echo e($post['title']); ?></a>
                        </div>
                      </div>
                    </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <?php endif; ?>
                <?php if ($categories) : ?>
                <div class="sidebar__single sidebar__category">
                  <div class="h3 sidebar__title">Categories</div>
                  <ul class="sidebar__category-list list-unstyled">
                    <?php foreach ($categories as $category) : ?>
                    <li<?php echo $blog && $blog['category_slug'] === $category['slug'] ? ' class="active"' : ''; ?>><a href="blogs.php?category=<?php echo e(rawurlencode($category['slug'])); ?>"><?php echo e($category['name']); ?> (<?php echo (int) $category['posts']; ?>)<span class="fa-light fa-arrow-right"></span></a></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <?php endif; ?>
                <?php if ($allTags) : ?>
                <div class="sidebar__single sidebar__tags">
                  <div class="h3 sidebar__title">Tags</div>
                  <div class="sidebar__tags-list">
                    <?php foreach ($allTags as $tag) : ?>
                    <a href="blogs.php?tag=<?php echo e(rawurlencode($tag['slug'])); ?>"><?php echo e($tag['name']); ?></a>
                    <?php endforeach; ?>
                  </div>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!--Blog Details End-->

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
