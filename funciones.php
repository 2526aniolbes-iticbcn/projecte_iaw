<?php
// AYUDAS COMUNES: las páginas incluyen este archivo antes de mostrar HTML.
require_once __DIR__ . '/config.php'; // Carga la configuración una sola vez.
ini_set('session.use_strict_mode', '1'); // Rechaza identificadores de sesión inventados.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']); // Protege la cookie de sesión.
session_start(); // Inicia o recupera la sesión al principio de cada página que nos incluye.
date_default_timezone_set('Europe/Madrid'); // Usa la hora local para la fecha del formulario.
header('Cache-Control: no-store'); // Evita guardar páginas privadas en la caché del navegador.
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32)); // Crea una clave para comprobar los formularios.

function redirigir($pagina) { // Envía al navegador a otra página de la aplicación.
    header('Location: ' . $pagina, true, 303); // El código 303 convierte el siguiente acceso en GET.
    exit; // Detiene el código para que no continúe después de redirigir.
}

function fallo($codigo, $volver = 'acces.php') { // Lleva todos los errores controlados a error.php.
    $_SESSION['volver_error'] = $volver; // Recuerda la página a la que podrá regresar el usuario.
    redirigir('error.php?codigo=' . rawurlencode($codigo)); // Envía solo un código; el mensaje está en error.php.
}

set_exception_handler(function ($error) { // Captura también errores inesperados de PHP o MySQL.
    error_log((string) $error); // Guarda el detalle técnico en el registro del servidor.
    if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) { // Detecta un valor UNIQUE repetido.
        fallo('duplicado'); // Muestra un mensaje legible si dos guardados coinciden.
    }
    if ($error instanceof mysqli_sql_exception && in_array($error->getCode(), [1451, 1452], true)) { // Detecta conflictos de claves foráneas.
        fallo('relacion'); // Explica que hay datos relacionados o que una relación ya no existe.
    }
    fallo('servidor'); // Muestra un error general sin publicar contraseñas ni consultas SQL.
});

function db() { // Abre una única conexión MySQL por petición, solo cuando hace falta.
    static $conexion = null; // Conserva la conexión para las siguientes llamadas de esta página.
    if ($conexion === null) { // Conecta únicamente la primera vez.
        try { // Permite mostrar error.php aunque la conexión falle.
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Convierte errores MySQL en excepciones.
            $conexion = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT); // Conecta con los datos de config.php.
            mysqli_set_charset($conexion, 'utf8mb4'); // Admite tildes y otros caracteres Unicode.
        } catch (Throwable $error) { // Captura una base de datos ausente o credenciales incorrectas.
            error_log((string) $error); // Guarda el motivo técnico para poder revisarlo.
            fallo('conexion', 'login.php'); // Muestra instrucciones sin necesitar otra conexión.
        }
    }
    return $conexion; // Devuelve la conexión que usarán las consultas.
}

function consulta($sql, $tipos = '', $datos = []) { // Ejecuta una consulta preparada y evita repetir código.
    $sentencia = mysqli_prepare(db(), $sql); // Prepara el SQL; los signos ? reservan los valores.
    if ($tipos !== '') { // Enlaza parámetros únicamente cuando la consulta los necesita.
        mysqli_stmt_bind_param($sentencia, $tipos, ...$datos); // s = texto, i = entero; ... separa los valores del array.
    }
    mysqli_stmt_execute($sentencia); // Ejecuta el SQL con sus parámetros separados.
    $resultado = mysqli_stmt_get_result($sentencia); // Obtiene filas en SELECT; devuelve false en INSERT, UPDATE y DELETE.
    mysqli_stmt_close($sentencia); // Libera la sentencia; las filas obtenidas siguen disponibles.
    return $resultado; // Permite leer el resultado con mysqli_fetch_assoc o mysqli_fetch_all.
}

function e($valor) { // Prepara un valor antes de escribirlo dentro del HTML.
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); // Evita que un texto guardado se ejecute como HTML o JavaScript.
}

function texto($valor) { // Lee un campo de texto de forma previsible.
    if (!is_string($valor)) { // Rechaza arrays enviados donde se esperaba un texto.
        fallo('datos'); // Informa de que el formulario contiene datos incorrectos.
    }
    return trim($valor); // Quita espacios al principio y al final; no se usa para contraseñas.
}

function largo($valor) { // Cuenta caracteres completos, de modo que una letra con tilde cuente como una.
    $cantidad = preg_match_all('/./us', $valor); // u reconoce Unicode y s incluye los saltos de línea.
    if ($cantidad === false) { // Detecta un texto que no esté codificado correctamente en UTF-8.
        fallo('datos'); // Rechaza caracteres malformados antes de enviarlos a MySQL.
    }
    return $cantidad; // Devuelve la longitud que se compara con maxlength y VARCHAR.
}

function id_valido($valor) { // Comprueba los identificadores recibidos por GET o POST.
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); // Solo acepta enteros positivos.
    if ($id === false) { // Rechaza cero, negativos, decimales, texto y arrays.
        fallo('id'); // Muestra el mensaje de identificador incorrecto.
    }
    return (int) $id; // Devuelve el identificador convertido en entero.
}

function proteger() { // Es el control de acceso de todas las páginas privadas.
    if (!isset($_SESSION['usuario'])) { // Comprueba que antes se haya iniciado sesión.
        redirigir('login.php'); // Pide el login cuando no hay usuario identificado.
    }
}

function es_admin() { // Comprueba el rol guardado en el servidor durante el login.
    return isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin'; // Devuelve true solo para el administrador.
}

function solo_admin() { // Protege las operaciones que modifican el catálogo de cartas.
    proteger(); // Primero exige una sesión válida.
    if (!es_admin()) { // Después comprueba el permiso; ocultar botones no sería suficiente.
        fallo('permiso'); // Impide que un jugador modifique cartas enviando un POST manual.
    }
}

function validar_post() { // Se llama antes de cualquier cambio, incluido el logout.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // No permite modificar datos mediante enlaces GET.
        fallo('metodo'); // Informa de que debe utilizarse el formulario correspondiente.
    }
    $token = $_POST['csrf'] ?? ''; // Recoge la clave oculta del formulario.
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) { // Compara la clave con la guardada en sesión.
        fallo('csrf'); // Detiene formularios ajenos o abiertos antes de cambiar de sesión.
    }
}

function campo_csrf() { // Añade el mismo campo de seguridad a los formularios POST.
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; // La clave se envía sin mostrar un campo editable.
}

function exito($mensaje, $pagina) { // Finaliza un cambio con un aviso y una redirección.
    $_SESSION['aviso'] = $mensaje; // Guarda un mensaje para mostrarlo una sola vez en el header.
    redirigir($pagina); // Evita repetir el INSERT si después se recarga la página.
}
