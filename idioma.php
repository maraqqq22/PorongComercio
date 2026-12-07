<?php
// idioma.php
$idiomasDisponibles = ['es' => 'Español', 'en' => 'English'];
$idiomaPorDefecto = 'es';

// Si llega ?lang=xx y es válido, lo guardamos en una cookie
if (isset($_GET['lang']) && isset($idiomasDisponibles[$_GET['lang']])) {
    setcookie('lang', $_GET['lang'], [
        'expires'  => time() + 60 * 60 * 24 * 365,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
    $_COOKIE['lang'] = $_GET['lang'];
}

$lang = $_COOKIE['lang'] ?? $idiomaPorDefecto;
if (!isset($idiomasDisponibles[$lang])) {
    $lang = $idiomaPorDefecto;
}

// El español es el idioma base: no necesita diccionario
$traducciones = ($lang === 'es') ? [] : require __DIR__ . "/lang/$lang.php";

// Textos fijos de la web: devuelve la traducción o, si no existe, el texto original.
function translate(string $texto): string {
    global $traducciones;
    return $traducciones[$texto] ?? $texto;
}

// URL de la página actual cambiando solo el idioma
function urlIdioma(string $codigo): string {
    $params = $_GET;
    $params['lang'] = $codigo;
    return 'index.php?' . http_build_query($params);
}

/* =====================================================================
 * TRADUCCIÓN AUTOMÁTICA DEL CONTENIDO DE LA BASE DE DATOS
 * Traduce con la API de MyMemory y guarda el resultado en las tablas
 * productos_traducciones / categorias_traducciones (database/traducciones.sql).
 * Cada texto se traduce UNA sola vez; después sale de la base de datos.
 * ===================================================================== */

// Un email válido sube el límite diario gratuito de MyMemory
define('TRAD_EMAIL', 'tu-correo@ejemplo.com');

/**
 * Traduce un texto del español al idioma destino.
 * Devuelve null si falla (sin internet, cuota agotada...), para no guardar nada.
 */
function traducirTexto(string $texto, string $destino): ?string {
    static $apiCaida = false;      // si falla una vez, no se insiste en esta visita
    if ($apiCaida || !function_exists('curl_init')) {
        return null;
    }
    if (trim($texto) === '') {
        return '';
    }

    // MyMemory admite ~500 bytes por petición: troceamos por frases
    $trozos = [];
    $actual = '';
    foreach (preg_split('/(?<=[.!?])\s+/u', $texto) as $frase) {
        if ($actual !== '' && strlen($actual) + strlen($frase) + 1 > 450) {
            $trozos[] = $actual;
            $actual = $frase;
        } else {
            $actual = ($actual === '') ? $frase : "$actual $frase";
        }
    }
    if ($actual !== '') {
        $trozos[] = $actual;
    }

    $resultado = [];
    foreach ($trozos as $trozo) {
        $url = 'https://api.mymemory.translated.net/get?' . http_build_query([
            'q' => $trozo, 'langpair' => "es|$destino", 'de' => TRAD_EMAIL,
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
        $resp = curl_exec($ch);
        curl_close($ch);

        $datos = $resp ? json_decode($resp, true) : null;
        $traducido = $datos['responseData']['translatedText'] ?? '';

        // Fallo o aviso de cuota agotada (llega como respuesta normal): no se guarda
        if (!$datos || ($datos['responseStatus'] ?? 0) != 200
            || $traducido === '' || stripos($traducido, 'MYMEMORY WARNING') !== false) {
            $apiCaida = true;
            return null;
        }
        $resultado[] = $traducido;
    }

    return implode(' ', $resultado);
}

/**
 * Traduce nombre y descripción de un producto y los guarda en la BBDD.
 * Devuelve [nombre, descripcion] en el idioma pedido, o los originales si falla.
 */
function traducirProducto(mysqli $conexion, int $id, string $nombre, ?string $descripcion, string $lang): array {
    $nombreTrad = traducirTexto($nombre, $lang);
    $descTrad = traducirTexto((string) $descripcion, $lang);

    if ($nombreTrad === null || $nombreTrad === '' || $descTrad === null) {
        return [$nombre, $descripcion];   // se reintentará en la próxima visita
    }

    try {
        $stmt = $conexion->prepare(
            "INSERT IGNORE INTO productos_traducciones (id_producto, idioma, nombre, descripcion)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("isss", $id, $lang, $nombreTrad, $descTrad);
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        // Si no se puede guardar, igualmente se muestra la traducción esta vez
    }

    return [$nombreTrad, $descTrad];
}

/**
 * Traduce el nombre de una categoría y lo guarda en la BBDD.
 */
function traducirCategoria(mysqli $conexion, int $id, string $nombre, string $lang): string {
    $trad = traducirTexto($nombre, $lang);
    if ($trad === null || $trad === '') {
        return $nombre;
    }

    try {
        $stmt = $conexion->prepare(
            "INSERT IGNORE INTO categorias_traducciones (id_categoria, idioma, nombre)
             VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iss", $id, $lang, $trad);
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        // Ver comentario anterior
    }

    return $trad;
}
