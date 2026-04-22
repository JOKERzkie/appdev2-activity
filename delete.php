<?php
session_start();
require 'db.php';
require 'auth.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
}

header("Location: index.php?deleted=1");
exit;
?>
