-- =========================================================
-- XodoSoft website + dashboard database
-- Import into an existing database named `xodosoft`
-- (phpMyAdmin > xodosoft > Import, or: mysql -u root xodosoft < database/xodosoft.sql)
-- Re-running this file drops and recreates every table, including all data.
-- =========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS blog_tag;
DROP TABLE IF EXISTS blogs;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS contacts;
DROP TABLE IF EXISTS subscribers;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Admins (dashboard users). Passwords are bcrypt hashes only.
-- ---------------------------------------------------------
CREATE TABLE admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email),
  CONSTRAINT chk_admins_email CHECK (email LIKE '%_@_%._%'),
  CONSTRAINT chk_admins_hash CHECK (CHAR_LENGTH(password_hash) >= 55)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed login tracking (brute-force protection)
CREATE TABLE login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address   VARCHAR(45) NOT NULL,
  email        VARCHAR(190) NOT NULL DEFAULT '',
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Blog: categories, tags, posts
-- ---------------------------------------------------------
CREATE TABLE categories (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(60) NOT NULL,
  slug       VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  UNIQUE KEY uq_categories_slug (slug),
  CONSTRAINT chk_categories_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
  CONSTRAINT chk_categories_slug CHECK (slug REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(40) NOT NULL,
  slug       VARCHAR(60) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tags_name (name),
  UNIQUE KEY uq_tags_slug (slug),
  CONSTRAINT chk_tags_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
  CONSTRAINT chk_tags_slug CHECK (slug REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blogs (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id  INT UNSIGNED NOT NULL,
  title        VARCHAR(200) NOT NULL,
  slug         VARCHAR(220) NOT NULL,
  excerpt      VARCHAR(300) NOT NULL,
  content      MEDIUMTEXT NOT NULL,
  image        VARCHAR(255) NOT NULL,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blogs_slug (slug),
  KEY idx_blogs_listing (status, published_at),
  KEY idx_blogs_category (category_id),
  CONSTRAINT fk_blogs_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_blogs_title CHECK (CHAR_LENGTH(TRIM(title)) >= 5),
  CONSTRAINT chk_blogs_slug CHECK (slug REGEXP '^[a-z0-9]+(-[a-z0-9]+)*$'),
  CONSTRAINT chk_blogs_excerpt CHECK (CHAR_LENGTH(TRIM(excerpt)) >= 20),
  CONSTRAINT chk_blogs_content CHECK (CHAR_LENGTH(TRIM(content)) >= 50),
  CONSTRAINT chk_blogs_image CHECK (CHAR_LENGTH(image) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blog_tag (
  blog_id INT UNSIGNED NOT NULL,
  tag_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (blog_id, tag_id),
  KEY idx_blog_tag_tag (tag_id),
  CONSTRAINT fk_blog_tag_blog FOREIGN KEY (blog_id) REFERENCES blogs (id) ON DELETE CASCADE,
  CONSTRAINT fk_blog_tag_tag FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Reviews (home page testimonials)
-- ---------------------------------------------------------
CREATE TABLE reviews (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  designation VARCHAR(100) NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  review_text VARCHAR(1000) NOT NULL,
  photo       VARCHAR(255) NOT NULL,
  is_visible  TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reviews_visible (is_visible, created_at),
  CONSTRAINT chk_reviews_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
  CONSTRAINT chk_reviews_designation CHECK (CHAR_LENGTH(TRIM(designation)) >= 2),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT chk_reviews_text CHECK (CHAR_LENGTH(TRIM(review_text)) >= 20),
  CONSTRAINT chk_reviews_visible CHECK (is_visible IN (0, 1)),
  CONSTRAINT chk_reviews_photo CHECK (CHAR_LENGTH(photo) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Contact form submissions (contact page + home page form)
-- ---------------------------------------------------------
CREATE TABLE contacts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(150) NULL,
  phone      VARCHAR(30) NULL,
  message    TEXT NOT NULL,
  source     ENUM('contact_page','home_page') NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contacts_read (is_read, created_at),
  KEY idx_contacts_ip_time (ip_address, created_at),
  CONSTRAINT chk_contacts_name CHECK (CHAR_LENGTH(TRIM(name)) >= 2),
  CONSTRAINT chk_contacts_email CHECK (email LIKE '%_@_%._%'),
  CONSTRAINT chk_contacts_message CHECK (CHAR_LENGTH(TRIM(message)) >= 10 AND CHAR_LENGTH(message) <= 5000),
  CONSTRAINT chk_contacts_read CHECK (is_read IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Newsletter subscribers (footer form)
-- ---------------------------------------------------------
CREATE TABLE subscribers (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscribers_email (email),
  CONSTRAINT chk_subscribers_email CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =========================================================
-- Seed data
-- =========================================================

INSERT INTO admins (email, password_hash) VALUES
('contact@xodosoft.com',      '$2y$10$CT5IZp9hcUaT8f5s8hTTWu2dbXjmDp6MH8bLFiQcxCaWWcae6qQZ6'),
('alimurtaza32721@gmail.com', '$2y$10$cMjDVpNv3jJU33Cg7LLFveqR4aj.St.SvjWto3u940b6SNmiAaNSq');

INSERT INTO categories (id, name, slug) VALUES
(1, 'Software Development', 'software-development'),
(2, 'Business Automation',  'business-automation'),
(3, 'Digital Commerce',     'digital-commerce'),
(4, 'Technology Insights',  'technology-insights');

INSERT INTO tags (id, name, slug) VALUES
(1,  'ERP',             'erp'),
(2,  'POS',             'pos'),
(3,  'Automation',      'automation'),
(4,  'Cloud',           'cloud'),
(5,  'APIs',            'apis'),
(6,  'E-commerce',      'e-commerce'),
(7,  'Shopify',         'shopify'),
(8,  'UI/UX',           'ui-ux'),
(9,  'Mobile Apps',     'mobile-apps'),
(10, 'Digital Strategy','digital-strategy');

INSERT INTO blogs (id, category_id, title, slug, excerpt, content, image, status, published_at) VALUES
(1, 1, 'Why Custom Software Beats Off-the-Shelf Tools for Growing Businesses',
 'why-custom-software-beats-off-the-shelf-tools',
 'Off-the-shelf tools are quick to start with, but growing businesses soon hit their limits. Here is when custom software becomes the smarter investment.',
 '<p>Ready-made software is a great way to get started. It is affordable, fast to set up and covers the basics. But as a business grows, its processes become more specific, and generic tools start to get in the way.</p><h3>Signs you have outgrown your tools</h3><ul><li>Your team keeps exporting data to spreadsheets to finish their work.</li><li>Different systems hold different versions of the same information.</li><li>You pay for features you never use, but still miss the ones you need.</li></ul><h3>What custom software changes</h3><p>Custom software is designed around the way your business actually works. Instead of adapting your processes to a product, the product adapts to you. That means fewer workarounds, cleaner data and reporting that answers the questions management really asks.</p><p>The key is to start with a clear understanding of your requirements, then build in phases so you see value early and can adjust as you learn.</p>',
 'seed-blog-1.jpg', 'published', '2026-11-28 10:00:00'),

(2, 2, 'Five Business Processes You Should Automate First',
 'five-business-processes-to-automate-first',
 'Not every process is worth automating on day one. These five deliver quick wins, fewer errors and more time for work that matters.',
 '<p>Automation works best when it starts small and targets repetitive, rule-based work. Here are five processes that usually deliver the fastest return.</p><h3>1. Approvals</h3><p>Purchase requests, leave applications and expense claims often wait in inboxes for days. Digital approval chains route each request to the right person and show its status at every step.</p><h3>2. Data entry between systems</h3><p>If your team copies the same information from one system into another, an integration can do it instantly and without typos.</p><h3>3. Notifications and reminders</h3><p>Automatic alerts for low stock, overdue invoices or pending tasks keep everyone informed without manual follow-up.</p><h3>4. Reporting</h3><p>Scheduled reports built from live data replace hours of spreadsheet work every week.</p><h3>5. Customer requests</h3><p>Online forms that feed straight into your workflow make sure no request gets lost.</p>',
 'seed-blog-2.jpg', 'published', '2026-11-20 09:30:00'),

(3, 3, 'Building an Online Store That Works Beyond Checkout',
 'building-an-online-store-that-works-beyond-checkout',
 'A beautiful storefront is only half the job. Learn how connecting your store with inventory and orders creates a smoother experience for everyone.',
 '<p>Customers judge an online store by how easy it is to find a product and pay for it. But behind every order there is stock to update, a package to prepare and payments to reconcile.</p><h3>Connect the storefront to operations</h3><p>When your e-commerce platform talks directly to your inventory and order management, stock levels stay accurate and orders move to fulfilment without manual steps.</p><h3>Choose the right platform</h3><p>Platforms like Shopify are excellent for many businesses, while others need a custom store built around unique products or pricing. The right choice depends on your catalogue, your customers and the systems you already use.</p><blockquote>The best online stores feel simple to customers because the complexity is handled behind the scenes.</blockquote>',
 'seed-blog-3.jpg', 'published', '2026-11-12 14:15:00'),

(4, 1, 'Web App or Mobile App: Which One Does Your Business Need?',
 'web-app-or-mobile-app-which-one-do-you-need',
 'Choosing between a web application and a mobile app depends on your users, their context and your goals. Here is a simple way to decide.',
 '<p>It is one of the most common questions we hear. The honest answer is that it depends on who will use the application and where.</p><h3>Choose a web application when</h3><ul><li>Users mostly work at a desk or switch between devices.</li><li>You need to reach users quickly without app store approval.</li><li>The application is data-heavy, such as dashboards and management portals.</li></ul><h3>Choose a mobile app when</h3><ul><li>Users are on the move, such as field staff or delivery teams.</li><li>You need device features like the camera, GPS or offline access.</li><li>Regular, quick interactions matter more than long sessions.</li></ul><p>Many businesses start with a responsive web application and add a mobile app later, once usage patterns are clear.</p>',
 'seed-blog-4.jpg', 'published', '2026-11-03 11:00:00'),

(5, 4, 'How APIs Connect Your Business Systems',
 'how-apis-connect-your-business-systems',
 'APIs are the bridges that let your applications share data. A plain-language look at what they are and why they matter for your business.',
 '<p>Most businesses run several applications: accounting, inventory, a website, maybe a CRM. Each one holds valuable information, but they rarely share it on their own.</p><h3>What an API does</h3><p>An API (Application Programming Interface) is a structured way for two applications to exchange data. When your online store tells your inventory system that an item was sold, an API is usually doing the work.</p><h3>Why it matters</h3><ul><li>No more duplicate data entry.</li><li>Reports built from complete, up-to-date information.</li><li>Faster processes because systems update each other instantly.</li></ul><p>A good integration is designed with security, reliability and future changes in mind, so it keeps working as your systems evolve.</p>',
 'seed-blog-5.jpg', 'published', '2026-10-22 16:45:00'),

(6, 1, 'What a Modern Textile ERP Should Do for Your Factory',
 'what-a-modern-textile-erp-should-do',
 'Textile manufacturing has unique challenges, from yarn to finished goods. See which ERP features make the biggest difference on the factory floor.',
 '<p>Generic ERP systems often struggle with the realities of textile production: multiple production stages, changing orders and detailed costing.</p><h3>Features that matter most</h3><ul><li><strong>Production tracking</strong> from raw material to finished goods.</li><li><strong>Inventory by stage</strong> so you always know what is in process.</li><li><strong>Order and costing control</strong> to protect margins on every order.</li><li><strong>Reporting</strong> that gives management a clear view of performance.</li></ul><p>An ERP built for the textile industry reduces paperwork, improves visibility and helps teams make faster decisions with reliable data.</p>',
 'seed-blog-6.jpg', 'published', '2026-10-10 10:30:00'),

(7, 3, 'Choosing a POS System for Your Retail Store',
 'choosing-a-pos-system-for-your-retail-store',
 'A point-of-sale system does much more than ring up sales. Here is what to look for when choosing one for your retail business.',
 '<p>Your POS is used hundreds of times a day, so speed and reliability come first. But the real value is in what happens after the sale.</p><h3>What to look for</h3><ul><li>Fast checkout with barcode scanning and multiple payment methods.</li><li>Real-time stock updates across branches.</li><li>Daily sales and profit reports.</li><li>Customer records and loyalty options.</li><li>Cloud access so owners can check performance from anywhere.</li></ul><p>A cloud-based POS connected to your inventory turns every sale into useful business information.</p>',
 'seed-blog-7.jpg', 'published', '2026-09-26 13:00:00'),

(8, 4, 'Moving Your Business to the Cloud: A Practical Guide',
 'moving-your-business-to-the-cloud',
 'Cloud platforms offer flexibility, security and access from anywhere. Here is a practical approach to making the move without disruption.',
 '<p>Moving to the cloud is less about technology and more about planning. A careful, step-by-step approach keeps your business running while you modernise.</p><h3>Start with an inventory</h3><p>List the applications and data you use today, who uses them and how they connect. This shows what to move first and what depends on what.</p><h3>Move in phases</h3><p>Begin with systems that are low risk and high value. Test each step, train your team and only then move on.</p><h3>Plan for security</h3><p>Access control, backups and monitoring should be part of the plan from the start, not added later.</p>',
 'seed-blog-8.jpg', 'published', '2026-09-12 09:00:00'),

(9, 2, 'Designing User-Friendly Business Software',
 'designing-user-friendly-business-software',
 'Business software does not have to be hard to use. Good UI/UX design helps teams adopt new systems faster and make fewer mistakes.',
 '<p>When software is confusing, people find workarounds, and the system never delivers its full value. Good design prevents that.</p><h3>Design around real tasks</h3><p>Start by understanding what users need to do every day, then make those tasks as quick and clear as possible.</p><h3>Keep it consistent</h3><p>Consistent layouts, labels and actions mean users learn the system once and feel confident everywhere in it.</p><p>This post is saved as a draft, so it is only visible in the dashboard until it is published.</p>',
 'seed-blog-9.jpg', 'draft', '2026-12-01 10:00:00');

INSERT INTO blog_tag (blog_id, tag_id) VALUES
(1, 10), (1, 4),
(2, 3), (2, 1),
(3, 6), (3, 7), (3, 10),
(4, 9), (4, 8),
(5, 5), (5, 4),
(6, 1), (6, 3),
(7, 2), (7, 4), (7, 6),
(8, 4), (8, 10),
(9, 8), (9, 10);

-- Sample reviews (placeholders - replace with real client reviews before going live)
INSERT INTO reviews (name, designation, rating, review_text, photo, is_visible, created_at) VALUES
('Sample Client One',   'Operations Manager', 5, 'XodoSoft built a custom system around our workflow. Our team saves hours every week and the reports finally give us a clear picture of the business.', 'seed-review-1.jpg', 1, '2026-11-25 10:00:00'),
('Sample Client Two',   'Store Owner',        5, 'The POS system is fast and easy for our staff. Stock levels now update automatically across both of our branches.', 'seed-review-2.jpg', 1, '2026-11-18 10:00:00'),
('Sample Client Three', 'Factory Director',   4, 'The textile ERP replaced a lot of paperwork. Production tracking and costing are much more accurate than before.', 'seed-review-3.jpg', 1, '2026-11-05 10:00:00'),
('Sample Client Four',  'E-commerce Lead',    5, 'Our new online store is connected to inventory and orders. Checkout is smoother and we no longer update stock by hand.', 'seed-review-4.jpg', 1, '2026-10-20 10:00:00'),
('Sample Client Five',  'Finance Manager',    5, 'Approvals that used to take days now happen in hours. The automation fits exactly how our departments work together.', 'seed-review-5.jpg', 1, '2026-10-02 10:00:00'),
('Sample Client Six',   'IT Coordinator',     4, 'The integration between our systems removed double data entry. Support from the team has been quick and helpful.', 'seed-review-6.jpg', 0, '2026-09-15 10:00:00');

-- Sample contact submissions (example.com addresses are reserved test domains)
INSERT INTO contacts (name, email, subject, phone, message, source, is_read, ip_address, created_at) VALUES
('Ahmed Raza',      'ahmed.raza@example.com',      'ERP for our factory',          '+92 300 1234567', 'We run a textile unit and want to know more about your ERP. Can we schedule a demo next week?', 'contact_page', 0, '127.0.0.1', '2026-12-04 15:20:00'),
('Sara Khan',       'sara.khan@example.com',       'POS for two branches',         '+92 321 7654321', 'We have two retail stores and need a POS that keeps stock in sync. Please share pricing details.', 'contact_page', 0, '127.0.0.1', '2026-12-04 11:05:00'),
('Bilal Hussain',   'bilal.hussain@example.com',   NULL,                           '+92 333 1112233', 'Interested in automating our approval process for purchase requests. Who should I talk to?', 'home_page', 0, '127.0.0.1', '2026-12-03 17:45:00'),
('Ayesha Malik',    'ayesha.malik@example.com',    'Shopify store setup',          NULL,              'We want to move our online shop to Shopify and connect it with our inventory software.', 'contact_page', 0, '127.0.0.1', '2026-12-03 09:10:00'),
('Usman Tariq',     'usman.tariq@example.com',     'Mobile app idea',              '+92 345 9876543', 'I have an idea for a field staff app with GPS check-ins. Can you help with design and development?', 'contact_page', 1, '127.0.0.1', '2026-12-02 14:30:00'),
('Hina Qureshi',    'hina.qureshi@example.com',    NULL,                           '+92 301 2223344', 'Please call me back about a custom dashboard for our sales team.', 'home_page', 1, '127.0.0.1', '2026-12-01 12:00:00'),
('Omar Farooq',     'omar.farooq@example.com',     'API integration',              NULL,              'Our accounting system and online store do not talk to each other. Can you build an integration?', 'contact_page', 1, '127.0.0.1', '2026-11-30 16:25:00'),
('Fatima Noor',     'fatima.noor@example.com',     'Website redesign',             '+92 322 5556677', 'Our company website is outdated. We would like a modern, responsive redesign.', 'contact_page', 1, '127.0.0.1', '2026-11-29 10:40:00'),
('Hamza Ali',       'hamza.ali@example.com',       NULL,                           '+92 300 9998887', 'Do you offer support and maintenance for systems built by another vendor?', 'home_page', 1, '127.0.0.1', '2026-11-27 18:05:00'),
('Zainab Iqbal',    'zainab.iqbal@example.com',    'Training for staff',           NULL,              'If we buy the Retail POS ERP, do you provide training for our cashiers and managers?', 'contact_page', 1, '127.0.0.1', '2026-11-26 13:15:00'),
('Kamran Sheikh',   'kamran.sheikh@example.com',   'Payment plans',                '+92 311 4445566', 'Do you offer flexible payment plans for larger software projects?', 'contact_page', 1, '127.0.0.1', '2026-11-24 09:50:00'),
('Mariam Aslam',    'mariam.aslam@example.com',    NULL,                           '+92 334 6667788', 'We need an inventory system for our warehouse. What information do you need from us to start?', 'home_page', 1, '127.0.0.1', '2026-11-22 15:35:00'),
('Danish Mehmood',  'danish.mehmood@example.com',  'Restaurant POS',               NULL,              'Looking for a POS system for a restaurant with table management and kitchen orders.', 'contact_page', 1, '127.0.0.1', '2026-11-20 11:20:00'),
('Rabia Javed',     'rabia.javed@example.com',     'Data security question',       '+92 302 1239876', 'How do you protect client data in the cloud systems you build? We have strict compliance needs.', 'contact_page', 1, '127.0.0.1', '2026-11-18 10:00:00'),
('Faisal Rehman',   'faisal.rehman@example.com',   NULL,                           '+92 300 3216549', 'Can we get a quote for a customer portal where clients can track their orders online?', 'home_page', 1, '127.0.0.1', '2026-11-15 17:10:00');

INSERT INTO subscribers (email, ip_address, created_at) VALUES
('news.reader01@example.com', '127.0.0.1', '2026-12-04 08:15:00'),
('news.reader02@example.com', '127.0.0.1', '2026-12-03 19:40:00'),
('news.reader03@example.com', '127.0.0.1', '2026-12-03 10:05:00'),
('news.reader04@example.com', '127.0.0.1', '2026-12-02 16:30:00'),
('news.reader05@example.com', '127.0.0.1', '2026-12-01 12:20:00'),
('news.reader06@example.com', '127.0.0.1', '2026-11-30 09:45:00'),
('news.reader07@example.com', '127.0.0.1', '2026-11-29 21:10:00'),
('news.reader08@example.com', '127.0.0.1', '2026-11-28 14:55:00'),
('news.reader09@example.com', '127.0.0.1', '2026-11-27 11:35:00'),
('news.reader10@example.com', '127.0.0.1', '2026-11-26 18:00:00'),
('news.reader11@example.com', '127.0.0.1', '2026-11-25 07:50:00'),
('news.reader12@example.com', '127.0.0.1', '2026-11-24 13:25:00'),
('news.reader13@example.com', '127.0.0.1', '2026-11-23 16:40:00'),
('news.reader14@example.com', '127.0.0.1', '2026-11-22 10:10:00'),
('news.reader15@example.com', '127.0.0.1', '2026-11-21 20:30:00'),
('news.reader16@example.com', '127.0.0.1', '2026-11-20 09:00:00'),
('news.reader17@example.com', '127.0.0.1', '2026-11-19 15:15:00'),
('news.reader18@example.com', '127.0.0.1', '2026-11-18 12:45:00'),
('news.reader19@example.com', '127.0.0.1', '2026-11-17 17:20:00'),
('news.reader20@example.com', '127.0.0.1', '2026-11-16 08:35:00');
