<?php
require __DIR__ . '/../app/helpers/auth.php';
require_login();

$categories = $pdo->query('SELECT id, name_en, name_ar FROM categories ORDER BY name_en')->fetchAll();
$errors = [];
$title = $description = '';
$categoryId = '';
$priority = 'medium';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId  = $_POST['category_id'] ?? '';
    $priority    = $_POST['priority'] ?? 'medium';

    if (mb_strlen($title) < 3 || mb_strlen($title) > 200) {
        $errors[] = t('ticket.err_title');
    }
    if (mb_strlen($description) < 10) {
        $errors[] = t('ticket.err_desc');
    }
    if (!isset(PRIORITY_BADGES[$priority])) {
        $errors[] = t('ticket.err_priority');
    }
    $validCategories = array_map('intval', array_column($categories, 'id'));
    if (!in_array((int) $categoryId, $validCategories, true)) {
        $errors[] = t('ticket.err_category');
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO tickets (title, description, category_id, priority, created_by)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $description, (int) $categoryId, $priority, $_SESSION['user']['id']]);
        header('Location: tickets.php?created=1');
        exit;
    }
}

$pageTitle = t('ticket.new');
require __DIR__ . '/../app/views/header.php';
?>
<h4 class="mb-3"><?= te('ticket.new') ?></h4>

<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger py-2"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body shadow-sm" style="max-width:700px">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <div class="mb-3">
    <label class="form-label"><?= te('ticket.title') ?></label>
    <input type="text" name="title" class="form-control" maxlength="200" value="<?= e($title) ?>" required>
  </div>

  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label"><?= te('ticket.category') ?></label>
      <select name="category_id" class="form-select" required>
        <option value=""><?= te('ticket.choose') ?></option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $categoryId ? 'selected' : '' ?>>
            <?= e(lname($c)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label"><?= te('ticket.priority') ?></label>
      <select name="priority" class="form-select">
        <?php foreach (PRIORITY_BADGES as $key => $badge): ?>
          <option value="<?= e($key) ?>" <?= $key === $priority ? 'selected' : '' ?>><?= te('priority.' . $key) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="mb-3">
    <label class="form-label"><?= te('ticket.description') ?></label>
    <textarea name="description" rows="5" class="form-control" required><?= e($description) ?></textarea>
  </div>

  <button class="btn btn-primary"><?= te('ticket.submit') ?></button>
</form>
<?php require __DIR__ . '/../app/views/footer.php'; ?>
