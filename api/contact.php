<?php
/**
 * POST api/contact.php - saves a contact form submission.
 * Used by the contact page form (source=contact_page) and the home page form (source=home_page).
 */
require __DIR__ . '/bootstrap.php';

$v = new Validator($_POST);
$source  = $v->in('source', 'form', ['contact_page', 'home_page']);
$name    = $v->text('name', 'Name', 2, 100);
$email   = $v->email('email');
$subject = $v->text('subject', 'Subject', 3, 150, $source === 'contact_page');
$phone   = $v->phone('phone', 'Phone', $source === 'home_page');
$message = $v->text('message', 'Message', 10, 5000);

if ($v->fails()) {
  json_response(422, ['ok' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $v->errors()]);
}

try {
  if (too_many_requests('contacts', 5, 10)) {
    json_response(429, ['ok' => false, 'message' => 'You have sent several messages recently. Please try again in a few minutes.']);
  }

  $stmt = db()->prepare('INSERT INTO contacts (name, email, subject, phone, message, source, ip_address)
    VALUES (:name, :email, :subject, :phone, :message, :source, :ip)');
  $stmt->execute([
    ':name'    => $name,
    ':email'   => $email,
    ':subject' => $subject,
    ':phone'   => $phone,
    ':message' => $message,
    ':source'  => $source,
    ':ip'      => client_ip(),
  ]);
} catch (PDOException $e) {
  error_log('[xodosoft] contact: ' . $e->getMessage());
  $msg = is_constraint_error($e) ? 'Some details were not accepted. Please check the form and try again.' : 'Sorry, your message could not be sent right now. Please try again later.';
  json_response(500, ['ok' => false, 'message' => $msg]);
}

json_response(200, ['ok' => true, 'message' => 'Thank you! Your message has been sent. We will get back to you soon.']);
