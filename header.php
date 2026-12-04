<?php
// ESTE ES EL ÚNICO HEADER: cambia aquí el título, el menú y la información del usuario.
require_once __DIR__ . '/funciones.php'; // Recupera la sesión si la página todavía no la había iniciado.
$usuario = $_SESSION['usuario'] ?? null; // Será null si el visitante no ha iniciado sesión.
?>
<!DOCTYPE html> <!-- Declara que usamos HTML5. -->
<html lang="es"> <!-- Indica que la interfaz está escrita en español. -->
<head> <!-- Abre la configuración del documento. -->
    <meta charset="UTF-8"> <!-- Permite mostrar correctamente tildes y eñes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Adapta la página a la pantalla. -->
    <title><?= e($titulo ?? 'Clash Royale · Mazos') ?></title> <!-- Cada página puede definir su propio título. -->
    <link rel="stylesheet" href="estilo.css"> <!-- Carga el único archivo de estilos. -->
</head> <!-- Termina la configuración. -->
<body> <!-- Comienza el contenido visible. -->
<header> <!-- Esta cabecera se comparte entre todas las páginas con contenido. -->
    <strong><a href="<?= $usuario ? 'acces.php' : 'login.php' ?>">Clash Royale · Mazos</a></strong> <!-- El nombre lleva al inicio adecuado. -->
    <?php if ($usuario): // Muestra las opciones privadas cuando hay una sesión. ?>
        <p><?= e($usuario['nombre']) ?> · <?= e($usuario['email']) ?> · Rol: <?= e($usuario['rol']) ?></p> <!-- Identifica al usuario y su rol. -->
        <nav aria-label="Menú principal"> <!-- Agrupa los enlaces de navegación. -->
            <a href="acces.php">Inicio</a> <!-- Vuelve al panel personal. -->
            <a href="cartas.php"><?= es_admin() ? 'Gestionar cartas' : 'Ver cartas' ?></a> <!-- Cambia el texto según el rol. -->
            <a href="mazos.php">Mis mazos</a> <!-- Abre el CRUD de los mazos del usuario. -->
            <form method="post" action="logout.php" class="en-linea"> <!-- Cierra la sesión mediante POST. -->
                <?php campo_csrf(); // Añade la clave de seguridad del formulario. ?>
                <button type="submit">Cerrar sesión</button> <!-- Envía la petición de salida. -->
            </form> <!-- Termina el formulario de salida. -->
        </nav> <!-- Termina el menú privado. -->
    <?php else: // Muestra opciones públicas si el visitante todavía no ha entrado. ?>
        <nav aria-label="Menú público"><a href="login.php">Entrar</a><a href="registro.php">Registrarse</a></nav> <!-- Permite entrar o crear cuenta. -->
    <?php endif; // Termina la elección del menú. ?>
</header> <!-- Termina la única cabecera de la aplicación. -->
<main> <!-- Abre el contenido; cada página cerrará main, body y html al terminar. -->
<?php if (isset($_SESSION['aviso'])): // Comprueba si la operación anterior dejó un mensaje. ?>
    <p class="aviso" role="status"><?= e($_SESSION['aviso']) ?></p> <!-- Muestra la confirmación del último cambio. -->
    <?php unset($_SESSION['aviso']); // Borra el aviso para que no reaparezca al recargar. ?>
<?php endif; // Termina el bloque de avisos. ?>
