<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once 'idioma.php';
require_once 'conexion.php';

// Que los errores de MySQL lancen excepciones (necesario para la transacción)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['usuario_id'])) {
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

/**
 * Comprueba el número de tarjeta con el algoritmo de Luhn.
 */
function tarjetaValida(string $numero): bool
{
    if (!preg_match('/^\d{13,19}$/', $numero)) {
        return false;
    }

    $suma = 0;
    $alternar = false;

    for ($i = strlen($numero) - 1; $i >= 0; $i--) {
        $digito = (int) $numero[$i];

        if ($alternar) {
            $digito *= 2;
            if ($digito > 9) {
                $digito -= 9;
            }
        }

        $suma += $digito;
        $alternar = !$alternar;
    }

    return $suma % 10 === 0;
}

/**
 * PASARELA DE PAGO SIMULADA.
 * No cobra nada: decide aprobar o rechazar según el número de tarjeta.
 *  - 4000 0000 0000 0002  -> rechazada (para probar el error)
 *  - cualquier otra tarjeta válida (p. ej. 4242 4242 4242 4242) -> aprobada
 */
function simularPasarela(string $numeroTarjeta, float $importe): array
{
    if ($numeroTarjeta === '4000000000000002') {
        return ['ok' => false, 'mensaje' => 'La tarjeta ha sido rechazada por el banco.'];
    }

    return ['ok' => true, 'mensaje' => 'Pago aprobado.'];
}

/**
 * Lee el carrito del usuario con los precios actuales de la base de datos.
 */
function obtenerCarrito(mysqli $conexion, int $usuarioId): array
{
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
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $filas;
}

function calcularTotal(array $productos): float
{
    $total = 0.0;
    foreach ($productos as $p) {
        $total += (float) $p['precio_actual'] * (int) $p['cantidad'];
    }
    return round($total, 2);
}

$productos = obtenerCarrito($conexion, $usuarioId);

if (empty($productos)) {
    header('Location: carrito.php');
    exit;
}

$errores = [];
$datos = [
    'nombre' => $_SESSION['nombre_usuario'] ?? '',
    'direccion' => '',
    'ciudad' => '',
    'cp' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_carrito'], $token)) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }

    // --- Recoger y validar los datos de envío ---
    $datos['nombre'] = trim((string) ($_POST['nombre'] ?? ''));
    $datos['direccion'] = trim((string) ($_POST['direccion'] ?? ''));
    $datos['ciudad'] = trim((string) ($_POST['ciudad'] ?? ''));
    $datos['cp'] = trim((string) ($_POST['cp'] ?? ''));

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 100) {
        $errores[] = 'Indica un nombre (máximo 100 caracteres).';
    }
    if ($datos['direccion'] === '' || mb_strlen($datos['direccion']) > 200) {
        $errores[] = 'Indica una dirección (máximo 200 caracteres).';
    }
    if ($datos['ciudad'] === '' || mb_strlen($datos['ciudad']) > 100) {
        $errores[] = 'Indica una ciudad (máximo 100 caracteres).';
    }
    if (!preg_match('/^\d{5}$/', $datos['cp'])) {
        $errores[] = 'El código postal debe tener 5 dígitos.';
    }

    // --- Validar los datos de la tarjeta (nunca se guardan) ---
    $tarjeta = preg_replace('/[\s-]+/', '', (string) ($_POST['tarjeta'] ?? ''));
    $caducidad = trim((string) ($_POST['caducidad'] ?? ''));
    $cvv = trim((string) ($_POST['cvv'] ?? ''));

    if (!tarjetaValida($tarjeta)) {
        $errores[] = 'El número de tarjeta no es válido.';
    }

    if (preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $caducidad, $m)) {
        $mesCad = (int) $m[1];
        $anioCad = 2000 + (int) $m[2];
        $hoyMes = (int) date('n');
        $hoyAnio = (int) date('Y');

        if ($anioCad < $hoyAnio || ($anioCad === $hoyAnio && $mesCad < $hoyMes)) {
            $errores[] = 'La tarjeta está caducada.';
        }
    } else {
        $errores[] = 'La caducidad debe tener el formato MM/AA.';
    }

    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        $errores[] = 'El CVV debe tener 3 o 4 dígitos.';
    }

    // --- Si todo es válido: pagar y crear el pedido ---
    if (empty($errores)) {
        // El total se calcula en el servidor, nunca se acepta del formulario
        $total = calcularTotal($productos);
        $pago = simularPasarela($tarjeta, $total);

        if (!$pago['ok']) {
            $errores[] = $pago['mensaje'];
        } else {
            $ultimos4 = substr($tarjeta, -4);

            try {
                $conexion->begin_transaction();

                // Releer el carrito dentro de la transacción por si cambió
                $productos = obtenerCarrito($conexion, $usuarioId);
                if (empty($productos)) {
                    throw new RuntimeException('El carrito está vacío.');
                }
                $total = calcularTotal($productos);

                $stmt = $conexion->prepare(
                    'INSERT INTO pedidos
                        (usuario_id, total, estado, nombre_envio, direccion,
                         ciudad, codigo_postal, tarjeta_ultimos4)
                     VALUES (?, ?, \'pagado\', ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'idsssss',
                    $usuarioId,
                    $total,
                    $datos['nombre'],
                    $datos['direccion'],
                    $datos['ciudad'],
                    $datos['cp'],
                    $ultimos4
                );
                $stmt->execute();
                $pedidoId = $conexion->insert_id;
                $stmt->close();

                $stmtItem = $conexion->prepare(
                    'INSERT INTO pedido_items
                        (pedido_id, producto_id, nombre, cantidad, precio_unitario)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($productos as $p) {
                    $prodId = (int) $p['id'];
                    $nombreProd = (string) $p['nombre'];
                    $cant = (int) $p['cantidad'];
                    $precio = (float) $p['precio_actual'];
                    $stmtItem->bind_param(
                        'iisid',
                        $pedidoId,
                        $prodId,
                        $nombreProd,
                        $cant,
                        $precio
                    );
                    $stmtItem->execute();
                }
                $stmtItem->close();

                $stmtVaciar = $conexion->prepare(
                    'DELETE FROM carrito_items WHERE usuario_id = ?'
                );
                $stmtVaciar->bind_param('i', $usuarioId);
                $stmtVaciar->execute();
                $stmtVaciar->close();

                $conexion->commit();

                // Cambiar el token y redirigir (evita reenviar el formulario al recargar)
                $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
                header('Location: pedido-confirmado.php?id=' . $pedidoId);
                exit;
            } catch (Throwable $ex) {
                $conexion->rollback();
                $errores[] = 'No se ha podido completar el pedido. Inténtalo de nuevo.';
                error_log('CHECKOUT ERROR: ' . $ex->getMessage());
            }
        }
    }
}

$total = calcularTotal($productos);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finalizar compra</title>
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
        <h1 class="mb-0">Finalizar compra</h1>
        <?php selectorIdioma(); ?>
    </div>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errores as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="post" action="checkout.php" novalidate>
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_carrito']) ?>"
                >

                <h2 class="h5">Datos de envío</h2>
                <div class="mb-3">
                    <label class="form-label" for="nombre">Nombre completo</label>
                    <input class="form-control" id="nombre" name="nombre" maxlength="100"
                           value="<?= e($datos['nombre']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="direccion">Dirección</label>
                    <input class="form-control" id="direccion" name="direccion" maxlength="200"
                           value="<?= e($datos['direccion']) ?>" required>
                </div>
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label" for="ciudad">Ciudad</label>
                        <input class="form-control" id="ciudad" name="ciudad" maxlength="100"
                               value="<?= e($datos['ciudad']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="cp">Código postal</label>
                        <input class="form-control" id="cp" name="cp" maxlength="5"
                               inputmode="numeric" value="<?= e($datos['cp']) ?>" required>
                    </div>
                </div>

                <h2 class="h5 mt-3">Pago (simulado)</h2>
                <p class="text-muted small">
                    No se realiza ningún cobro real. Tarjeta de prueba que funciona:
                    <code translate="no">4242 4242 4242 4242</code>. Tarjeta que se rechaza:
                    <code translate="no">4000 0000 0000 0002</code>. Usa cualquier caducidad futura
                    (MM/AA) y cualquier CVV de 3 dígitos.
                </p>
                <div class="mb-3">
                    <label class="form-label" for="tarjeta">Número de tarjeta</label>
                    <input class="form-control" id="tarjeta" name="tarjeta" maxlength="23"
                           inputmode="numeric" autocomplete="off" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label" for="caducidad">Caducidad (MM/AA)</label>
                        <input class="form-control" id="caducidad" name="caducidad" maxlength="5"
                               placeholder="12/30" autocomplete="off" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="cvv">CVV</label>
                        <input class="form-control" id="cvv" name="cvv" maxlength="4"
                               inputmode="numeric" autocomplete="off" required>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <a class="btn btn-outline-dark" href="carrito.php">Volver al carrito</a>
                    <button class="btn btn-dark" type="submit">
                        Pagar <?= number_format($total, 2, ',', '.') ?> €
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <h2 class="h5">Resumen del pedido</h2>
            <ul class="list-group mb-3">
                <?php foreach ($productos as $p): ?>
                    <?php $sub = (float) $p['precio_actual'] * (int) $p['cantidad']; ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= e($p['nombre']) ?> × <?= (int) $p['cantidad'] ?></span>
                        <span><?= number_format($sub, 2, ',', '.') ?> €</span>
                    </li>
                <?php endforeach; ?>
                <li class="list-group-item d-flex justify-content-between fw-bold">
                    <span>Total</span>
                    <span><?= number_format($total, 2, ',', '.') ?> €</span>
                </li>
            </ul>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html>