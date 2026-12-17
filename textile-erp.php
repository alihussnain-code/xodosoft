<?php
$demoLink = 'contact.php?subject=' . rawurlencode('Demo request: Textile ERP');
$img = 'images/products/textile-erp/';

$stages = [
  ['fa-file-invoice-dollar', 'Sales Order to Production', 'Connect confirmed sales orders directly with production requirements and execution, so every order starts production with the right information.', 'stage-sales-order.jpg'],
  ['fa-calendar-check', 'Production Planning', 'Plan production around order requirements, priorities and available operational capacity.', 'stage-planning.jpg'],
  ['fa-gears', 'Production Execution', 'Manage and monitor production across defined manufacturing stages through structured digital workflows.', 'stage-execution.jpg'],
  ['fa-diagram-project', 'Work-in-Progress Visibility', 'Track order movement and status across production stages and spot pending activity sooner.', 'stage-wip.jpg'],
  ['fa-clipboard-check', 'Quality Control', 'Build quality checks into production to strengthen control and traceability.', 'stage-quality.jpg'],
  ['fa-truck-fast', 'Packing & Final Dispatch', 'Connect finished production with packing and dispatch, with visibility right up to order completion.', 'stage-dispatch.jpg'],
];

$connected = [
  ['fa-warehouse', 'Inventory & Stores', 'Raw materials, work in process, finished goods, receipts, issues, transfers and stock movements in one place.', 'wide'],
  ['fa-truck', 'Procurement & Materials', 'Material requirements connected with purchasing, suppliers and inventory.', ''],
  ['fa-chart-pie', 'Costing & Finance', 'Production costs, expenses and overall business performance together.', ''],
  ['fa-clipboard-check', 'Quality Management', 'Quality checkpoints and records inside connected workflows.', ''],
  ['fa-file-invoice-dollar', 'Sales & Orders', 'Customer and order information linked to downstream production.', ''],
  ['fa-users', 'HR & Employees', 'Workforce information managed inside the wider ERP.', ''],
  ['fa-chart-line', 'Dashboards & Reporting', 'Centralized operational information, production visibility and business reporting for faster decisions.', 'wide'],
];

$segments = [
  ['Apparel & Garment Manufacturing', 'Connect orders, materials, production, inventory, costing and dispatch in one operational system.', 'segment-apparel.jpg'],
  ['Towel Manufacturing', 'Manage production, material requirements, inventory, quality, costing and dispatch in a connected ERP.', 'segment-towel.jpg'],
  ['Textile Manufacturing', 'Digitize manufacturing operations and connect production with the wider business.', 'segment-textile.jpg'],
  ['Textile Retail Operations', 'Support businesses that combine textile operations with retail, inventory and commercial processes.', 'segment-retail.jpg'],
];

$configurable = ['Production stages and workflows', 'Approval structures', 'Business rules', 'User roles and access', 'Operational controls', 'Reports and dashboards', 'Business-specific requirements'];

$why = [
  ['Production-First', 'Production is the central operating layer, from sales order to final dispatch.'],
  ['Designed for Local Requirements', 'Built around the practical needs of local textile businesses.'],
  ['Industry-Focused', 'Designed for apparel, towel and textile operations, not generic business use.'],
  ['Fully Customizable', 'Adapt workflows, reports, controls and functions to your operating model.'],
  ['Cloud-Based', 'Centralize information in a connected online environment.'],
  ['Mobile Responsive', 'Access relevant information on supported desktop, tablet and mobile devices.'],
  ['Connected Operations', 'Production, inventory, procurement, finance, HR and reporting together.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>XodoSoft | Textile ERP</title>
  <meta name="description" content="XodoSoft Textile ERP: a cloud-based, customizable ERP for apparel, towel and textile businesses, from sales order to final dispatch." />
  <!-- Stylesheets -->
  <link href="css/bootstrap.min.css" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/theme.css" rel="stylesheet" />
  <link href="css/custom.css" rel="stylesheet" />
  <link href="css/product-textile-erp.css" rel="stylesheet" />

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
      <section class="tex-hero">
        <div class="tex-hero__grid" aria-hidden="true"></div>
        <div class="container">
          <div class="tex-hero__intro">
            <span class="tex-badge"><span class="tex-badge__dot"></span> Textile ERP &middot; Cloud-based &amp; fully customizable</span>
            <h1 class="tex-hero__title">From Sales Order to Final Dispatch.<br><span>One Connected Production System.</span></h1>
            <p class="tex-hero__text">XodoSoft Textile ERP is a cloud-based, fully customizable ERP platform designed around the real operational needs of apparel, towel and textile businesses.</p>
            <div class="tex-actions">
              <a href="<?php echo htmlspecialchars($demoLink); ?>" class="theme-btn-one">Request a Demo <i class="fa-light fa-arrow-up-right"></i></a>
              <a href="#tex-lifecycle" class="tex-btn-outline" data-tex-scroll>See the Production Flow <i class="fa-light fa-arrow-down"></i></a>
            </div>
          </div>
          <div class="tex-hero__media">
            <img src="<?php echo $img; ?>hero.jpg" alt="Weaving machines and workers on a textile factory floor" width="1600" height="820">
            <div class="tex-hero__stat"><strong>6</strong><span>connected production stages</span></div>
          </div>
        </div>
      </section>

      <!-- ===== Production lifecycle stepper ===== -->
      <section class="tex-lifecycle" id="tex-lifecycle">
        <div class="container">
          <div class="tex-head">
            <span class="tex-kicker">Production Management</span>
            <h2 class="tex-title">Digitize the Complete Production Lifecycle</h2>
            <p class="tex-lead">Built around the production process, not adapted from a generic accounting system. Follow every order from receipt to dispatch with connected workflows and clear status.</p>
          </div>

          <div class="tex-stepper" data-tex-stepper>
            <div class="tex-stepper__progress" aria-hidden="true"><span data-tex-progress></span></div>
            <div class="tex-stepper__steps" role="tablist" aria-label="Production stages">
              <?php foreach ($stages as $i => [$icon, $name]) : ?>
              <button type="button" class="tex-step<?php echo $i === 0 ? ' is-active' : ''; ?>" role="tab" id="tex-step-<?php echo $i; ?>"
                aria-controls="tex-stage-<?php echo $i; ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" tabindex="<?php echo $i === 0 ? '0' : '-1'; ?>">
                <span class="tex-step__num"><?php echo $i + 1; ?></span>
                <span class="tex-step__label"><?php echo $name; ?></span>
              </button>
              <?php endforeach; ?>
            </div>
            <div class="tex-stepper__stages">
              <?php foreach ($stages as $i => [$icon, $name, $text, $image]) : ?>
              <div class="tex-stage<?php echo $i === 0 ? ' is-active' : ''; ?>" role="tabpanel" id="tex-stage-<?php echo $i; ?>" aria-labelledby="tex-step-<?php echo $i; ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
                <div class="tex-stage__text">
                  <span class="tex-stage__icon"><i class="fa-light <?php echo $icon; ?>"></i></span>
                  <span class="tex-stage__count">Stage <?php echo $i + 1; ?> of <?php echo count($stages); ?></span>
                  <h3><?php echo $name; ?></h3>
                  <p><?php echo $text; ?></p>
                </div>
                <div class="tex-stage__media"><img src="<?php echo $img . $image; ?>" alt="<?php echo htmlspecialchars($name); ?>" loading="lazy" width="1000" height="750"></div>
              </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="tex-stepper__pause" data-tex-pause aria-pressed="false"><i class="fa-solid fa-pause"></i> <span>Pause</span></button>
          </div>
        </div>
      </section>

      <!-- ===== Connected operations (bento) ===== -->
      <section class="tex-connected">
        <div class="container">
          <div class="row g-4 align-items-end mb-5">
            <div class="col-lg-7">
              <span class="tex-kicker">Connected Business Operations</span>
              <h2 class="tex-title text-start">Production Performs Best When the Whole Business Shares the Same Information</h2>
            </div>
            <div class="col-lg-5">
              <p class="tex-lead text-start mb-0">Production connects with inventory, procurement, finance, workforce processes and management reporting in one ERP environment.</p>
            </div>
          </div>
          <div class="tex-bento">
            <div class="tex-bento__image"><img src="<?php echo $img; ?>connected.jpg" alt="Colourful thread spools on an industrial rack" loading="lazy" width="900" height="900"></div>
            <?php foreach ($connected as [$icon, $name, $text, $size]) : ?>
            <div class="tex-bento__card<?php echo $size === 'wide' ? ' tex-bento__card--wide' : ''; ?>" data-tex-reveal>
              <i class="fa-light <?php echo $icon; ?>"></i>
              <h3><?php echo $name; ?></h3>
              <p><?php echo $text; ?></p>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ===== Built around the local market ===== -->
      <section class="tex-local">
        <div class="container">
          <div class="row g-5 align-items-center">
            <div class="col-lg-6">
              <div class="tex-local__media">
                <img src="<?php echo $img; ?>local-market.jpg" alt="Garment workshop with sewing stations" loading="lazy" width="1000" height="800">
              </div>
            </div>
            <div class="col-lg-6">
              <span class="tex-kicker">Designed for Textile Operations</span>
              <h2 class="tex-title text-start">Built Around the Local Market</h2>
              <p class="tex-body">Textile businesses often run production processes, approval structures and reporting requirements that standard international ERP systems need heavy configuration to support.</p>
              <p class="tex-body">XodoSoft Textile ERP was developed around local operational requirements and is configured to match how each textile business works: a flexible platform that adapts to your production workflows, business rules, reporting and management controls instead of forcing a fixed software model.</p>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Segments ===== -->
      <section class="tex-segments">
        <div class="container">
          <div class="tex-head">
            <span class="tex-kicker">Built for Multiple Textile Segments</span>
            <h2 class="tex-title">One Platform, Four Kinds of Textile Business</h2>
          </div>
          <div class="row g-4">
            <?php foreach ($segments as [$name, $text, $image]) : ?>
            <div class="col-md-6 col-xl-3">
              <article class="tex-segment" data-tex-reveal>
                <img src="<?php echo $img . $image; ?>" alt="<?php echo htmlspecialchars($name); ?>" loading="lazy" width="800" height="600">
                <div class="tex-segment__body">
                  <h3><?php echo $name; ?></h3>
                  <p><?php echo $text; ?></p>
                </div>
              </article>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ===== Cloud + configurable ===== -->
      <section class="tex-flex">
        <div class="container">
          <div class="row g-4">
            <div class="col-lg-6">
              <div class="tex-panel">
                <span class="tex-kicker">Cloud-Based &amp; Mobile Responsive</span>
                <h2 class="tex-panel__title">Your Factory, on Any Screen</h2>
                <p class="tex-body">Authorized users can reach relevant business information on supported desktop, tablet and mobile devices, giving management visibility without relying on office-only systems, manual reports or spreadsheets.</p>
                <img src="<?php echo $img; ?>cloud-mobile.jpg" alt="Business software open on a laptop" loading="lazy" width="1000" height="750">
              </div>
            </div>
            <div class="col-lg-6">
              <div class="tex-panel tex-panel--accent">
                <span class="tex-kicker">Flexible by Design</span>
                <h2 class="tex-panel__title">Configurable Around Your Business</h2>
                <p class="tex-body">Every textile operation is different. The platform can be customized around:</p>
                <ul class="tex-checklist">
                  <?php foreach ($configurable as $item) : ?>
                  <li><i class="fa-solid fa-check"></i> <?php echo $item; ?></li>
                  <?php endforeach; ?>
                </ul>
                <p class="tex-body mb-0">So the platform keeps evolving as your processes and organization change.</p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Why Textile ERP ===== -->
      <section class="tex-why">
        <div class="container">
          <div class="row g-5">
            <div class="col-lg-4">
              <div class="tex-why__intro">
                <span class="tex-kicker">Why XodoSoft Textile ERP</span>
                <h2 class="tex-title text-start">Seven Reasons Textile Teams Switch</h2>
                <a href="<?php echo htmlspecialchars($demoLink); ?>" class="theme-btn-one mt-3">Talk to Our Team <i class="fa-light fa-arrow-up-right"></i></a>
              </div>
            </div>
            <div class="col-lg-8">
              <ol class="tex-why__list">
                <?php foreach ($why as [$title, $text]) : ?>
                <li data-tex-reveal>
                  <h3><?php echo $title; ?></h3>
                  <p><?php echo $text; ?></p>
                </li>
                <?php endforeach; ?>
              </ol>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Technology foundation ===== -->
      <section class="tex-tech">
        <div class="container">
          <div class="tex-tech__box">
            <span class="tex-tech__logo"><i class="fa-light fa-code"></i></span>
            <div>
              <span class="tex-kicker">Technology Foundation</span>
              <h2>Built on Microsoft .NET</h2>
              <p>Developed with Microsoft .NET technologies, giving the platform a modern foundation for continued development, business integrations and customization.</p>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== Call to action ===== -->
      <section class="tex-cta" style="background-image: url('<?php echo $img; ?>cta.jpg');">
        <div class="container">
          <div class="tex-cta__content">
            <h2>Ready to Connect Your Production Floor?</h2>
            <p>See how XodoSoft Textile ERP follows every order from sales to final dispatch.</p>
            <div class="tex-actions justify-content-center">
              <a href="<?php echo htmlspecialchars($demoLink); ?>" class="theme-btn-one">Request a Demo <i class="fa-light fa-arrow-up-right"></i></a>
              <a href="retail-pos-erp.php" class="tex-btn-outline">See Retail POS ERP <i class="fa-light fa-arrow-right"></i></a>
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
<script src="js/product-textile-erp.js"></script>
</body>
</html>
