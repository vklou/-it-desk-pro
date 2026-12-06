<?php
require __DIR__ . '/../app/helpers/auth.php';

$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
