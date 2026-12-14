<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_carrito'])) {
    $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
}

$id = filter_var($idproducto ?? null, FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(404);
    exit('Producto no válido.');
}

$stmt = $conexion->prepare(
    'SELECT id, referencia, nombre, precio, precio_rebajado, descripcion, valoracion, imagen
     FROM productos
     WHERE id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();

$producto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$producto) {
    http_response_code(404);
    exit('No se encontró el producto.');
}

$estaRebajado = $producto['precio_rebajado'] !== null
    && (float) $producto['precio_rebajado'] > 0;

$sesionIniciada = isset($_SESSION['usuario_id']);
?>

<section class="py-5">
    <div class="container px-4 px-lg-5 my-5">
        <div class="row gx-4 gx-lg-5 align-items-center">
            <div class="col-md-6">
                <img
                    class="card-img-top mb-5 mb-md-0"
                    src="assets/img/productos/<?= htmlspecialchars(
                        !empty($producto['imagen']) ? $producto['imagen'] : 'sin-imagen.jpg',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    onerror="this.onerror=null;this.src='assets/img/productos/sin-imagen.jpg'"
                    style="aspect-ratio: 1 / 1; object-fit: cover"
                    alt="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="col-md-6">
                <div class="small mb-1">
                    <?= htmlspecialchars($producto['referencia'], ENT_QUOTES, 'UTF-8') ?>
                </div>

                <h1 class="display-5 fw-bolder">
                    <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <div class="fs-5 mb-4">
                    <?php if ($estaRebajado): ?>
                        <span class="text-decoration-line-through">
                            <?= number_format((float) $producto['precio'], 2, ',', '.') ?> €
                        </span>
                        <span>
                            <?= number_format((float) $producto['precio_rebajado'], 2, ',', '.') ?> €
                        </span>
                    <?php else: ?>
                        <span><?= number_format((float) $producto['precio'], 2, ',', '.') ?> €</span>
                    <?php endif; ?>
                </div>
                <p class="lead">
                    <?= nl2br(htmlspecialchars(
                        $producto['descripcion'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    )) ?>
                </p>

                <div class="d-flex align-items-start gap-2">
                    <?php if ($sesionIniciada): ?>
                        <form
                            id="form-anadir-carrito"
                            action="carrito.php"
                            method="post"
                            class="d-flex gap-2"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    $_SESSION['csrf_carrito'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                            <input type="hidden" name="accion" value="anadir">
                            <input
                                type="hidden"
                                name="producto_id"
                                value="<?= (int) $producto['id'] ?>"
                            >

                            <input
                                class="form-control text-center"
                                type="number"
                                name="cantidad"
                                min="1"
                                max="99"
                                value="1"
                                required
                                aria-label="Cantidad"
                                style="max-width: 5rem"
                            >

                            <button
                                class="btn btn-outline-dark flex-shrink-0"
                                type="submit"
                            >
                                <i class="bi-cart-fill me-1"></i>
                                Añadir al carrito
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-outline-dark" href="login.php">
                            Inicia sesión para añadir al carrito
                        </a>
                    <?php endif; ?>

                    <button
                        class="btn btn-outline-danger flex-shrink-0"
                        type="button"
                        data-fav-id="<?= (int) $producto['id'] ?>"
                        onclick="toggleFavorito(<?= (int) $producto['id'] ?>)"
                        aria-label="Añadir a favoritos"
                    >
                        <i class="bi-heart"></i>
                    </button>
                </div>

                <?php if ($sesionIniciada): ?>
                    <script>
                    document
                        .getElementById('form-anadir-carrito')
                        ?.addEventListener('submit', async function (evento) {
                            evento.preventDefault();

                            const formulario = this;
                            const boton = formulario.querySelector(
                                'button[type="submit"]'
                            );
                            const textoOriginal = boton.innerHTML;

                            boton.disabled = true;
                            boton.textContent = 'Añadiendo…';

                            try {
                                const respuesta = await fetch(formulario.action, {
                                    method: 'POST',
                                    body: new FormData(formulario),
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    }
                                });

                                const datos = await respuesta.json();

                                if (!respuesta.ok || !datos.ok) {
                                    throw new Error(
                                        datos.mensaje
                                        || 'No se pudo añadir el producto.'
                                    );
                                }

                                const contador = document.getElementById(
                                    'contador-carrito'
                                );

                                if (contador) {
                                    contador.textContent = datos.cantidad;
                                }

                                boton.textContent = 'Añadido';

                                setTimeout(() => {
                                    boton.innerHTML = textoOriginal;
                                    boton.disabled = false;
                                }, 1200);
                            } catch (error) {
                                alert(
                                    error.message
                                    || 'Error al añadir el producto.'
                                );
                                boton.innerHTML = textoOriginal;
                                boton.disabled = false;
                            }
                        });
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
