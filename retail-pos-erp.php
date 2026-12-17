<?php
$demoLink = 'contact.php?subject=' . rawurlencode('Demo request: Retail POS ERP');
$img = 'images/products/retail-pos/';

// Feature explorer tabs (Point-of-Sale, Multi-Branch, Inventory, Products, Promotions, Audit)
$featureTabs = [
  [
    'id' => 'pos', 'icon' => 'fa-cash-register', 'label' => 'Point of Sale',
    'eyebrow' => 'Point-of-Sale Operations',
    'title' => 'Manage the Complete Retail Transaction',
    'text' => 'XodoSoft goes beyond basic billing. The platform manages the full transaction lifecycle, from sales and returns to exchanges, alterations and customer requests, while keeping stock and operational information connected.',
    'image' => 'pos-operations.jpg',
    'items' => [
      ['fa-receipt', 'Sales', 'Process and record day-to-day retail sales through the POS.'],
      ['fa-rotate-left', 'Sales Return', 'Handle returns through controlled transactions that keep sales and stock records current.'],
      ['fa-right-left', 'Sales Exchange', 'Process exchanges while keeping transaction and inventory information connected.'],
      ['fa-scissors', 'Alteration Requests & Payments', 'Record alteration requirements and the related customer payments in the sale.'],
      ['fa-clipboard-check', 'Customer Requisitions', 'Capture customer requests for products or items that are not currently available.'],
    ],
  ],
  [
    'id' => 'branches', 'icon' => 'fa-store', 'label' => 'Multi-Branch',
    'eyebrow' => 'Multi-Branch Retail Management',
    'title' => 'Connect Stores Through One System',
    'text' => 'Run every branch from one centralized retail environment instead of separate store systems, so store teams respond to customers faster and management sees the whole retail network.',
    'image' => 'multi-branch.jpg',
    'items' => [
      ['fa-network-wired', 'Multi-Branch Integration', 'Connect branches and centralize operational information across locations.'],
      ['fa-truck-fast', 'Branch-to-Branch Transfers', 'Move stock between branches through structured system transactions.'],
      ['fa-magnifying-glass', 'Cross-Branch Availability', 'Check if another branch has an item when it is out of stock at the current store.'],
    ],
  ],
  [
    'id' => 'inventory', 'icon' => 'fa-boxes-stacked', 'label' => 'Inventory',
    'eyebrow' => 'Inventory & Stock Management',
    'title' => 'Know What You Have. Know Where It Is.',
    'text' => 'Sales transactions update stock information directly, giving you clear inventory visibility across every branch. Centralized stock data reduces disconnected information and improves operational control.',
    'image' => 'inventory.jpg',
    'items' => [
      ['fa-arrows-rotate', 'Inventory Movement', 'Track how stock moves through sales, returns and transfers.'],
      ['fa-box-open', 'Stock Availability', 'See what is available right now, item by item.'],
      ['fa-warehouse', 'Branch-Level Stock', 'View stock levels for each individual branch.'],
      ['fa-truck', 'Branch-to-Branch Transfers', 'Keep transfers between locations accurate and recorded.'],
      ['fa-magnifying-glass', 'Availability Across Locations', 'Find products anywhere in the retail network.'],
    ],
  ],
  [
    'id' => 'products', 'icon' => 'fa-barcode', 'label' => 'Products & Barcodes',
    'eyebrow' => 'Product & Barcode Management',
    'title' => 'Centralize Product Information',
    'text' => 'Keep one structured source of product information for every branch and identify every item consistently at the counter and in the store.',
    'image' => 'products-barcodes.jpg',
    'items' => [
      ['fa-layer-group', 'Product Master Management', 'Maintain structured product information through centralized master records.'],
      ['fa-barcode', 'Barcode Generation & Printing', 'Generate and print product barcodes directly from the system.'],
    ],
  ],
  [
    'id' => 'promotions', 'icon' => 'fa-tags', 'label' => 'Promotions',
    'eyebrow' => 'Promotions & Discount Management',
    'title' => 'Control Offers Through the System',
    'text' => 'Run time-sensitive and product-specific campaigns with full control over what is discounted, for whom and for how long.',
    'image' => 'promotions.jpg',
    'items' => [
      ['fa-percent', 'Discount Voucher Generation & Printing', 'Create and print discount vouchers for controlled promotional activity.'],
      ['fa-calendar-check', 'Sales Offer Integration', 'Set up offers for selected products, items and date ranges.'],
    ],
  ],
  [
    'id' => 'audit', 'icon' => 'fa-user-shield', 'label' => 'Audit & Access',
    'eyebrow' => 'Audit Trail & Access Control',
    'title' => 'Strengthen Operational Accountability',
    'text' => 'Retail operations involve sensitive transactions, adjustments and stock movements. A system audit trail gives management visibility and accountability over relevant activity.',
    'image' => 'audit-access.jpg',
    'items' => [
      ['fa-shield-check', 'Audit Trail', 'Keep visibility over relevant system transactions and activities.'],
      ['fa-user-shield', 'Role-Based Access Control', 'Give each employee access only to the functions their role needs.'],
    ],
  ],
];

$benefits = [
  ['fa-store', 'Multi-Branch Operations', 'Manage multiple retail locations through one connected system.'],
  ['fa-magnifying-glass', 'Cross-Branch Stock Visibility', 'Check product availability across branches.'],
  ['fa-truck-fast', 'Branch-to-Branch Transfers', 'Control stock movement between locations.'],
  ['fa-cash-register', 'Complete Transaction Management', 'Sales, returns, exchanges, alterations and customer requests.'],
  ['fa-boxes-stacked', 'Integrated Inventory', 'Retail transactions connected directly with stock information.'],
  ['fa-barcode', 'Product & Barcode Management', 'Centralized product information and in-system barcodes.'],
  ['fa-tags', 'Promotion Management', 'Discount vouchers and date- or item-specific offers.'],
  ['fa-shield-check', 'Audit Trail', 'Visibility over relevant transactions and activities.'],
  ['fa-user-shield', 'Role-Based Access', 'System functions controlled by user responsibility.'],
  ['fa-chart-line', 'Finance & HR', 'POS extended into wider retail business management.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>XodoSoft | Retail POS ERP</title>
  <meta name="description" content="XodoSoft Retail POS ERP connects point-of-sale, branches, inventory, promotions, finance and employees in one centralized retail platform." />
  <!-- Stylesheets -->
  <link href="css/bootstrap.min.css" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/theme.css" rel="stylesheet" />
  <link href="css/custom.css" rel="stylesheet" />
  <link href="css/product-retail-pos.css" rel="stylesheet" />

  <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon" />
  <link rel="icon" href="images/favicon.ico" type="image/x-icon" />

  <!-- Responsive -->
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>

<body class="tm-magic-cursor">
  <div class="page-wrapper">

    <?php $currentPage = 'product'; include 'includes/header.php'; ?>

  <div id="smooth-wrapper">
    <div id="smooth-content">

      <!-- ===== Hero ===== -->
      <section class="rpos-hero">
        <div class="rpos-hero__glow" aria-hidden="true"></div>
        <div class="container">
          <div class="row align-items-center g-5">
            <div class="col-lg-6">
              <span class="rpos-eyebrow"><i class="fa-light fa-cash-register"></i> Retail POS ERP</span>
              <h1 class="rpos-hero__title">One Platform for Every <span>Store, Sale</span> and Stock Movement</h1>
              <p class="rpos-hero__text">XodoSoft Retail POS ERP connects point-of-sale transactions, branches, inventory, stock movement, promotions, customer requirements, finance and employee management through one centralized retail platform.</p>
              <div class="rpos-hero__actions">
                <a href="<?php echo htmlspecialchars($demoLink); ?>" class="theme-btn-one">Book a Demo <i class="fa-light fa-arrow-up-right"></i></a>
                <a href="#rpos-features" class="rpos-btn-ghost" data-rpos-scroll>Explore Features <i class="fa-light fa-arrow-down"></i></a>
              </div>
              <ul class="rpos-hero__points">
                <li><i class="fa-solid fa-check"></i> Multi-branch ready</li>
                <li><i class="fa-solid fa-check"></i> Real-time stock</li>
                <li><i class="fa-solid fa-check"></i> Role-based access</li>
              </ul>
            </div>
            <div class="col-lg-6">
              <div class="rpos-hero__media">
                <img src="<?php echo $img; ?>hero.jpg" alt="Customer paying at a retail point-of-sale counter" width="1200" height="900">
                <div class="rpos-chip rpos-chip--one"><i class="fa-light fa-store"></i><div><strong>All branches</strong><span>One connected system</span></div></div>
                <div class="rpos-chip rpos-chip--two"><i class="fa-light fa-boxes-stacked"></i><div><strong>Stock updated</strong><span>with every sale</span></div></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Highlights strip ===== -->
      <section class="rpos-highlights">
        <div class="container">
          <div class="rpos-highlights__grid">
            <div class="rpos-highlight"><i class="fa-light fa-network-wired"></i><div><strong>Multi-Branch</strong><span>Every store in one system</span></div></div>
            <div class="rpos-highlight"><i class="fa-light fa-boxes-stacked"></i><div><strong>Integrated Inventory</strong><span>Sales linked to stock</span></div></div>
            <div class="rpos-highlight"><i class="fa-light fa-tags"></i><div><strong>Promotions</strong><span>Vouchers & dated offers</span></div></div>
            <div class="rpos-highlight"><i class="fa-light fa-shield-check"></i><div><strong>Audit & Access</strong><span>Full accountability</span></div></div>
          </div>
        </div>
      </section>

      <!-- ===== Feature explorer (tabs) ===== -->
      <section class="rpos-features" id="rpos-features">
        <div class="container">
          <div class="rpos-section-head">
            <span class="rpos-eyebrow">Everything your stores need</span>
            <h2 class="rpos-section-title">Built for the Way Retail Really Works</h2>
            <p class="rpos-section-text">Explore the modules that connect your counters, branches and back office.</p>
          </div>

          <div class="rpos-tabs" data-rpos-tabs>
            <div class="rpos-tabs__list" role="tablist" aria-label="Retail POS ERP features">
              <?php foreach ($featureTabs as $i => $tab) : ?>
              <button type="button" class="rpos-tabs__tab<?php echo $i === 0 ? ' is-active' : ''; ?>" role="tab"
                id="rpos-tab-<?php echo $tab['id']; ?>" aria-controls="rpos-panel-<?php echo $tab['id']; ?>"
                aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" tabindex="<?php echo $i === 0 ? '0' : '-1'; ?>">
                <i class="fa-light <?php echo $tab['icon']; ?>"></i><span><?php echo $tab['label']; ?></span>
              </button>
              <?php endforeach; ?>
            </div>

            <?php foreach ($featureTabs as $i => $tab) : ?>
            <div class="rpos-tabs__panel<?php echo $i === 0 ? ' is-active' : ''; ?>" role="tabpanel" id="rpos-panel-<?php echo $tab['id']; ?>"
              aria-labelledby="rpos-tab-<?php echo $tab['id']; ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
              <div class="row g-4 align-items-center">
                <div class="col-lg-6 order-lg-2">
                  <div class="rpos-panel__media"><img src="<?php echo $img . $tab['image']; ?>" alt="<?php echo htmlspecialchars($tab['eyebrow']); ?>" loading="lazy" width="1000" height="750"></div>
                </div>
                <div class="col-lg-6">
                  <span class="rpos-panel__eyebrow"><?php echo $tab['eyebrow']; ?></span>
                  <h3 class="rpos-panel__title"><?php echo $tab['title']; ?></h3>
                  <p class="rpos-panel__text"><?php echo $tab['text']; ?></p>
                  <ul class="rpos-modules">
                    <?php foreach ($tab['items'] as [$icon, $name, $desc]) : ?>
                    <li class="rpos-module">
                      <span class="rpos-module__icon"><i class="fa-light <?php echo $icon; ?>"></i></span>
                      <div><strong><?php echo $name; ?></strong><span><?php echo $desc; ?></span></div>
                    </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ===== Beyond the counter: Finance & HR ===== -->
      <section class="rpos-beyond">
        <div class="container">
          <div class="rpos-section-head">
            <span class="rpos-eyebrow">Beyond the counter</span>
            <h2 class="rpos-section-title">Retail Management, Not Just Billing</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6">
              <div class="rpos-beyond__card">
                <span class="rpos-beyond__icon"><i class="fa-light fa-file-invoice-dollar"></i></span>
                <h3>Financial Management</h3>
                <p>Connect retail transactions with relevant financial information to improve visibility across business operations. Reduce dependence on isolated POS and accounting data and give management a more complete operational view.</p>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="rpos-beyond__card">
                <span class="rpos-beyond__icon"><i class="fa-light fa-users"></i></span>
                <h3>HR & Employee Management</h3>
                <p>Centralize employee and workforce information inside the wider POS ERP environment, extending the platform beyond sales and inventory into everyday retail business management.</p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Why Retail POS ERP ===== -->
      <section class="rpos-why">
        <div class="container">
          <div class="rpos-section-head">
            <span class="rpos-eyebrow">Why XodoSoft Retail POS ERP</span>
            <h2 class="rpos-section-title">Ten Reasons Retailers Choose It</h2>
          </div>
          <div class="rpos-why__grid">
            <?php foreach ($benefits as $n => [$icon, $title, $text]) : ?>
            <div class="rpos-why__item" data-rpos-reveal>
              <span class="rpos-why__num"><?php echo str_pad($n + 1, 2, '0', STR_PAD_LEFT); ?></span>
              <i class="fa-light <?php echo $icon; ?>"></i>
              <h3><?php echo $title; ?></h3>
              <p><?php echo $text; ?></p>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ===== Call to action ===== -->
      <section class="rpos-cta">
        <div class="container">
          <div class="rpos-cta__box" style="background-image: url('<?php echo $img; ?>cta.jpg');">
            <div class="rpos-cta__content">
              <h2>Connect Every Branch. Control Every Transaction.</h2>
              <p>Bring stores, sales, inventory, promotions, finance and employees together through one connected Retail POS ERP platform.</p>
              <div class="rpos-hero__actions">
                <a href="<?php echo htmlspecialchars($demoLink); ?>" class="theme-btn-one">Book a Retail POS ERP Demo <i class="fa-light fa-arrow-up-right"></i></a>
                <a href="textile-erp.php" class="rpos-btn-ghost">See Textile ERP <i class="fa-light fa-arrow-right"></i></a>
              </div>
            </div>
          </div>
        </div>
      </section>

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
<script src="js/product-retail-pos.js"></script>
</body>
</html>
