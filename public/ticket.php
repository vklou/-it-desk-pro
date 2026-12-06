<?php
require __DIR__ . '/../app/helpers/auth.php';
require_login();

$user    = $_SESSION['user'];
$isStaff = in_array($user['role'], ['technician', 'admin'], true);
$id      = (int) ($_GET['id'] ?? 0);

function log_status(PDO $pdo, int $ticketId, int $userId, string $old, string $new): void {
    $pdo->prepare('INSERT INTO ticket_history (ticket_id, user_id, action, old_status, new_status)
                   VALUES (?, ?, "status", ?, ?)')
        ->execute([$ticketId, $userId, $old, $new]);
}

function log_assign(PDO $pdo, int $ticketId, int $userId, ?int $old, ?int $new): void {
    $pdo->prepare('INSERT INTO ticket_history (ticket_id, user_id, action, old_assignee, new_assignee)
                   VALUES (?, ?, "assign", ?, ?)')
        ->execute([$ticketId, $userId, $old, $new]);
}

function load_ticket(PDO $pdo, int $id) {
    $stmt = $pdo->prepare(
        'SELECT t.*, c.name_en AS category_en, c.name_ar AS category_ar,
                u.full_name AS creator, a.full_name AS assignee
         FROM tickets t
         LEFT JOIN categories c ON c.id = t.category_id
         JOIN users u ON u.id = t.created_by
         LEFT JOIN users a ON a.id = t.assigned_to
         WHERE t.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

$ticket = load_ticket($pdo, $id);

// المستخدم العادي ما يشوف إلا تذاكره (نرجع "غير موجودة" بدل "ممنوع" عشان ما نكشف وجودها)
if (!$ticket || (!$isStaff && (int) $ticket['created_by'] !== (int) $user['id'])) {
    http_response_code(404);
    die(e(t('ticket.not_found')));
}

$staff    = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('technician','admin') ORDER BY full_name")->fetchAll();
$staffIds = array_map('intval', array_column($staff, 'id'));
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'comment') {
        $comment = trim($_POST['comment'] ?? '');
        if ($ticket['status'] === 'closed') {
            $errors[] = t('ticket.err_closed');
        } elseif (mb_strlen($comment) < 1 || mb_strlen($comment) > 2000) {
            $errors[] = t('ticket.err_comment');
        } else {
            $pdo->prepare('INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)')
                ->execute([$id, $user['id'], $comment]);
            header('Location: ticket.php?id=' . $id . '&done=comment');
            exit;
        }

    } elseif ($action === 'status' && $isStaff) {
        $new = $_POST['status'] ?? '';
        if (!isset(STATUS_BADGES[$new])) {
            $errors[] = t('ticket.err_status');
        } else {
            if ($new !== $ticket['status']) {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ?')->execute([$new, $id]);
                    log_status($pdo, $id, (int) $user['id'], $ticket['status'], $new);
                    $pdo->commit();
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    throw $ex;
                }
            }
            header('Location: ticket.php?id=' . $id . '&done=status');
            exit;
        }

    } elseif ($action === 'assign' && $isStaff) {
        $to          = $_POST['assigned_to'] ?? '';
        $newAssignee = $to === '' ? null : (int) $to;
        $oldAssignee = $ticket['assigned_to'] === null ? null : (int) $ticket['assigned_to'];

        if ($newAssignee !== null && !in_array($newAssignee, $staffIds, true)) {
            $errors[] = t('ticket.err_assignee');
        } else {
            if ($newAssignee !== $oldAssignee) {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare('UPDATE tickets SET assigned_to = ? WHERE id = ?')->execute([$newAssignee, $id]);
                    log_assign($pdo, $id, (int) $user['id'], $oldAssignee, $newAssignee);
                    // أول إسناد لتذكرة جديدة ينقلها تلقائياً إلى "قيد المعالجة"
                    if ($newAssignee !== null && $ticket['status'] === 'new') {
                        $pdo->prepare('UPDATE tickets SET status = "in_progress" WHERE id = ?')->execute([$id]);
                        log_status($pdo, $id, (int) $user['id'], 'new', 'in_progress');
                    }
                    $pdo->commit();
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    throw $ex;
                }
            }
            header('Location: ticket.php?id=' . $id . '&done=assign');
            exit;
        }
    }
    // تحديث بيانات التذكرة لعرض الصفحة بعد الأخطاء
    $ticket = load_ticket($pdo, $id);
}

$done = $_GET['done'] ?? '';
if (!in_array($done, ['comment', 'status', 'assign'], true)) {
    $done = '';
}

$stmt = $pdo->prepare(
    'SELECT cm.comment, cm.created_at, u.full_name, u.role
     FROM ticket_comments cm JOIN users u ON u.id = cm.user_id
     WHERE cm.ticket_id = ? ORDER BY cm.id ASC'
);
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT h.*, u.full_name AS actor, o.full_name AS old_name, n.full_name AS new_name
     FROM ticket_history h
     JOIN users u ON u.id = h.user_id
     LEFT JOIN users o ON o.id = h.old_assignee
     LEFT JOIN users n ON n.id = h.new_assignee
     WHERE h.ticket_id = ? ORDER BY h.id DESC'
);
$stmt->execute([$id]);
$history = $stmt->fetchAll();

$pageTitle = t('ticket.view', $id);
require __DIR__ . '/../app/views/header.php';
?>
<a href="tickets.php" class="btn btn-sm btn-outline-secondary mb-3">&larr; <?= te('ticket.back') ?></a>

<?php if ($done): ?>
  <div class="alert alert-success py-2"><?= te('ticket.done_' . $done) ?></div>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger py-2"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= te('ticket.view', $id) ?></div>
        <h4><?= e($ticket['title']) ?></h4>
        <p class="mb-0" style="white-space:pre-wrap"><?= e($ticket['description']) ?></p>
      </div>
    </div>

    <h5 class="mb-3"><?= te('ticket.comments') ?></h5>
    <?php if (!$comments): ?>
      <p class="text-muted"><?= te('ticket.no_comments') ?></p>
    <?php endif; ?>
    <?php foreach ($comments as $cm): ?>
      <div class="card shadow-sm mb-2">
        <div class="card-body py-2">
          <div class="d-flex justify-content-between small text-muted mb-1">
            <span>
              <strong class="text-body"><?= e($cm['full_name']) ?></strong>
              <span class="badge text-bg-light border"><?= te('role.' . $cm['role']) ?></span>
            </span>
            <span><?= e($cm['created_at']) ?></span>
          </div>
          <div style="white-space:pre-wrap"><?= e($cm['comment']) ?></div>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if ($ticket['status'] === 'closed'): ?>
      <div class="alert alert-secondary mt-3"><?= te('ticket.closed_note') ?></div>
    <?php else: ?>
      <form method="post" class="card card-body shadow-sm mt-3">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="comment">
        <label class="form-label"><?= te('ticket.add_comment') ?></label>
        <textarea name="comment" rows="3" maxlength="2000" class="form-control mb-2" required></textarea>
        <div><button class="btn btn-primary btn-sm"><?= te('ticket.post_comment') ?></button></div>
      </form>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm mb-3">
      <div class="card-header"><?= te('ticket.details') ?></div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item d-flex justify-content-between"><span><?= te('col.status') ?></span>
          <span class="badge text-bg-<?= e(STATUS_BADGES[$ticket['status']]) ?>"><?= te('status.' . $ticket['status']) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('col.priority') ?></span>
          <span class="badge text-bg-<?= e(PRIORITY_BADGES[$ticket['priority']]) ?>"><?= te('priority.' . $ticket['priority']) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('col.category') ?></span><span><?= e(lname($ticket, 'category')) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('col.creator') ?></span><span><?= e($ticket['creator']) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('col.assignee') ?></span><span><?= e($ticket['assignee'] ?? t('ticket.unassigned')) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('ticket.created_at') ?></span><span><?= e($ticket['created_at']) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= te('ticket.updated_at') ?></span><span><?= e($ticket['updated_at']) ?></span></li>
      </ul>
    </div>

    <?php if ($isStaff): ?>
    <div class="card shadow-sm mb-3">
      <div class="card-header"><?= te('ticket.manage') ?></div>
      <div class="card-body">
        <form method="post" class="mb-3">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="status">
          <label class="form-label small"><?= te('ticket.change_status') ?></label>
          <div class="input-group">
            <select name="status" class="form-select form-select-sm">
              <?php foreach (STATUS_BADGES as $key => $badge): ?>
                <option value="<?= e($key) ?>" <?= $key === $ticket['status'] ? 'selected' : '' ?>><?= te('status.' . $key) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-primary"><?= te('ticket.update') ?></button>
          </div>
        </form>

        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="assign">
          <label class="form-label small"><?= te('ticket.assign_to') ?></label>
          <div class="input-group">
            <select name="assigned_to" class="form-select form-select-sm">
              <option value=""><?= te('ticket.unassigned') ?></option>
              <?php foreach ($staff as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (string) $s['id'] === (string) $ticket['assigned_to'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-primary"><?= te('ticket.update') ?></button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-header"><?= te('ticket.history') ?></div>
      <ul class="list-group list-group-flush small">
        <?php if (!$history): ?>
          <li class="list-group-item text-muted"><?= te('ticket.no_history') ?></li>
        <?php endif; ?>
        <?php foreach ($history as $h): ?>
          <li class="list-group-item">
            <?php if ($h['action'] === 'status'): ?>
              <?= te('history.status', $h['actor'], t('status.' . $h['old_status']), t('status.' . $h['new_status'])) ?>
            <?php else: ?>
              <?= te('history.assign', $h['actor'], $h['old_name'] ?? t('ticket.unassigned'), $h['new_name'] ?? t('ticket.unassigned')) ?>
            <?php endif; ?>
            <div class="text-muted"><?= e($h['created_at']) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
