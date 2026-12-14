<?php
require 'conexion.php';

$ids = json_decode($_COOKIE['favoritos'] ?? '[]', true);
$ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];

$productos = [];
if ($ids) {
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id IN ($marcadores)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<section class="py-5">
  <div class="container px-4 px-lg-5">
    <h2>Mis favoritos</h2>
    <?php if (!$productos): ?>
      <p>Todavía no tienes productos favoritos.</p>
    <?php else: ?>
      <div class="row">
        <?php foreach ($productos as $p): ?>
          <div class="col-md-3 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <h5><?= htmlspecialchars($p['nombre']) ?></h5>
                <p><?= number_format($p['precio'], 2, ',', '.') ?> €</p>
                <!-- Ajusta este enlace a como se abre la ficha en vuestro proyecto -->
                <a href="index.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-dark">Ver</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>