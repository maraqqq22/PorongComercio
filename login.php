<?php
session_start();
require_once 'idioma.php';

// Si ya inició sesión, llevarlo a la tienda.
if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'conexion.php';

$modo = $_GET['modo'] ?? 'login';
if (!is_string($modo) || !in_array($modo, ['login', 'registro'], true)) {
    $modo = 'login';
}

$mensaje = '';
$tipoMensaje = 'danger';
$nombreFormulario = '';
$correoFormulario = '';

if (empty($_SESSION['token_login'])) {
    $_SESSION['token_login'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $modoPublicado = $_POST['modo'] ?? 'login';
    $modo = is_string($modoPublicado) && $modoPublicado === 'registro'
        ? 'registro'
        : 'login';

    $tokenRecibido = $_POST['token_login'] ?? '';

    if (
        !is_string($tokenRecibido) ||
        !hash_equals($_SESSION['token_login'], $tokenRecibido)
    ) {
        $mensaje = 'No se pudo validar el formulario. Recarga la página e inténtalo de nuevo.';
    } else {
        $correoEntrada = $_POST['correo'] ?? '';
        $contrasenaEntrada = $_POST['contrasena'] ?? '';

        $correo = is_string($correoEntrada)
            ? strtolower(trim($correoEntrada))
            : '';

        $contrasena = is_string($contrasenaEntrada)
            ? $contrasenaEntrada
            : '';

        $correoFormulario = $correo;

        if ($modo === 'registro') {
            $nombreEntrada = $_POST['nombre'] ?? '';
            $confirmacionEntrada = $_POST['confirmar_contrasena'] ?? '';

            $nombre = is_string($nombreEntrada)
                ? trim($nombreEntrada)
                : '';

            $confirmacion = is_string($confirmacionEntrada)
                ? $confirmacionEntrada
                : '';

            $nombreFormulario = $nombre;

            $longitudNombre = function_exists('mb_strlen')
                ? mb_strlen($nombre, 'UTF-8')
                : strlen($nombre);

            $longitudContrasena = function_exists('mb_strlen')
                ? mb_strlen($contrasena, 'UTF-8')
                : strlen($contrasena);

            if ($longitudNombre < 2 || $longitudNombre > 100) {
                $mensaje = 'El nombre debe tener entre 2 y 100 caracteres.';
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $mensaje = 'Introduce un correo electrónico válido.';
            } elseif ($longitudContrasena < 8) {
                $mensaje = 'La contraseña debe tener al menos 8 caracteres.';
            } elseif (strlen($contrasena) > 72) {
                $mensaje = 'La contraseña es demasiado larga. Usa un máximo de 72 bytes.';
            } elseif ($contrasena !== $confirmacion) {
                $mensaje = 'Las contraseñas no coinciden.';
            } else {
                try {
                    $hash = password_hash($contrasena, PASSWORD_DEFAULT);

                    $consulta = $conexion->prepare(
                        'INSERT INTO usuarios (nombre, correo, contrasena_hash)
                         VALUES (?, ?, ?)'
                    );
                    $consulta->bind_param('sss', $nombre, $correo, $hash);
                    $consulta->execute();

                    $idUsuario = $conexion->insert_id;
                    $consulta->close();

                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = $idUsuario;
                    $_SESSION['nombre_usuario'] = $nombre;
                    $_SESSION['correo_usuario'] = $correo;

                    header('Location: cuenta.php');
                    exit;
                } catch (mysqli_sql_exception $e) {
                    if ((int) $e->getCode() === 1062) {
                        $mensaje = 'Ya existe una cuenta registrada con ese correo.';
                    } else {
                        $mensaje = 'No se pudo crear la cuenta. Inténtalo de nuevo más tarde.';
                    }
                }
            }
        } else {
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
                $mensaje = 'El correo o la contraseña no son correctos.';
            } else {
                try {
                    $consulta = $conexion->prepare(
                        'SELECT id, nombre, correo, contrasena_hash
                         FROM usuarios
                         WHERE correo = ?
                         LIMIT 1'
                    );
                    $consulta->bind_param('s', $correo);
                    $consulta->execute();
                    $consulta->bind_result(
                        $idUsuario,
                        $nombreUsuario,
                        $correoUsuario,
                        $hashGuardado
                    );

                    $usuarioEncontrado = $consulta->fetch();
                    $consulta->close();

                    if ($usuarioEncontrado && password_verify($contrasena, $hashGuardado)) {
                        session_regenerate_id(true);
                        $_SESSION['usuario_id'] = $idUsuario;
                        $_SESSION['nombre_usuario'] = $nombreUsuario;
                        $_SESSION['correo_usuario'] = $correoUsuario;

                        header('Location: index.php');
                        exit;
                    }

                    $mensaje = 'El correo o la contraseña no son correctos.';
                } catch (mysqli_sql_exception $e) {
                    $mensaje = 'No se pudo iniciar sesión. Inténtalo de nuevo más tarde.';
                }
            }
        }
    }

    if ($mensaje !== '') {
        $_SESSION['token_login'] = bin2hex(random_bytes(32));
    }
}

$tokenFormulario = htmlspecialchars(
    $_SESSION['token_login'],
    ENT_QUOTES,
    'UTF-8'
);

$nombreSeguro = htmlspecialchars($nombreFormulario, ENT_QUOTES, 'UTF-8');
$correoSeguro = htmlspecialchars($correoFormulario, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($idiomaActual) ?>">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>
        <?= $modo === 'registro' ? 'Crear cuenta' : 'Iniciar sesión' ?> - Mi Tienda
    </title>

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
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h3 mb-4">
                            <?= $modo === 'registro' ? 'Crear cuenta' : 'Iniciar sesión' ?>
                        </h1>

                        <ul class="nav nav-tabs mb-4">
                            <li class="nav-item">
                                <a
                                    class="nav-link <?= $modo === 'login' ? 'active' : '' ?>"
                                    href="login.php?modo=login"
                                    <?= $modo === 'login' ? 'aria-current="page"' : '' ?>
                                >Iniciar sesión</a>
                            </li>
                            <li class="nav-item">
                                <a
                                    class="nav-link <?= $modo === 'registro' ? 'active' : '' ?>"
                                    href="login.php?modo=registro"
                                    <?= $modo === 'registro' ? 'aria-current="page"' : '' ?>
                                >Crear cuenta</a>
                            </li>
                        </ul>

                        <?php if ($mensaje !== ''): ?>
                            <div class="alert alert-<?= htmlspecialchars($tipoMensaje, ENT_QUOTES, 'UTF-8') ?>" role="alert">
                                <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form action="login.php?modo=<?= htmlspecialchars($modo, ENT_QUOTES, 'UTF-8') ?>" method="post">
                            <input type="hidden" name="token_login" value="<?= $tokenFormulario ?>" />
                            <input type="hidden" name="modo" value="<?= htmlspecialchars($modo, ENT_QUOTES, 'UTF-8') ?>" />

                            <?php if ($modo === 'registro'): ?>
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre</label>
                                    <input
                                        class="form-control"
                                        type="text"
                                        id="nombre"
                                        name="nombre"
                                        maxlength="100"
                                        autocomplete="name"
                                        value="<?= $nombreSeguro ?>"
                                        required
                                    />
                                </div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="correo" class="form-label">Correo electrónico</label>
                                <input
                                    class="form-control"
                                    type="email"
                                    id="correo"
                                    name="correo"
                                    maxlength="254"
                                    autocomplete="email"
                                    value="<?= $correoSeguro ?>"
                                    required
                                />
                            </div>

                            <div class="mb-3">
                                <label for="contrasena" class="form-label">Contraseña</label>
                                <input
                                    class="form-control"
                                    type="password"
                                    id="contrasena"
                                    name="contrasena"
                                    autocomplete="<?= $modo === 'registro' ? 'new-password' : 'current-password' ?>"
                                    required
                                />
                                <?php if ($modo === 'registro'): ?>
                                    <div class="form-text">Debe tener al menos 8 caracteres.</div>
                                <?php endif; ?>
                            </div>

                            <?php if ($modo === 'registro'): ?>
                                <div class="mb-3">
                                    <label for="confirmar_contrasena" class="form-label">
                                        Confirmar contraseña
                                    </label>
                                    <input
                                        class="form-control"
                                        type="password"
                                        id="confirmar_contrasena"
                                        name="confirmar_contrasena"
                                        autocomplete="new-password"
                                        required
                                    />
                                </div>
                            <?php endif; ?>

                            <button class="btn btn-dark w-100" type="submit">
                                <?= $modo === 'registro' ? 'Crear cuenta' : 'Iniciar sesión' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
</body>
</html>