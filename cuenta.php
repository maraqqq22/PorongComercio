<?php
session_start();
require_once 'idioma.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexion.php';

$usuarioId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);

if ($usuarioId === false || $usuarioId < 1) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_cuenta'])) {
    $_SESSION['csrf_cuenta'] = bin2hex(random_bytes(32));
}

function redirigirConMensaje($tipo, $mensaje)
{
    $_SESSION['csrf_cuenta'] = bin2hex(random_bytes(32));
    $_SESSION['flash_cuenta'] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje
    ];

    header('Location: cuenta.php');
    exit;
}

function destruirSesionYRedirigir($destino)
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'],
            $parametros['secure'],
            $parametros['httponly']
        );
    }

    session_destroy();
    header('Location: ' . $destino);
    exit;
}

function valorPost($nombre)
{
    $valor = $_POST[$nombre] ?? '';
    return is_string($valor) ? $valor : '';
}

// Cargar los datos actuales del usuario desde la base de datos.
$consulta = $conexion->prepare(
    'SELECT nombre, correo, contrasena_hash
     FROM usuarios
     WHERE id = ?
     LIMIT 1'
);
$consulta->bind_param('i', $usuarioId);
$consulta->execute();
$consulta->bind_result($nombreUsuario, $correoUsuario, $hashActual);

$usuarioEncontrado = $consulta->fetch();
$consulta->close();

if (!$usuarioEncontrado) {
    destruirSesionYRedirigir('login.php');
}

// Mantener los datos de sesión sincronizados con la base de datos.
$_SESSION['nombre_usuario'] = $nombreUsuario;
$_SESSION['correo_usuario'] = $correoUsuario;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenRecibido = valorPost('csrf_token');
    $accion = valorPost('accion');

    if (
        $tokenRecibido === '' ||
        !hash_equals($_SESSION['csrf_cuenta'], $tokenRecibido)
    ) {
        redirigirConMensaje(
            'danger',
            'No se pudo validar el formulario. Recarga la página e inténtalo de nuevo.'
        );
    }

    if ($accion === 'cerrar_sesion') {
        destruirSesionYRedirigir('index.php');
    }

    try {
        if ($accion === 'cambiar_contrasena') {
            $contrasenaActual = valorPost('contrasena_actual');
            $contrasenaNueva = valorPost('contrasena_nueva');
            $confirmacion = valorPost('confirmar_contrasena');

            $longitudNueva = function_exists('mb_strlen')
                ? mb_strlen($contrasenaNueva, 'UTF-8')
                : strlen($contrasenaNueva);

            if (!password_verify($contrasenaActual, $hashActual)) {
                redirigirConMensaje('danger', 'La contraseña actual no es correcta.');
            }

            if ($longitudNueva < 8) {
                redirigirConMensaje(
                    'danger',
                    'La nueva contraseña debe tener al menos 8 caracteres.'
                );
            }

            if (strlen($contrasenaNueva) > 72) {
                redirigirConMensaje(
                    'danger',
                    'La contraseña nueva es demasiado larga. Usa un máximo de 72 bytes.'
                );
            }

            if ($contrasenaNueva !== $confirmacion) {
                redirigirConMensaje(
                    'danger',
                    'La nueva contraseña y su confirmación no coinciden.'
                );
            }

            $nuevoHash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);

            $actualizar = $conexion->prepare(
                'UPDATE usuarios
                 SET contrasena_hash = ?
                 WHERE id = ?'
            );
            $actualizar->bind_param('si', $nuevoHash, $usuarioId);
            $actualizar->execute();
            $actualizar->close();

            session_regenerate_id(true);

            redirigirConMensaje(
                'success',
                'Tu contraseña se ha cambiado correctamente.'
            );
        }

        if ($accion === 'eliminar_cuenta') {
            $contrasenaActual = valorPost('contrasena_actual');
            $confirmacion = valorPost('confirmacion_eliminar');

            if (!password_verify($contrasenaActual, $hashActual)) {
                redirigirConMensaje('danger', 'La contraseña actual no es correcta.');
            }

            if ($confirmacion !== 'ELIMINAR') {
                redirigirConMensaje(
                    'danger',
                    'Escribe ELIMINAR para confirmar la eliminación de la cuenta.'
                );
            }

            $eliminar = $conexion->prepare(
                'DELETE FROM usuarios WHERE id = ?'
            );
            $eliminar->bind_param('i', $usuarioId);
            $eliminar->execute();
            $filasEliminadas = $eliminar->affected_rows;
            $eliminar->close();

            if ($filasEliminadas !== 1) {
                redirigirConMensaje(
                    'danger',
                    'No se pudo eliminar la cuenta. Inténtalo de nuevo.'
                );
            }

            destruirSesionYRedirigir('index.php');
        }

        redirigirConMensaje('danger', 'La acción solicitada no es válida.');
    } catch (mysqli_sql_exception $e) {
        redirigirConMensaje(
            'danger',
            'No se pudo completar la operación. Inténtalo de nuevo más tarde.'
        );
    }
}

$mensaje = $_SESSION['flash_cuenta'] ?? null;
unset($_SESSION['flash_cuenta']);

$csrfSeguro = htmlspecialchars(
    $_SESSION['csrf_cuenta'],
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Mi cuenta - Mi Tienda</title>

    <link rel="icon" type="image/x-icon" href="assets/favicon.ico" />
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css"
        rel="stylesheet"
    />
    <link href="css/styles.css" rel="stylesheet" />
</head>

<body class="bg-light">
    <nav class="navbar navbar-light bg-white border-bottom">
        <div class="container px-4 px-lg-5">
            <a class="navbar-brand" href="index.php">Mi Tienda</a>
            <div class="d-flex align-items-center gap-2">
                <?php selectorIdioma(); ?>
                <a class="btn btn-outline-dark" href="index.php">Volver a la tienda</a>
            </div>
        </div>
    </nav>

    <main class="container px-4 px-lg-5 py-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h2 mb-1">Mi cuenta</h1>
                <p class="text-muted mb-0">
                    Hola, <?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>.
                </p>
            </div>

            <form action="cuenta.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfSeguro ?>" />
                <input type="hidden" name="accion" value="cerrar_sesion" />
                <button class="btn btn-outline-dark" type="submit">
                    <i class="bi bi-box-arrow-right me-1"></i>
                    Cerrar sesión
                </button>
            </form>
        </div>

        <?php if ($mensaje !== null): ?>
            <div
                class="alert alert-<?= htmlspecialchars($mensaje['tipo'], ENT_QUOTES, 'UTF-8') ?>"
                role="alert"
            >
                <?= htmlspecialchars($mensaje['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Datos de la cuenta</h2>
                <p class="mb-2">
                    <strong>Nombre:</strong>
                    <?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>
                </p>
                <p class="mb-0">
                    <strong>Correo electrónico:</strong>
                    <?= htmlspecialchars($correoUsuario, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </section>

        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Cambiar contraseña</h2>
                <p class="text-muted">
                    Escribe tu contraseña actual y elige una nueva de al menos 8 caracteres.
                </p>

                <form action="cuenta.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $csrfSeguro ?>" />
                    <input type="hidden" name="accion" value="cambiar_contrasena" />

                    <div class="mb-3">
                        <label for="contrasena_actual_cambio" class="form-label">
                            Contraseña actual
                        </label>
                        <input
                            class="form-control"
                            type="password"
                            id="contrasena_actual_cambio"
                            name="contrasena_actual"
                            autocomplete="current-password"
                            required
                        />
                    </div>

                    <div class="mb-3">
                        <label for="contrasena_nueva" class="form-label">
                            Nueva contraseña
                        </label>
                        <input
                            class="form-control"
                            type="password"
                            id="contrasena_nueva"
                            name="contrasena_nueva"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        />
                    </div>

                    <div class="mb-3">
                        <label for="confirmar_contrasena" class="form-label">
                            Confirmar nueva contraseña
                        </label>
                        <input
                            class="form-control"
                            type="password"
                            id="confirmar_contrasena"
                            name="confirmar_contrasena"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        />
                    </div>

                    <button class="btn btn-dark" type="submit">
                        Cambiar contraseña
                    </button>
                </form>
            </div>
        </section>

        <section class="card border-danger shadow-sm">
            <div class="card-body">
                <h2 class="h5 text-danger">Eliminar cuenta</h2>
                <p class="text-muted">
                    Esta acción es permanente. Para confirmar, introduce tu contraseña actual
                    y escribe <strong>ELIMINAR</strong>.
                </p>

                <form
                    action="cuenta.php"
                    method="post"
                    onsubmit="return confirm('¿Seguro que quieres eliminar tu cuenta? Esta acción no se puede deshacer.');"
                >
                    <input type="hidden" name="csrf_token" value="<?= $csrfSeguro ?>" />
                    <input type="hidden" name="accion" value="eliminar_cuenta" />

                    <div class="mb-3">
                        <label for="contrasena_actual_eliminar" class="form-label">
                            Contraseña actual
                        </label>
                        <input
                            class="form-control"
                            type="password"
                            id="contrasena_actual_eliminar"
                            name="contrasena_actual"
                            autocomplete="current-password"
                            required
                        />
                    </div>

                    <div class="mb-3">
                        <label for="confirmacion_eliminar" class="form-label">
                            Escribe ELIMINAR para confirmar
                        </label>
                        <input
                            class="form-control"
                            type="text"
                            id="confirmacion_eliminar"
                            name="confirmacion_eliminar"
                            autocomplete="off"
                            required
                        />
                    </div>

                    <button class="btn btn-danger" type="submit">
                        Eliminar mi cuenta
                    </button>
                </form>
            </div>
        </section>
    </main>

    
    <?php include 'footer.php'; ?>
</body>
</html>