<?php
require __DIR__ . '/../app/helpers/auth.php';
require_login();

$user = $_SESSION['user'];

$sql = 'SELECT status, COUNT(*) AS total FROM tickets';
$params = [];
if ($user['role'] === 'user') {
    $sql .= ' WHERE created_by = ?';
    $params[] = $user['id'];
}
$sql .= ' GROUP BY status';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = t('dashboard.title');
require __DIR__ . '/../app/views/header.php';
?>
<h4 class="mb-3"><?= te('dashboard.welcome', $user['name']) ?></h4>

<div class="row g-3">
  <?php foreach (STATUS_BADGES as $key => $badge): ?>
    <div class="col-6 col-md-3">
      <a href="tickets.php?status=<?= e($key) ?>" class="text-decoration-none">
        <div class="card shadow-sm text-center">
          <div class="card-body">
            <div class="fs-2 fw-bold"><?= (int) ($counts[$key] ?? 0) ?></div>
            <span class="badge text-bg-<?= e($badge) ?>"><?= te('status.' . $key) ?></span>
          </div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
