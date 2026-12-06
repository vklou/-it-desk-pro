<?php
require __DIR__ . '/../app/helpers/auth.php';

// يشتغل فقط إذا ما في أي مستخدم
$count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    die('تم إنشاء المستخدمين مسبقاً. احذف هذا الملف.');
}

$name  = 'مدير النظام';
$email = 'admin@example.com';
$pass  = 'Admin@12345';

$stmt = $pdo->prepare(
    'INSERT INTO users (full_name, email, password_hash, role, department_id)
     VALUES (?, ?, ?, "admin", 3)'
);
$stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);

echo "تم إنشاء حساب المدير. البريد: $email — كلمة المرور: $pass<br>احذف هذا الملف الآن.";