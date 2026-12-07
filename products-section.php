<?php
$tipo = $_GET['tipo'] ?? 'todos';

if (!in_array($tipo, ['todos', 'populares', 'ofertas'], true)) {
    $tipo = 'todos';
}

$categorias = [];
$categoriaSeleccionada = null;
$nombreCategoria = null;
$productos = null;
$errorCatalogo = null;

// $lang viene de idioma.php (ya incluido en index.php)

try {
    // Cargar categorías (con su nombre traducido si existe; si no, el original)
    $stmtCategorias = $conexion->prepare(
        "SELECT c.id, COALESCE(ct.nombre, c.nombre) AS nombre,
                ct.id_categoria IS NOT NULL AS traducida
         FROM categorias c
         LEFT JOIN categorias_traducciones ct
                ON ct.id_categoria = c.id AND ct.idioma = ?
         ORDER BY nombre"
    );
    $stmtCategorias->bind_param("s", $lang);
    $stmtCategorias->execute();
    $categorias = $stmtCategorias->get_result()->fetch_all(MYSQLI_ASSOC);

    // Categorías sin traducir en este idioma: se traducen y se guardan solas
    if ($lang !== 'es') {
        foreach ($categorias as &$cat) {
            if (!$cat['traducida']) {
                $cat['nombre'] = traducirCategoria($conexion, (int) $cat['id'], $cat['nombre'], $lang);
            }
        }
        unset($cat);
    }

    // Validar la categoría recibida
    $categoriaInvalida = false;

    if (isset($_GET['categoria'])) {
        $categoriaSeleccionada = filter_var(
            $_GET['categoria'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($categoriaSeleccionada === false) {
            $categoriaInvalida = true;
            $categoriaSeleccionada = null;
        } else {
            foreach ($categorias as $categoria) {
                if ((int) $categoria['id'] === $categoriaSeleccionada) {
                    $nombreCategoria = $categoria['nombre'];
                    break;
                }
            }

            if ($nombreCategoria === null) {
                $categoriaInvalida = true;
            }
        }
    }

    // Crear la consulta de productos (nombre y descripción traducidos si existen)
    $sql = "SELECT p.id, p.referencia,
                   COALESCE(pt.nombre, p.nombre) AS nombre,
                   p.precio, p.precio_rebajado,
                   COALESCE(pt.descripcion, p.descripcion) AS descripcion,
                   p.valoracion,
                   pt.id_producto IS NOT NULL AS traducido
            FROM productos p
            LEFT JOIN productos_traducciones pt
                   ON pt.id_producto = p.id AND pt.idioma = ?";

    $condiciones = [];
    $parametros = [$lang];   // el primer ? es el idioma
    $tipos = "s";

    if ($categoriaSeleccionada !== null && !$categoriaInvalida) {
        $sql .= " INNER JOIN producto_categoria pc ON pc.id_producto = p.id";
        $condiciones[] = "pc.id_categoria = ?";
        $parametros[] = $categoriaSeleccionada;
        $tipos .= "i";
    }

    if ($categoriaInvalida) {
        $condiciones[] = "1 = 0";
    }

    if ($tipo === 'ofertas') {
        $condiciones[] = "p.precio_rebajado IS NOT NULL
                          AND p.precio_rebajado > 0";
    }

    if ($condiciones) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }

    if ($tipo === 'populares') {
        $sql .= " ORDER BY p.valoracion DESC, p.id ASC LIMIT 3";
    } else {
        $sql .= " ORDER BY p.id ASC";
    }

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$parametros);
    $stmt->execute();
    $productos = $stmt->get_result();

} catch (mysqli_sql_exception $e) {
    $errorCatalogo = $e->getMessage();
}

if ($nombreCategoria !== null) {
    $tituloSeccion = $nombreCategoria;
} elseif ($tipo === 'populares') {
    $tituloSeccion = translate('Productos más populares');
} elseif ($tipo === 'ofertas') {
    $tituloSeccion = translate('Productos en oferta');
} else {
    $tituloSeccion = translate('Todos los productos');
}
?>

<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5 mt-5">

        <h2 class="fw-bolder mb-4">
            <?= htmlspecialchars($tituloSeccion, ENT_QUOTES, 'UTF-8') ?>
        </h2>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php
            $urlTipo = $tipo !== 'todos'
                ? '&tipo=' . rawurlencode($tipo)
                : '';
            ?>

            <a
                href="index.php?p=tienda<?= $urlTipo ?>"
                class="btn <?= $categoriaSeleccionada === null
                    ? 'btn-dark'
                    : 'btn-outline-dark' ?>">
                <?= translate('Todos') ?>
            </a>

            <?php foreach ($categorias as $categoria): ?>
                <?php
                $idCategoria = (int) $categoria['id'];
                $categoriaActiva = $categoriaSeleccionada === $idCategoria;
                ?>

                <a
                    href="index.php?p=tienda&categoria=<?= $idCategoria ?><?= $urlTipo ?>"
                    class="btn <?= $categoriaActiva
                        ? 'btn-dark'
                        : 'btn-outline-dark' ?>">
                    <?= htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($errorCatalogo !== null): ?>

            <p class="alert alert-danger">
                <?= translate('Error al cargar los productos') ?>:
                <?= htmlspecialchars($errorCatalogo, ENT_QUOTES, 'UTF-8') ?>
            </p>

        <?php elseif ($productos === null || $productos->num_rows === 0): ?>

            <div class="text-center py-5">
                <p class="lead"><?= translate('No se encontraron productos.') ?></p>
                <a href="index.php?p=tienda" class="btn btn-outline-dark">
                    <?= translate('Ver todos los productos') ?>
                </a>
            </div>

        <?php else: ?>

            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">

                <?php while ($producto = $productos->fetch_assoc()): ?>
                    <?php
                    // Producto sin traducir en este idioma: se traduce y se guarda solo
                    if ($lang !== 'es' && !$producto['traducido']) {
                        [$producto['nombre'], $producto['descripcion']] = traducirProducto(
                            $conexion,
                            (int) $producto['id'],
                            $producto['nombre'],
                            $producto['descripcion'],
                            $lang
                        );
                    }

                    $estaRebajado = $producto['precio_rebajado'] !== null
                        && (float) $producto['precio_rebajado'] > 0;

                    $estrellas = max(
                        0,
                        min(5, (int) round((float) $producto['valoracion']))
                    );
                    ?>

                    <div class="col mb-5">
                        <div class="card h-100">

                            <?php if ($estaRebajado): ?>
                                <div
                                    class="badge bg-dark text-white position-absolute"
                                    style="top: 0.5rem; right: 0.5rem">
                                    <?= translate('Oferta') ?>
                                </div>
                            <?php endif; ?>

                            <img
                                class="card-img-top"
                                src="https://dummyimage.com/450x300/dee2e6/6c757d.jpg"
                                alt="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <div class="card-body p-4">
                                <div class="text-center">
                                    <h5 class="fw-bolder">
                                        <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </h5>

                                    <div class="d-flex justify-content-center small text-warning mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi <?= $i <= $estrellas
                                                ? 'bi-star-fill'
                                                : 'bi-star' ?>"></i>
                                        <?php endfor; ?>
                                    </div>

                                    <?php if ($estaRebajado): ?>
                                        <span class="text-muted text-decoration-line-through">
                                            $<?= number_format((float) $producto['precio'], 2) ?>
                                        </span>
                                        $<?= number_format((float) $producto['precio_rebajado'], 2) ?>
                                    <?php else: ?>
                                        $<?= number_format((float) $producto['precio'], 2) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent">
                                <div class="text-center d-flex justify-content-center gap-2">
                                    <a
                                        class="btn btn-outline-dark mt-auto"
                                        href="index.php?p=informacion-producto&id=<?= (int) $producto['id'] ?>">
                                        <?= translate('Ver producto') ?>
                                    </a>

                                    <!-- Favoritos (js/favoritos.js) -->
                                    <button class="btn btn-outline-danger mt-auto" type="button"
                                            data-fav-id="<?= (int) $producto['id'] ?>"
                                            onclick="toggleFavorito(<?= (int) $producto['id'] ?>)"
                                            aria-label="<?= translate('Añadir a favoritos') ?>">
                                        <i class="bi-heart"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>

            </div>
        <?php endif; ?>

    </div>
</section>