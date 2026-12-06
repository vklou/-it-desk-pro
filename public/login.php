<?php
require __DIR__ . '/../app/helpers/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        $lang = $_SESSION['lang'] ?? 'en';
        session_regenerate_id(true);
        $_SESSION['lang'] = $lang;
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['full_name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        header('Location: dashboard.php');
        exit;
    }
    $error = t('login.error');
}

$other = is_rtl() ? 'en' : 'ar';
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= te('login.title') ?> - <?= te('app.name') ?></title>
  <?= bootstrap_css() ?>
</head>
<body class="bg-light">
  <div class="container" style="max-width:420px; margin-top:12vh">
    <div class="text-end mb-2">
      <a href="<?= e(lang_switch_url($other)) ?>" class="btn btn-sm btn-outline-secondary"><?= te('lang.switch') ?></a>
    </div>
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="text-center mb-4"><?= te('app.name') ?></h4>
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label"><?= te('login.email') ?></label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= te('login.password') ?></label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100"><?= te('login.submit') ?></button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
