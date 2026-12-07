<?php
$id = (int) $idproducto;

try {
    // Producto con nombre y descripción en el idioma activo (si existen)
    $stmt = $conexion->prepare(
        "SELECT p.*,
                COALESCE(pt.nombre, p.nombre) AS nombre,
                COALESCE(pt.descripcion, p.descripcion) AS descripcion,
                pt.id_producto IS NOT NULL AS traducido
         FROM productos p
         LEFT JOIN productos_traducciones pt
                ON pt.id_producto = p.id AND pt.idioma = ?
         WHERE p.id = ?"
    );
    $stmt->bind_param("si", $lang, $id);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
} catch (mysqli_sql_exception $e) {
    die("Error al consultar productos: " . $e->getMessage());
}

if (!$producto) {
    echo '<div class="container py-5"><p class="lead">'
        . translate('Producto no encontrado.') . '</p></div>';
    return;
}

// Si todavía no estaba traducido en este idioma, se traduce y se guarda ahora
if ($lang !== 'es' && !$producto['traducido']) {
    [$producto['nombre'], $producto['descripcion']] = traducirProducto(
        $conexion,
        (int) $producto['id'],
        $producto['nombre'],
        $producto['descripcion'],
        $lang
    );
}

// Evaluamos si el producto está rebajado (si tiene un valor en precio_rebajado)
$esta_rebajado = !is_null($producto['precio_rebajado']) && $producto['precio_rebajado'] > 0;
// Redondeamos la valoración para pintar las estrellas enteras
$estrellas = round($producto['valoracion']);
?>
<!-- Product section-->
<section class="py-5">
    <div class="container px-4 px-lg-5 my-5">
        <div class="row gx-4 gx-lg-5 align-items-center">
            <div class="col-md-6"><img class="card-img-top mb-5 mb-md-0" src="https://dummyimage.com/600x700/dee2e6/6c757d.jpg" alt="<?= htmlspecialchars((string) $producto['nombre']) ?>" /></div>
            <div class="col-md-6">
                <div class="small mb-1"><?= htmlspecialchars((string) $producto['referencia']) ?></div>
                <h1 class="display-5 fw-bolder"><?= htmlspecialchars((string) $producto['nombre']) ?></h1>
                <div class="fs-5 mb-5">
                    <!-- Product price -->
                    <?php if ($esta_rebajado): ?>
                        <!-- Si está rebajado, muestra el precio original tachado y el de oferta -->
                        <span class="text-decoration-line-through">$<?= number_format($producto['precio'], 2) ?></span>
                        <span>$<?= number_format($producto['precio_rebajado'], 2) ?></span>
                    <?php else: ?>
                        <!-- Si no está rebajado, solo muestra el precio normal -->
                        <span>$<?= number_format($producto['precio'], 2) ?></span>
                    <?php endif; ?>
                </div>
                <p class="lead"><?= htmlspecialchars((string) $producto['descripcion']) ?></p>
                <div class="d-flex">
                    <input class="form-control text-center me-3" id="inputQuantity" type="number" value="1" min="1" style="max-width: 3rem" />
                    <button class="btn btn-outline-dark flex-shrink-0" type="button">
                        <i class="bi-cart-fill me-1"></i>
                        <?= translate('Añadir al carrito') ?>
                    </button>

                    <!-- Favoritos (js/favoritos.js) -->
                    <button class="btn btn-outline-danger flex-shrink-0 ms-2" type="button"
                            data-fav-id="<?= (int) $producto['id'] ?>"
                            onclick="toggleFavorito(<?= (int) $producto['id'] ?>)"
                            aria-label="<?= translate('Añadir a favoritos') ?>">
                        <i class="bi-heart"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
