<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once 'idioma.php';
require_once 'conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$pedidoId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if ($pedidoId === false || $pedidoId === null || $pedidoId < 1) {
    header('Location: index.php');
    exit;
}

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Solo se puede ver un pedido propio (usuario_id en el WHERE)
$stmt = $conexion->prepare(
    'SELECT id, total, nombre_envio, direccion, ciudad, codigo_postal,
            tarjeta_ultimos4, creado_en
     FROM pedidos
     WHERE id = ? AND usuario_id = ?'
);
$stmt->bind_param('ii', $pedidoId, $usuarioId);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pedido) {
    header('Location: index.php');
    exit;
}

$stmt = $conexion->prepare(
    'SELECT nombre, cantidad, precio_unitario
     FROM pedido_items
     WHERE pedido_id = ?
     ORDER BY id'
);
$stmt->bind_param('i', $pedidoId);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedido confirmado</title>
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
    <div class="d-flex justify-content-end mb-3">
        <?php selectorIdioma(); ?>
    </div>

    <div class="alert alert-success" role="alert">
        <h1 class="h4 mb-1">¡Gracias por tu compra!</h1>
        Pedido nº <strong><?= (int) $pedido['id'] ?></strong> pagado con la tarjeta
        terminada en <?= e($pedido['tarjeta_ultimos4']) ?>.
    </div>

    <table class="table align-middle">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <?php
                $precio = (float) $item['precio_unitario'];
                $cant = (int) $item['cantidad'];
                ?>
                <tr>
                    <td><?= e($item['nombre']) ?></td>
                    <td><?= number_format($precio, 2, ',', '.') ?> €</td>
                    <td><?= $cant ?></td>
                    <td><?= number_format($precio * $cant, 2, ',', '.') ?> €</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">Total:</th>
                <th><?= number_format((float) $pedido['total'], 2, ',', '.') ?> €</th>
            </tr>
        </tfoot>
    </table>

    <h2 class="h5">Envío a</h2>
    <p>
        <?= e($pedido['nombre_envio']) ?><br>
        <?= e($pedido['direccion']) ?><br>
        <?= e($pedido['codigo_postal']) ?> <?= e($pedido['ciudad']) ?>
    </p>

    <a class="btn btn-dark" href="index.php">Volver a la tienda</a>
</main>

<?php include 'footer.php'; ?>
</body>
</html>