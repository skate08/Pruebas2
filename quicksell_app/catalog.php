<?php
// catalog.php - ejemplo de listado con búsqueda segura
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/sanitize.php';

$pdo = connect_db();
$q = get_get('q', '');
if ($q !== '') {
    $stmt = $pdo->prepare('SELECT id, name, price FROM products WHERE name LIKE :q LIMIT 50');
    $stmt->execute([':q' => "%$q%"]);
} else {
    $stmt = $pdo->prepare('SELECT id, name, price FROM products LIMIT 50');
    $stmt->execute();
}
$rows = $stmt->fetchAll();
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Buscar productos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
  <h1>Buscar productos</h1>
  <form class="mb-3" method="get" action="catalog.php">
    <div class="input-group">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar...">
      <button class="btn btn-primary" type="submit">Buscar</button>
    </div>
  </form>

  <ul class="list-group">
    <?php foreach ($rows as $r): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <?= e($r['name']) ?>
        <span class="badge bg-secondary"><?= e($r['price']) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
</body>
</html>
