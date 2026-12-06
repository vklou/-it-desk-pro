<?php $u = $_SESSION['user']; $other = is_rtl() ? 'en' : 'ar'; ?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? t('app.name')) ?> - <?= te('app.name') ?></title>
  <?= bootstrap_css() ?>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand navbar-dark bg-primary px-3">
  <a class="navbar-brand" href="dashboard.php"><?= te('app.name') ?></a>
  <ul class="navbar-nav ms-3">
    <li class="nav-item"><a class="nav-link" href="dashboard.php"><?= te('nav.dashboard') ?></a></li>
    <li class="nav-item"><a class="nav-link" href="tickets.php"><?= te('nav.tickets') ?></a></li>
    <li class="nav-item"><a class="nav-link" href="ticket_new.php"><?= te('nav.new_ticket') ?></a></li>
    <?php if ($u["role"] === "admin"): ?>
    <li class="nav-item"><a class="nav-link" href="users.php"><?= te("nav.users") ?></a></li>
    <?php endif; ?>
  </ul>
  <div class="text-white ms-auto">
    <?= e($u['name']) ?> (<?= te('role.' . $u['role']) ?>)
    <a href="<?= e(lang_switch_url($other)) ?>" class="btn btn-sm btn-outline-light ms-2"><?= te('lang.switch') ?></a>
    <a href="logout.php" class="btn btn-sm btn-light ms-2"><?= te('nav.logout') ?></a>
  </div>
</nav>
<div class="container mt-4">
