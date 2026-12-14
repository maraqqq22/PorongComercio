<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once 'idioma.php';
require_once 'conexion.php';

$esAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

if (!isset($_SESSION['usuario_id'])) {
    if ($esAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Inicia sesión para añadir productos al carrito.'
        ]);
        exit;
    }

    header('Location: login.php');
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];

if (empty($_SESSION['csrf_carrito'])) {
    $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
}

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token)
        || !hash_equals($_SESSION['csrf_carrito'], $token)
    ) {
        http_response_code(403);

        if ($esAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'mensaje' => 'La sesión ha caducado. Recarga la página e inténtalo de nuevo.'
            ]);
            exit;
        }

        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }

    $accion = $_POST['accion'] ?? '';
    $productoId = filter_var(
        $_POST['producto_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $error = null;

    if (
        $accion === 'anadir'
        && $productoId !== false
        && $productoId !== null
        && $productoId > 0
    ) {
        $cantidad = filter_var(
            $_POST['cantidad'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if ($cantidad === false || $cantidad === null || $cantidad < 1 || $cantidad > 99) {
            $error = 'La cantidad debe estar entre 1 y 99.';
        } else {
            $comprobar = $conexion->prepare(
                'SELECT id FROM productos WHERE id = ?'
            );
            $comprobar->bind_param('i', $productoId);
            $comprobar->execute();
            $productoExiste = $comprobar->get_result()->num_rows > 0;
            $comprobar->close();

            if (!$productoExiste) {
                $error = 'El producto no existe.';
            } else {
                $stmt = $conexion->prepare(
                    'INSERT INTO carrito_items (usuario_id, producto_id, cantidad)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE cantidad = LEAST(cantidad + ?, 99)'
                );
                $stmt->bind_param(
                    'iiii',
                    $usuarioId,
                    $productoId,
                    $cantidad,
                    $cantidad
                );
                $stmt->execute();
                $stmt->close();
            }
        }
    } elseif (
        $accion === 'actualizar'
        && $productoId !== false
        && $productoId !== null
        && $productoId > 0
    ) {
        $cantidad = filter_var(
            $_POST['cantidad'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($cantidad === false || $cantidad === null || $cantidad < 1 || $cantidad > 99) {
            $error = 'La cantidad debe estar entre 1 y 99.';
        } else {
            $stmt = $conexion->prepare(
                'UPDATE carrito_items
                 SET cantidad = ?
                 WHERE usuario_id = ? AND producto_id = ?'
            );
            $stmt->bind_param('iii', $cantidad, $usuarioId, $productoId);
            $stmt->execute();
            $stmt->close();
        }
    } elseif (
        $accion === 'quitar'
        && $productoId !== false
        && $productoId !== null
        && $productoId > 0
    ) {
        $stmt = $conexion->prepare(
            'DELETE FROM carrito_items
             WHERE usuario_id = ? AND producto_id = ?'
        );
        $stmt->bind_param('ii', $usuarioId, $productoId);
        $stmt->execute();
        $stmt->close();
    } elseif ($accion === 'vaciar') {
        $stmt = $conexion->prepare(
            'DELETE FROM carrito_items WHERE usuario_id = ?'
        );
        $stmt->bind_param('i', $usuarioId);
        $stmt->execute();
        $stmt->close();
    } else {
        $error = 'La solicitud no es válida.';
    }

    if ($esAjax) {
        if ($error !== null) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'mensaje' => $error
            ]);
            exit;
        }

        $stmtCantidad = $conexion->prepare(
            'SELECT COALESCE(SUM(cantidad), 0) AS total
             FROM carrito_items
             WHERE usuario_id = ?'
        );
        $stmtCantidad->bind_param('i', $usuarioId);
        $stmtCantidad->execute();

        $cantidadTotal = (int) $stmtCantidad->get_result()->fetch_assoc()['total'];
        $stmtCantidad->close();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => true,
            'cantidad' => $cantidadTotal
        ]);
        exit;
    }

    header('Location: carrito.php');
    exit;
}

$stmt = $conexion->prepare(
    'SELECT
        p.id,
        p.nombre,
        CASE
            WHEN p.precio_rebajado IS NOT NULL AND p.precio_rebajado > 0
                THEN p.precio_rebajado
            ELSE p.precio
        END AS precio_actual,
        ci.cantidad
     FROM carrito_items AS ci
     INNER JOIN productos AS p ON p.id = ci.producto_id
     WHERE ci.usuario_id = ?
     ORDER BY p.nombre'
);
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$resultado = $stmt->get_result();

$productos = [];
$total = 0;

while ($fila = $resultado->fetch_assoc()) {
    $productos[] = $fila;
    $total += (float) $fila['precio_actual'] * (int) $fila['cantidad'];
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi carrito</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
        <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css"
        rel="stylesheet"
    >
    
</head>
<body>
<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Mi carrito</h1>
        <?php selectorIdioma(); ?>
    </div>

    <?php if (empty($productos)): ?>
        <p>Tu carrito está vacío.</p>
        <a class="btn btn-outline-dark" href="index.php?p=tienda">
            Volver a la tienda
        </a>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <?php
                        $precio = (float) $producto['precio_actual'];
                        $cantidad = (int) $producto['cantidad'];
                        $subtotal = $precio * $cantidad;
                        ?>
                        <tr>
                            <td><?= e($producto['nombre']) ?></td>
                            <td><?= number_format($precio, 2, ',', '.') ?> €</td>
                            <td>
                                <form method="post" action="carrito.php" class="d-flex gap-2">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['csrf_carrito']) ?>"
                                    >
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input
                                        type="hidden"
                                        name="producto_id"
                                        value="<?= (int) $producto['id'] ?>"
                                    >
                                    <input
                                        class="form-control"
                                        type="number"
                                        name="cantidad"
                                        min="1"
                                        max="99"
                                        value="<?= $cantidad ?>"
                                        required
                                        onchange="this.form.requestSubmit()"
                                        aria-label="Cantidad de <?= e($producto['nombre']) ?>"
                                    >
                                </form>
                            </td>
                            <td><?= number_format($subtotal, 2, ',', '.') ?> €</td>
                            <td>
                                <form method="post" action="carrito.php">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['csrf_carrito']) ?>"
                                    >
                                    <input type="hidden" name="accion" value="quitar">
                                    <input
                                        type="hidden"
                                        name="producto_id"
                                        value="<?= (int) $producto['id'] ?>"
                                    >
                                    <button class="btn btn-outline-danger" type="submit">
                                        Quitar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total:</th>
                        <th><?= number_format($total, 2, ',', '.') ?> €</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex gap-2">
            <a class="btn btn-outline-dark" href="index.php?p=tienda">
                Seguir comprando
            </a>
            <a class="btn btn-dark" href="checkout.php">
                Finalizar compra
            </a>

            <form method="post" action="carrito.php">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_carrito']) ?>"
                >
                <input type="hidden" name="accion" value="vaciar">
                <button class="btn btn-outline-danger" type="submit">
                    Vaciar carrito
                </button>
            </form>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
</body>
</html>