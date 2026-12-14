<?php
/*
 * idioma.php
 * Selector de idioma gestionado con una COOKIE + traducción automática
 * de toda la página con el traductor de Google (Google Website Translator).
 *
 * El contenido original de la web está en español. Al elegir otro idioma:
 *   1. Se guarda la cookie 'idioma' (nuestra) con el idioma elegido.
 *   2. Se guarda la cookie 'googtrans' (la que lee Google) con "/es/xx".
 *   3. Al cargar la página, el script de Google traduce TODO el contenido
 *      (menús, productos, descripciones, formularios, footer...).
 *
 * Uso:
 *   - Al principio de cada página (antes de cualquier salida HTML):
 *         require_once 'idioma.php';
 *   - En la etiqueta <html>:   <html lang="<?= htmlspecialchars($idiomaActual) ?>">
 *   - Donde quieras el desplegable:   <?php selectorIdioma(); ?>
 *   - Justo antes de </body> (ya está en footer.php):   <?php scriptTraductor(); ?>
 */

// Idiomas disponibles: código => nombre que se muestra (el español es el original)
$idiomasDisponibles = [
    'es' => 'Español',
    'en' => 'English',
    'fr' => 'Français',
    'de' => 'Deutsch',
    'it' => 'Italiano',
    'pt' => 'Português',
];
$idiomaOriginal = 'es';

// 1. ¿Ha elegido idioma? (?lang=xx) -> guardar cookies y volver a la misma página
if (isset($_GET['lang']) && is_string($_GET['lang']) && isset($idiomasDisponibles[$_GET['lang']])) {
    $elegido = $_GET['lang'];
    $opciones = ['expires' => time() + 60 * 60 * 24 * 365, 'path' => '/', 'samesite' => 'Lax'];

    setcookie('idioma', $elegido, $opciones);

    if ($elegido === $idiomaOriginal) {
        // Español: se borra la cookie de Google y la web vuelve al original
        setcookie('googtrans', '', ['expires' => time() - 3600, 'path' => '/']);
    } else {
        // Formato que entiende Google: /idioma_original/idioma_destino
        // setrawcookie: Google espera el valor tal cual (/es/en), sin codificar las barras
        setrawcookie('googtrans', "/$idiomaOriginal/$elegido", $opciones);
    }

    // Redirigimos a la misma URL sin ?lang= (así no se repite al recargar)
    $parametros = $_GET;
    unset($parametros['lang']);
    $destino = strtok($_SERVER['REQUEST_URI'], '?');
    if ($parametros) {
        $destino .= '?' . http_build_query($parametros);
    }
    header('Location: ' . $destino);
    exit;
}

// 2. Idioma actual: el de la cookie (si es válido) o el original
$idiomaActual = $_COOKIE['idioma'] ?? $idiomaOriginal;
if (!is_string($idiomaActual) || !isset($idiomasDisponibles[$idiomaActual])) {
    $idiomaActual = $idiomaOriginal;
}

/**
 * Selector de idioma (un <select>). Al cambiarlo se va a ?lang=xx, que guarda la cookie.
 * Es un <select> normal (no un desplegable de Bootstrap) para que funcione también en
 * las páginas que no cargan el JavaScript de Bootstrap (login, cuenta, carrito).
 * Lleva class="notranslate" para que Google no traduzca los nombres de los idiomas.
 */
function selectorIdioma(): void
{
    global $idiomasDisponibles, $idiomaActual;

    // Mantiene el resto de parámetros de la URL (?p=tienda&tipo=ofertas...)
    $base = strtok($_SERVER['REQUEST_URI'], '?');
    ?>
    <label class="visually-hidden" for="selector-idioma">Idioma</label>
    <select id="selector-idioma" class="form-select notranslate" translate="no"
            style="width: auto;" onchange="window.location.href = this.value;">
        <?php foreach ($idiomasDisponibles as $codigo => $nombre): ?>
            <?php
            $parametros = $_GET;
            $parametros['lang'] = $codigo;
            $url = $base . '?' . http_build_query($parametros);
            ?>
            <option value="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $codigo === $idiomaActual ? 'selected' : '' ?>>
                <?= htmlspecialchars($nombre) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
}

/**
 * Carga el traductor de Google y oculta su barra y su desplegable (usamos el nuestro).
 * Solo se carga si el idioma elegido no es el original.
 */
function scriptTraductor(): void
{
    global $idiomaActual, $idiomaOriginal, $idiomasDisponibles;

    if ($idiomaActual === $idiomaOriginal) {
        return;
    }
    $incluidos = implode(',', array_keys($idiomasDisponibles));
    ?>
    <!-- Traductor de Google (oculto): traduce la página según la cookie 'googtrans' -->
    <style>
        #google_translate_element { display: none; }
        .goog-te-banner-frame, .skiptranslate > iframe { display: none !important; }
        body { top: 0 !important; }
        .goog-text-highlight { background: none !important; box-shadow: none !important; }
    </style>
    <div id="google_translate_element"></div>
    <script>
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: '<?= $idiomaOriginal ?>',
                includedLanguages: '<?= $incluidos ?>',
                autoDisplay: false
            }, 'google_translate_element');
        }
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
    <?php
}