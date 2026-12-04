<?php
// INICIO: el administrador y el jugador ven opciones y textos diferentes.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión y carga las funciones comunes.
proteger(); // Redirige al login si no hay un usuario identificado.
$totalCartas = mysqli_fetch_assoc(consulta('SELECT COUNT(*) AS total FROM cartas'))['total']; // Cuenta las cartas del catálogo.
$misMazos = mysqli_fetch_assoc(consulta('SELECT COUNT(*) AS total FROM mazos WHERE usuario_id = ?', 'i', [$_SESSION['usuario']['id']]))['total']; // Cuenta solamente los mazos de esta cuenta.
if (es_admin()) { // Reserva esta estadística global al rol administrador.
    $totalUsuarios = mysqli_fetch_assoc(consulta('SELECT COUNT(*) AS total FROM usuarios'))['total']; // Obtiene cuántas cuentas hay registradas.
}
$titulo = 'Inicio · Clash Royale'; // Define el título del panel.
require __DIR__ . '/header.php'; // Muestra la cabecera con el nombre y el rol del usuario.
?>
<h1><?= es_admin() ? 'Panel del administrador' : 'Tu colección de mazos' ?></h1> <!-- Cambia el contenido principal según el rol. -->
<p class="panel">Cartas disponibles: <strong><?= e($totalCartas) ?></strong> · Mis mazos: <strong><?= e($misMazos) ?></strong></p> <!-- Muestra dos estadísticas calculadas. -->
<?php if (es_admin()): // Ofrece funciones específicas al administrador. ?>
    <p>Hay <?= e($totalUsuarios) ?> usuarios registrados. Puedes crear, editar y eliminar cartas del catálogo.</p> <!-- Explica el permiso adicional del administrador. -->
    <p><a class="boton" href="cartas.php">Gestionar cartas</a></p> <!-- Abre el primer CRUD completo. -->
<?php else: // Muestra la información específica de los jugadores. ?>
    <p>Busca cartas por nombre o tipo y crea tus propios mazos. Cada mazo contiene 8 cartas diferentes.</p> <!-- Explica las acciones disponibles para el jugador. -->
    <p><a class="boton" href="cartas.php">Consultar cartas</a></p> <!-- Permite leer el catálogo sin modificarlo. -->
<?php endif; // Termina el contenido diferenciado por rol. ?>
<p><a class="boton" href="mazos.php">Crear y gestionar mis mazos</a></p> <!-- Los dos roles pueden gestionar sus propios mazos. -->
</main></body></html> <!-- Cierra el documento iniciado en header.php. -->
