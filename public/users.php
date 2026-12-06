<?php
require __DIR__ . '/../app/helpers/auth.php';
require_role(['admin']);

const ALLOWED_ROLES = ['user', 'technician', 'admin'];

$departments = $pdo->query('SELECT id, name_en, name_ar FROM departments ORDER BY name_en')->fetchAll();
$deptIds     = array_map('intval', array_column($departments, 'id'));

$errors = [];
$name = $email = '';
$role = 'user';
$deptId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name   = trim($_POST['full_name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $role   = $_POST['role'] ?? 'user';
    $deptId = $_POST['department_id'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = t('users.err_name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = t('users.err_email');
    }
    if (strlen($pass) < 8 || strlen($pass) > 72) {
        $errors[] = t('users.err_password');
    }
    if (!in_array($role, ALLOWED_ROLES, true)) {
        $errors[] = t('users.err_role');
    }
    $deptValue = null;
    if ($deptId !== '') {
        if (!in_array((int) $deptId, $deptIds, true)) {
            $errors[] = t('users.err_department');
        } else {
            $deptValue = (int) $deptId;
        }
    }

    if (!$errors) {
        try {
            $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, department_id)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $deptValue]);
            header('Location: users.php?created=1');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = t('users.err_exists');
            } else {
                throw $ex;
            }
        }
    }
}

$users = $pdo->query(
    'SELECT u.id, u.full_name, u.email, u.role, u.created_at,
            d.name_en AS department_en, d.name_ar AS department_ar
     FROM users u LEFT JOIN departments d ON d.id = u.department_id
     ORDER BY u.id'
)->fetchAll();

$pageTitle = t('users.title');
require __DIR__ . '/../app/views/header.php';
?>
<h4 class="mb-3"><?= te('users.title') ?></h4>

<?php if (isset($_GET['created'])): ?>
  <div class="alert alert-success py-2"><?= te('users.created') ?></div>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger py-2"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <form method="post" class="card card-body shadow-sm">
      <h6 class="mb-3"><?= te('users.add') ?></h6>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="mb-2">
        <label class="form-label small"><?= te('col.name') ?></label>
        <input type="text" name="full_name" class="form-control form-control-sm" maxlength="120" value="<?= e($name) ?>" required>
      </div>
      <div class="mb-2">
        <label class="form-label small"><?= te('col.email') ?></label>
        <input type="email" name="email" class="form-control form-control-sm" maxlength="150" value="<?= e($email) ?>" required>
      </div>
      <div class="mb-2">
        <label class="form-label small"><?= te('users.password') ?></label>
        <input type="password" name="password" class="form-control form-control-sm" required>
      </div>
      <div class="mb-2">
        <label class="form-label small"><?= te('col.role') ?></label>
        <select name="role" class="form-select form-select-sm">
          <?php foreach (ALLOWED_ROLES as $r): ?>
            <option value="<?= e($r) ?>" <?= $r === $role ? 'selected' : '' ?>><?= te('role.' . $r) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label small"><?= te('col.department') ?></label>
        <select name="department_id" class="form-select form-select-sm">
          <option value=""><?= te('users.no_department') ?></option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === (string) $deptId ? 'selected' : '' ?>><?= e(lname($d)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary btn-sm"><?= te('users.add') ?></button>
    </form>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
          <thead class="table-light">
            <tr>
              <th><?= te('col.id') ?></th><th><?= te('col.name') ?></th><th><?= te('col.email') ?></th>
              <th><?= te('col.role') ?></th><th><?= te('col.department') ?></th><th><?= te('col.created') ?></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($users as $row): ?>
            <tr>
              <td><?= (int) $row['id'] ?></td>
              <td><?= e($row['full_name']) ?></td>
              <td><?= e($row['email']) ?></td>
              <td><?= te('role.' . $row['role']) ?></td>
              <td><?= e(lname($row, 'department') ?: '—') ?></td>
              <td><?= e(substr($row['created_at'], 0, 10)) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
