<?php
/**
 * Dashboard layout (top). Set before including:
 *   $pageTitle  - shown in the browser tab and page header
 *   $activeNav  - dashboard | blogs | categories | tags | reviews | contacts | subscribers
 *   $extraHead  - optional extra <head> HTML (e.g. editor CSS)
 */
$admin = current_admin();
$unreadCount = unread_contacts_count();
$navItems = [
  'dashboard'   => ['index.php', 'bi-speedometer2', 'Overview'],
  'blogs'       => ['blogs.php', 'bi-journal-richtext', 'Blog Posts'],
  'categories'  => ['categories.php', 'bi-folder2', 'Categories'],
  'tags'        => ['tags.php', 'bi-tags', 'Tags'],
  'reviews'     => ['reviews.php', 'bi-star', 'Reviews'],
  'contacts'    => ['contacts.php', 'bi-envelope', 'Contact Messages'],
  'subscribers' => ['subscribers.php', 'bi-people', 'Subscribers'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo e($pageTitle ?? 'Dashboard'); ?> | XodoSoft Admin</title>
  <link rel="icon" href="../images/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <?php echo $extraHead ?? ''; ?>
  <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="dash-body">
  <aside class="dash-sidebar" id="dashSidebar">
    <a href="index.php" class="dash-brand">
      <img src="../images/logo.svg" alt="XodoSoft" width="150" height="100">
    </a>
    <nav class="dash-nav">
      <?php foreach ($navItems as $key => [$href, $icon, $label]) : ?>
      <a href="<?php echo $href; ?>" class="dash-nav__link<?php echo ($activeNav ?? '') === $key ? ' is-active' : ''; ?>"<?php echo ($activeNav ?? '') === $key ? ' aria-current="page"' : ''; ?>>
        <i class="bi <?php echo $icon; ?>"></i>
        <span><?php echo $label; ?></span>
        <?php if ($key === 'contacts' && $unreadCount > 0) : ?>
        <span class="badge rounded-pill text-bg-primary ms-auto"><?php echo $unreadCount; ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </nav>
    <a href="../index.php" target="_blank" rel="noopener" class="dash-nav__link dash-nav__site">
      <i class="bi bi-box-arrow-up-right"></i><span>View Website</span>
    </a>
  </aside>
  <div class="dash-backdrop" data-sidebar-close></div>

  <div class="dash-main">
    <header class="dash-topbar">
      <button type="button" class="btn btn-light d-lg-none" data-sidebar-toggle aria-controls="dashSidebar" aria-label="Open menu">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="dash-topbar__title"><?php echo e($pageTitle ?? 'Dashboard'); ?></h1>
      <div class="dash-topbar__user">
        <span class="d-none d-md-inline text-secondary small"><i class="bi bi-person-circle me-1"></i><?php echo e($admin['email'] ?? ''); ?></span>
        <form action="logout.php" method="post" class="d-inline">
          <?php echo csrf_field(); ?>
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
        </form>
      </div>
    </header>

    <main class="dash-content">
      <?php foreach (take_flashes() as $flash) : ?>
      <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
        <?php echo e($flash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      <?php endforeach; ?>
