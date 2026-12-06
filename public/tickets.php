<?php
require __DIR__ . '/../app/helpers/auth.php';
require_login();

$user   = $_SESSION['user'];
$where  = [];
$params = [];

if ($user['role'] === 'user') {
    $where[]  = 't.created_by = ?';
    $params[] = $user['id'];
}

$status = $_GET['status'] ?? '';
if (isset(STATUS_BADGES[$status])) {
    $where[]  = 't.status = ?';
    $params[] = $status;
}

$sql = 'SELECT t.id, t.title, t.priority, t.status, t.created_at,
               c.name_en AS category_en, c.name_ar AS category_ar,
               u.full_name AS creator, a.full_name AS assignee
        FROM tickets t
        LEFT JOIN categories c ON c.id = t.category_id
        JOIN users u ON u.id = t.created_by
        LEFT JOIN users a ON a.id = t.assigned_to';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$pageTitle = t('tickets.title');
require __DIR__ . '/../app/views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0"><?= te('tickets.title') ?></h4>
  <a href="ticket_new.php" class="btn btn-primary btn-sm">+ <?= te('nav.new_ticket') ?></a>
</div>

<?php if (isset($_GET['created'])): ?>
  <div class="alert alert-success py-2"><?= te('tickets.created') ?></div>
<?php endif; ?>

<div class="mb-3">
  <a href="tickets.php" class="btn btn-sm <?= $status === '' ? 'btn-dark' : 'btn-outline-dark' ?>"><?= te('tickets.all') ?></a>
  <?php foreach (STATUS_BADGES as $key => $badge): ?>
    <a href="tickets.php?status=<?= e($key) ?>"
       class="btn btn-sm <?= $status === $key ? 'btn-dark' : 'btn-outline-dark' ?>"><?= te('status.' . $key) ?></a>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th><?= te('col.id') ?></th><th><?= te('col.title') ?></th><th><?= te('col.category') ?></th>
          <th><?= te('col.priority') ?></th><th><?= te('col.status') ?></th><th><?= te('col.creator') ?></th>
          <th><?= te('col.assignee') ?></th><th><?= te('col.date') ?></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$tickets): ?>
        <tr><td colspan="8" class="text-center text-muted py-4"><?= te('tickets.none') ?></td></tr>
      <?php endif; ?>
      <?php foreach ($tickets as $t): ?>
        <tr>
          <td><?= (int) $t['id'] ?></td>
          <td><a href="ticket.php?id=<?= (int) $t['id'] ?>" class="text-decoration-none"><?= e($t['title']) ?></a></td>
          <td><?= e(lname($t, 'category')) ?></td>
          <td><span class="badge text-bg-<?= e(PRIORITY_BADGES[$t['priority']]) ?>"><?= te('priority.' . $t['priority']) ?></span></td>
          <td><span class="badge text-bg-<?= e(STATUS_BADGES[$t['status']]) ?>"><?= te('status.' . $t['status']) ?></span></td>
          <td><?= e($t['creator']) ?></td>
          <td><?= e($t['assignee'] ?? '—') ?></td>
          <td><?= e(substr($t['created_at'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
