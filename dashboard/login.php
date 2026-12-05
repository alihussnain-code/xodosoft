<?php
require __DIR__ . '/includes/init.php';

if (current_admin()) {
  redirect('index.php');
}

$errors = [];
$email = '';

if (is_post()) {
  verify_csrf();

  $v = new Validator($_POST);
  $email = $v->email('email');
  $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
  if ($password === '') {
    $v->addError('password', 'Password is required.');
  } elseif (strlen($password) > 200) {
    $v->addError('password', 'Password is too long.');
  }
  $errors = $v->errors();

  if (!$errors) {
    try {
      $ip = client_ip();
      $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND attempted_at > (NOW() - INTERVAL :m MINUTE)');
      $stmt->bindValue(':ip', $ip);
      $stmt->bindValue(':m', LOGIN_LOCK_MINUTES, PDO::PARAM_INT);
      $stmt->execute();

      if ((int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS) {
        $errors['form'] = 'Too many failed attempts. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.';
      } else {
        $stmt = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
          if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE admins SET password_hash = :h WHERE id = :id')
              ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $admin['id']]);
          }
          db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $admin['id']]);
          db()->prepare('DELETE FROM login_attempts WHERE ip_address = :ip')->execute([':ip' => $ip]);
          login_admin($admin);
          flash('success', 'Welcome back!');
          redirect('index.php');
        }

        // Same message for unknown email and wrong password (does not reveal which admins exist)
        db()->prepare('INSERT INTO login_attempts (ip_address, email) VALUES (:ip, :email)')->execute([':ip' => $ip, ':email' => $email]);
        $errors['form'] = 'Invalid email or password.';
      }
    } catch (PDOException $e) {
      error_log('[xodosoft] login: ' . $e->getMessage());
      $errors['form'] = 'Login is temporarily unavailable. Please check the database connection.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Log in | XodoSoft Admin</title>
  <link rel="icon" href="../images/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="dash-login">
  <main class="dash-login__card">
    <img src="../images/logo.svg" alt="XodoSoft" class="dash-login__logo" width="220" height="146">

    <?php foreach (take_flashes() as $flash) : ?>
    <div class="alert alert-<?php echo e($flash['type']); ?> py-2 small" role="alert"><?php echo e($flash['message']); ?></div>
    <?php endforeach; ?>
    <?php if (isset($errors['form'])) : ?>
    <div class="alert alert-danger py-2 small" role="alert"><?php echo e($errors['form']); ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" class="needs-validation" novalidate>
      <?php echo csrf_field(); ?>
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control<?php echo invalid_class($errors, 'email'); ?>" id="email" name="email"
          value="<?php echo e($email); ?>" required maxlength="190" autocomplete="username" autofocus>
        <div class="invalid-feedback"><?php echo e($errors['email'] ?? 'Please enter a valid email address.'); ?></div>
      </div>
      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control<?php echo invalid_class($errors, 'password'); ?>" id="password" name="password"
          required maxlength="200" autocomplete="current-password">
        <div class="invalid-feedback"><?php echo e($errors['password'] ?? 'Password is required.'); ?></div>
      </div>
      <button type="submit" class="btn btn-primary w-100">Log in</button>
    </form>
  </main>

  <script src="assets/js/dashboard.js"></script>
</body>
</html>
