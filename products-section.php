<?php
$tipo = $_GET['tipo'] ?? 'todos';

if (!in_array($tipo, ['todos', 'populares', 'ofertas'], true)) {
    $tipo = 'todos';
}

if (!isset($busqueda)) {
    $busqueda = $_GET['q'] ?? '';
    $busqueda = is_string($busqueda) ? trim($busqueda) : '';
}

$categorias = [];
$categoriaSeleccionada = null;
$nombreCategoria = null;
$productos = null;
$errorCatalogo = null;


try {
    // Cargar categorías
    $resultadoCategorias = $conexion->query(
        "SELECT id, nombre FROM categorias ORDER BY nombre"
    );
    $categorias = $resultadoCategorias->fetch_all(MYSQLI_ASSOC);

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

    // Crear la consulta de productos
    $sql = "SELECT p.id, p.referencia, p.nombre, p.precio,
                   p.precio_rebajado, p.descripcion, p.valoracion, p.imagen
            FROM productos p";

    $condiciones = [];
    $parametros = [];
    $tiposParametros = '';                      // NUEVO


    if ($categoriaSeleccionada !== null && !$categoriaInvalida) {
        $sql .= " INNER JOIN producto_categoria pc ON pc.id_producto = p.id";
        $condiciones[] = "pc.id_categoria = ?";
        $parametros[] = $categoriaSeleccionada;
         $tiposParametros .= 'i'; 
    } if ($busqueda !== '') {
        $palabras = preg_split('/\s+/u', $busqueda, -1, PREG_SPLIT_NO_EMPTY);
        $palabras = array_slice($palabras, 0, 5);

        foreach ($palabras as $palabra) {
            // Escapar % y _ para que se busquen como texto normal.
            $patron = '%' . addcslashes($palabra, '\\%_') . '%';

            $condiciones[] = "(p.nombre LIKE ? OR p.descripcion LIKE ?)";
            $parametros[] = $patron;
            $parametros[] = $patron;
            $tiposParametros .= 'ss';
        }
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

    if ($parametros) {
       $stmt->bind_param($tiposParametros, ...$parametros);
    }



    $stmt->execute();
    $productos = $stmt->get_result();

} catch (mysqli_sql_exception $e) {
    $errorCatalogo = $e->getMessage();
}

if ($busqueda !== '') {
    $tituloSeccion = 'Resultados para "' . $busqueda . '"';
}elseif ($nombreCategoria !== null) {
    $tituloSeccion = $nombreCategoria;
} elseif ($tipo === 'populares') {
    $tituloSeccion = 'Productos más populares';
} elseif ($tipo === 'ofertas') {
    $tituloSeccion = 'Productos en oferta';
} else {
    $tituloSeccion = 'Todos los productos';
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
                   if ($busqueda !== '') {
                $urlTipo .= '&q=' . rawurlencode($busqueda);
            }
            ?>

            <a
                href="index.php?p=tienda<?= $urlTipo ?>"
                class="btn <?= $categoriaSeleccionada === null
                    ? 'btn-dark'
                    : 'btn-outline-dark' ?>">
                Todos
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
                Error al cargar los productos:
                <?= htmlspecialchars($errorCatalogo, ENT_QUOTES, 'UTF-8') ?>
            </p>

        <?php elseif ($productos === null || $productos->num_rows === 0): ?>

            <div class="text-center py-5">
                <p class="lead">
                 <?php if ($busqueda !== ''): ?>
                        No hay productos que coincidan con
                        "<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>".
                    <?php else: ?>  
                No se encontraron productos.
                 <?php endif; ?>
                </p>
                <a href="index.php?p=tienda" class="btn btn-outline-dark">
                    Ver todos los productos
                </a>
            </div>

        <?php else: ?>

            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">

                <?php while ($producto = $productos->fetch_assoc()): ?>
                    <?php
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
                                    Oferta
                                </div>
                            <?php endif; ?>

                            <img
                                class="card-img-top"
                                src="assets/img/productos/<?= htmlspecialchars(
                                    !empty($producto['imagen']) ? $producto['imagen'] : 'sin-imagen.jpg',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                onerror="this.onerror=null;this.src='assets/img/productos/sin-imagen.jpg'"
                                style="aspect-ratio: 1 / 1; object-fit: cover"
                                loading="lazy"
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
                                            <?= number_format((float) $producto['precio'], 2, ',', '.') ?> €
                                        </span>
                                        <?= number_format((float) $producto['precio_rebajado'], 2, ',', '.') ?> €
                                    <?php else: ?>
                                        <?= number_format((float) $producto['precio'], 2, ',', '.') ?> €
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent">
                                <div class="text-center d-flex justify-content-center gap-2">
                                    <a
                                        class="btn btn-outline-dark mt-auto"
                                        href="index.php?p=informacion-producto&id=<?= (int) $producto['id'] ?>">
                                        Ver producto
                                    </a>

                                    <!-- Favoritos (js/favoritos.js) -->
                                    <button class="btn btn-outline-danger mt-auto" type="button"
                                            data-fav-id="<?= (int) $producto['id'] ?>"
                                            onclick="toggleFavorito(<?= (int) $producto['id'] ?>)"
                                            aria-label="Favorito">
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