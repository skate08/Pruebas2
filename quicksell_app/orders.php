<?php
// orders.php - ejemplo de listado de órdenes (protegido)
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/sanitize.php';

require_admin(); // requiere autenticación y rol admin
$pdo = connect_db();
$stmt = $pdo->prepare('SELECT id, user_id, total, created_at FROM orders ORDER BY created_at DESC LIMIT 100');
$stmt->execute();
$orders = $stmt->fetchAll();
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Órdenes - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
  <h1>Órdenes recientes</h1>
  <table class="table table-striped">
    <thead><tr><th>ID</th><th>Usuario</th><th>Total</th><th>Creado</th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= e($o['id']) ?></td>
          <td><?= e($o['user_id']) ?></td>
          <td><?= e($o['total']) ?></td>
          <td><?= e($o['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
</body>
</html>
