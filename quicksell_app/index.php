<?php
// index.php - landing minimal seguro
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/sanitize.php';

// Mostrar productos (ejemplo)
$pdo = connect_db();
$stmt = $pdo->prepare('SELECT id, name, price, description FROM products ORDER BY id DESC LIMIT 20');
$stmt->execute();
$products = $stmt->fetchAll();
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>QuickSell - Catálogo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <header class="mb-4">
    <h1 class="h3">QuickSell - Catálogo</h1>
  </header>

  <div class="row">
    <?php foreach ($products as $p): ?>
      <div class="col-md-4 mb-3">
        <div class="card h-100">
          <div class="card-body">
            <h5 class="card-title"><?= e($p['name']) ?></h5>
            <p class="card-text"><?= e($p['description']) ?></p>
            <p class="text-muted">Precio: <?= e($p['price']) ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
</body>
</html>
