<?php
// REGISTRO: cualquier cuenta nueva recibe el rol jugador, nunca el rol admin.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión y carga las ayudas antes del HTML.
if (isset($_SESSION['usuario'])) { // Evita registrar otra cuenta mientras ya se está identificado.
    redirigir('acces.php'); // Lleva al usuario a su panel.
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Procesa el formulario solamente cuando se envía.
    validar_post(); // Comprueba que el formulario pertenece a la sesión.
    $nombre = texto($_POST['nombre'] ?? ''); // Lee el nombre y elimina espacios exteriores.
    $email = strtolower(texto($_POST['email'] ?? '')); // Normaliza el email para comparar duplicados.
    $password = $_POST['password'] ?? ''; // Conserva exactamente la contraseña, incluidos sus espacios.
    $repetir = $_POST['repetir'] ?? ''; // Lee la segunda contraseña para comprobarla.
    if ($nombre === '' || largo($nombre) > 60) { // Exige nombre y respeta el tamaño de la columna, contando también las tildes.
        fallo('nombre', 'registro.php'); // Envía la validación al archivo central de errores.
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) { // Comprueba formato y longitud del email.
        fallo('email', 'registro.php'); // Explica cómo corregir el email.
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) { // Comprueba una longitud válida para el hash.
        fallo('password', 'registro.php'); // Rechaza contraseñas vacías, cortas o no válidas.
    }
    if ($password !== $repetir) { // Compara las dos contraseñas sin transformarlas.
        fallo('coincidencia', 'registro.php'); // Pide repetirlas si son diferentes.
    }
    $existe = mysqli_fetch_assoc(consulta('SELECT id FROM usuarios WHERE email = ?', 's', [$email])); // Busca el email con un parámetro seguro.
    if ($existe) { // Comprueba si ya hay una cuenta con ese email.
        fallo('email_repetido', 'registro.php'); // No permite crear una cuenta duplicada.
    }
    $hash = password_hash($password, PASSWORD_DEFAULT); // Guarda un hash de la contraseña, no su texto original.
    consulta("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'jugador')", 'sss', [$nombre, $email, $hash]); // Fija el rol en el servidor.
    exito('Cuenta creada. Ya puedes iniciar sesión.', 'login.php'); // Confirma el registro y abre el login.
}
$titulo = 'Registro · Clash Royale'; // Define el título de la pestaña.
require __DIR__ . '/header.php'; // Incluye el único header común.
?>
<h1>Crear una cuenta de jugador</h1> <!-- Explica qué tipo de cuenta se creará. -->
<form method="post" action="registro.php" class="panel"> <!-- Envía los datos a este mismo archivo. -->
    <?php campo_csrf(); // Añade el token que comprobará validar_post(). ?>
    <label>Nombre <input name="nombre" maxlength="60" autocomplete="name" required></label> <!-- Solicita el nombre. -->
    <label>Email <input type="email" name="email" maxlength="120" autocomplete="email" required></label> <!-- Ayuda a introducir un email válido. -->
    <label>Contraseña <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label> <!-- Oculta la contraseña al escribir. -->
    <label>Repetir contraseña <input type="password" name="repetir" minlength="8" maxlength="72" autocomplete="new-password" required></label> <!-- Permite detectar errores al escribir. -->
    <button type="submit">Crear cuenta</button> <!-- Envía el formulario de registro. -->
</form> <!-- Termina el formulario. -->
</main></body></html> <!-- Cierra las etiquetas abiertas por header.php. -->
