<?php
/*
 * products-section.php
 * Listado de productos de la tienda. Admite:
 *   ?tipo=populares        -> los 3 productos más populares
 *   ?tipo=ofertas          -> productos rebajados
 *   ?categoria=ID          -> filtrar por categoría (solo en el listado normal)
 *   (sin parámetros)       -> todos los productos
 *
 * Necesita que $conexion (conexion.php) ya esté incluida.
 */

// Tipo de listado; por defecto 'todos'
$tipo = $_GET['tipo'] ?? 'todos';

// Valores por defecto, para que estas variables existan siempre
$categorias = [];
$categoriaSeleccionada = null;
$nombreCategoria = null;
$productos = null;
$titulo_seccion = "Todos los productos";

try {
    // Categorías para los botones de filtro
    $consultaCategorias = $conexion->query(
        "SELECT id, nombre FROM categorias ORDER BY nombre"
    );
    $categorias = $consultaCategorias->fetch_all(MYSQLI_ASSOC);

    if ($tipo === 'populares') {

        $titulo_seccion = "Productos Más Populares";
        $productos = $conexion->query(
            "SELECT id, referencia, nombre, precio, precio_rebajado,
                    descripcion, valoracion, ranking_popular
             FROM productos
             WHERE ranking_popular IS NOT NULL
             ORDER BY ranking_popular ASC
             LIMIT 3"
        );

    } elseif ($tipo === 'ofertas') {

        $titulo_seccion = "Productos en Oferta";
        $productos = $conexion->query(
            "SELECT id, referencia, nombre, precio, precio_rebajado,
                    descripcion, valoracion, ranking_popular
             FROM productos
             WHERE precio_rebajado IS NOT NULL AND precio_rebajado > 0"
        );

    } else {

        // Listado normal, con posible filtro por categoría
        $categoriaSeleccionada = filter_var(
            $_GET['categoria'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($categoriaSeleccionada === false) {
            $categoriaSeleccionada = null;
        }

        // Comprobar que la categoría seleccionada existe
        if ($categoriaSeleccionada !== null) {
            foreach ($categorias as $categoria) {
                if ((int)$categoria['id'] === $categoriaSeleccionada) {
                    $nombreCategoria = $categoria['nombre'];
                    break;
                }
            }
        }

        if ($nombreCategoria !== null) {

            // Productos de la categoría seleccionada
            $titulo_seccion = $nombreCategoria;
            $stmt = $conexion->prepare(
                "SELECT p.id, p.referencia, p.nombre, p.precio,
                        p.precio_rebajado, p.descripcion, p.valoracion,
                        p.ranking_popular
                 FROM productos p
                 INNER JOIN producto_categoria pc
                    ON p.id = pc.id_producto
                 WHERE pc.id_categoria = ?
                 ORDER BY p.id"
            );
            $stmt->bind_param("i", $categoriaSeleccionada);
            $stmt->execute();
            $productos = $stmt->get_result();

        } elseif (!isset($_GET['categoria'])) {

            // Sin categoría seleccionada: mostrar todo
            $productos = $conexion->query(
                "SELECT id, referencia, nombre, precio, precio_rebajado,
                        descripcion, valoracion, ranking_popular
                 FROM productos
                 ORDER BY id"
            );

        } else {
            // El identificador recibido no corresponde a una categoría válida
            $productos = null;
        }
    }

} catch (mysqli_sql_exception $e) {
    die("Error al consultar los productos: " . $e->getMessage());
}
?>

<!-- Sección del catálogo -->
<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5 mt-5">

        <!-- Título del catálogo -->
        <h2 class="fw-bolder mb-4"><?= htmlspecialchars($titulo_seccion) ?></h2>

        <!-- Filtros de categorías (solo en el listado normal) -->
        <?php if ($tipo !== 'populares' && $tipo !== 'ofertas'): ?>
            <div class="d-flex flex-wrap gap-2 mb-4">

                <a href="index.php?p=tienda"
                   class="btn <?= $categoriaSeleccionada === null ? 'btn-dark' : 'btn-outline-dark' ?>">
                    Todos
                </a>

                <?php foreach ($categorias as $categoria): ?>
                    <a href="index.php?p=tienda&categoria=<?= (int)$categoria['id'] ?>"
                       class="btn <?= $categoriaSeleccionada === (int)$categoria['id'] ? 'btn-dark' : 'btn-outline-dark' ?>">
                        <?= htmlspecialchars($categoria['nombre']) ?>
                    </a>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>

        <!-- Productos -->
        <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">

            <?php if (!$productos || $productos->num_rows === 0): ?>

                <div class="col-12 text-center py-5">
                    <p class="lead">No se han encontrado productos.</p>
                    <a href="index.php?p=tienda" class="btn btn-outline-dark">
                        Ver todos los productos
                    </a>
                </div>

            <?php else: ?>

                <?php foreach ($productos as $producto): ?>

                    <?php
                        // ¿Está rebajado?
                        $esta_rebajado = !is_null($producto['precio_rebajado'])
                            && $producto['precio_rebajado'] > 0;

                        // Estrellas enteras (entre 0 y 5)
                        $estrellas = max(0, min(5, (int)round($producto['valoracion'])));
                    ?>

                    <div class="col mb-5">
                        <div class="card h-100">

                            <!-- Podio (solo en la sección de populares) -->
                            <?php if ($tipo === 'populares' && !is_null($producto['ranking_popular'])): ?>
                                <?php
                                    $podio = [
                                        1 => ['texto' => '#1 Más Popular', 'clase' => 'bg-warning text-dark'],
                                        2 => ['texto' => '#2 Popular',     'clase' => 'bg-secondary text-white'],
                                        3 => ['texto' => '#3 Popular',     'clase' => 'bg-danger text-white']
                                    ];
                                    $puesto = (int)$producto['ranking_popular'];
                                ?>
                                <?php if (isset($podio[$puesto])): ?>
                                    <div class="badge <?= $podio[$puesto]['clase'] ?> position-absolute"
                                         style="top: 0.5rem; left: 0.5rem">
                                        <?= $podio[$puesto]['texto'] ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <!-- Etiqueta de oferta -->
                            <?php if ($esta_rebajado): ?>
                                <div class="badge bg-dark text-white position-absolute"
                                     style="top: 0.5rem; right: 0.5rem">
                                    Sale
                                </div>
                            <?php endif; ?>

                            <!-- Imagen (de momento estática) -->
                            <img class="card-img-top"
                                 src="https://dummyimage.com/450x300/dee2e6/6c757d.jpg"
                                 alt="<?= htmlspecialchars($producto['nombre']) ?>" />

                            <!-- Información del producto -->
                            <div class="card-body p-4">
                                <div class="text-center">

                                    <h5 class="fw-bolder"><?= htmlspecialchars($producto['nombre']) ?></h5>

                                    <!-- Valoración -->
                                    <div class="d-flex justify-content-center small text-warning mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= $estrellas): ?>
                                                <div class="bi-star-fill"></div>
                                            <?php else: ?>
                                                <div class="bi-star"></div>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>

                                    <!-- Precio -->
                                    <?php if ($esta_rebajado): ?>
                                        <span class="text-muted text-decoration-line-through">
                                            $<?= number_format($producto['precio'], 2) ?>
                                        </span>
                                        $<?= number_format($producto['precio_rebajado'], 2) ?>
                                    <?php else: ?>
                                        $<?= number_format($producto['precio'], 2) ?>
                                    <?php endif; ?>

                                </div>
                            </div>

                            <!-- Acciones del producto -->
                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent">
                                <div class="text-center d-flex justify-content-center gap-2">

                                    <a class="btn btn-outline-dark mt-auto"
                                       href="index.php?p=informacion-producto&id=<?= (int)$producto['id'] ?>">
                                        Ver Producto
                                    </a>

                                    <!-- Favoritos (js/favoritos.js) -->
                                    <button class="btn btn-outline-danger mt-auto" type="button"
                                            data-fav-id="<?= (int)$producto['id'] ?>"
                                            onclick="toggleFavorito(<?= (int)$producto['id'] ?>)"
                                            aria-label="Favorito">
                                        <i class="bi-heart"></i>
                                    </button>

                                </div>
                            </div>

                        </div>
                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>
</section>