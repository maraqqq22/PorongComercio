<?php
// Versión: 1.0
// Autor: Gabriel S.
// Fecha: 05 Octubre 2026

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pagina = $_GET['p'] ?? null;
$idproducto = $_GET['id'] ?? null;
$tipo = $_GET['tipo'] ?? 'todos';

// Selector de idioma (cookie + traductor de Google)
require_once 'idioma.php';

$busqueda = $_GET['q'] ?? '';
$busqueda = is_string($busqueda) ? trim($busqueda) : '';
$busqueda = function_exists('mb_substr')
    ? mb_substr($busqueda, 0, 100, 'UTF-8')
    : substr($busqueda, 0, 100);

require_once 'conexion.php';

$sesionIniciada = isset($_SESSION['usuario_id']);
$nombreCuenta = $_SESSION['nombre_usuario'] ?? 'Cuenta';
$carritoCantidad = 0;

if ($sesionIniciada) {
    $usuarioId = (int) $_SESSION['usuario_id'];

    $stmtCarrito = $conexion->prepare(
        'SELECT COALESCE(SUM(cantidad), 0) AS total
         FROM carrito_items
         WHERE usuario_id = ?'
    );
    $stmtCarrito->bind_param('i', $usuarioId);
    $stmtCarrito->execute();

    $carritoCantidad = (int) $stmtCarrito->get_result()->fetch_assoc()['total'];
    $stmtCarrito->close();
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Shop Item - Start Bootstrap Template</title>
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/styles.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container px-4 px-lg-5">
            <a class="navbar-brand" href="index.php">Mi Tienda</a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent"
                aria-expanded="false"
                aria-label="Mostrar navegación"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    <li class="nav-item">
                        <a
                            class="nav-link <?= $pagina !== 'tienda' ? 'active' : '' ?>"
                            aria-current="page"
                            href="index.php"
                        >Inicio</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="index.php?p=contacta">Conócenos</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a
                            class="nav-link dropdown-toggle <?= $pagina === 'tienda' ? 'active' : '' ?>"
                            id="navbarDropdown"
                            href="#"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >Tienda</a>

                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li>
                                <a class="dropdown-item" href="index.php?p=tienda">Todos los Productos</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="index.php?p=tienda&tipo=populares">Productos Populares</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="index.php?p=tienda&tipo=ofertas">Productos en Oferta</a>
                            </li>
                        </ul>
                    </li>
                </ul>

                  <form class="d-flex me-lg-3 mb-2 mb-lg-0" role="search" action="index.php" method="get">
                    <input type="hidden" name="p" value="tienda">
                    <input
                        class="form-control me-2"
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Buscar productos"
                        aria-label="Buscar productos"
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <button class="btn btn-outline-dark" type="submit" aria-label="Buscar">
                        <i class="bi-search"></i>
                    </button>
                </form>

                <div class="d-flex align-items-center gap-2">
                    <?php selectorIdioma(); ?>

                    <a
                        class="btn btn-outline-dark"
                        href="<?= $sesionIniciada ? 'cuenta.php' : 'login.php' ?>"
                    >
                        <i class="bi-person-fill me-1"></i>
                        <?= $sesionIniciada
                            ? htmlspecialchars((string) $nombreCuenta, ENT_QUOTES, 'UTF-8')
                            : 'Cuenta' ?>
                    </a>
                    
                    <a class="btn btn-outline-dark" href="index.php?p=favoritos">
                        <i class="bi-heart-fill me-1"></i> Favoritos
                    </a>

                    <a class="btn btn-outline-dark" href="carrito.php">
                        <i class="bi-cart-fill me-1"></i>
                        Carrito
                        <span id="contador-carrito" class="badge bg-dark text-white ms-1 rounded-pill">
                            <?= $carritoCantidad ?>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <?php include 'breadcrumbs.php'; ?>

    <?php
    switch ($pagina) {
        case null:
            include 'presenta-shop.html';
            include 'products-section.php';
            break;

        case 'informacion-producto':
            include 'product-item.php';
            break;

        case 'tienda':
            include 'products-section.php';
            break;

        case 'contacta':
            include 'contact-us.html';
            break;

        case 'solicitud-recibida':
            include 'solicitud-recibida.html';
            break;
        case 'favoritos':
            include 'favoritos.php';
            break;
        default:
            // Página no encontrada.
            break;
    }
    ?>

     <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <!-- Favoritos (cookie) -->
    <script src="js/favoritos.js"></script>

    <button
        type="button"
        id="backToTop"
        class="back-to-top"
        aria-label="Volver arriba"
        title="Volver arriba"
    >
        <i class="bi bi-chevron-up" aria-hidden="true"></i>
    </button>

    <script>
        const backToTop = document.getElementById('backToTop');

        function actualizarBoton() {
            backToTop.classList.toggle('visible', window.scrollY > 0);
        }

        window.addEventListener('scroll', actualizarBoton, { passive: true });

        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        actualizarBoton();
    </script>

    <?php
    if (isset($conexion) && $conexion instanceof mysqli) {
        $conexion->close();
    }
    ?>
</body>
</html>