<?php
// LOGIN: comprueba el hash guardado y crea la sesión del usuario.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión antes de producir HTML.
if (isset($_SESSION['usuario'])) { // Comprueba si el visitante ya está identificado.
    redirigir('acces.php'); // Evita pedirle otra vez el login.
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Procesa únicamente un formulario enviado.
    validar_post(); // Comprueba el método y la clave de seguridad.
    $email = strtolower(texto($_POST['email'] ?? '')); // Lee y normaliza el email.
    $password = $_POST['password'] ?? ''; // Lee la contraseña sin recortar sus espacios.
    if ($email === '' || $password === '') { // Detecta los campos obligatorios vacíos.
        fallo('campos', 'login.php'); // Indica que hay que completar el formulario.
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) { // Comprueba el email también en el servidor.
        fallo('email', 'login.php'); // Muestra un error de formato específico.
    }
    if (!is_string($password) || strlen($password) > 72) { // Rechaza tipos y tamaños no admitidos.
        fallo('credenciales', 'login.php'); // Evita procesar una contraseña manipulada.
    }
    $usuario = mysqli_fetch_assoc(consulta('SELECT * FROM usuarios WHERE email = ?', 's', [$email])); // Obtiene al usuario sin concatenar su email al SQL.
    if (!$usuario || !password_verify($password, $usuario['password'])) { // Comprueba que el usuario exista y que la contraseña coincida con su hash.
        fallo('credenciales', 'login.php'); // Usa el mismo mensaje para un usuario inexistente o una contraseña incorrecta.
    }
    session_regenerate_id(true); // Cambia el identificador de sesión después de autenticar.
    $_SESSION['usuario'] = ['id' => (int) $usuario['id'], 'nombre' => $usuario['nombre'], 'email' => $usuario['email'], 'rol' => $usuario['rol']]; // Guarda solo los datos necesarios, sin el hash.
    $_SESSION['csrf'] = bin2hex(random_bytes(32)); // Renueva la clave de los formularios de la sesión autenticada.
    redirigir('acces.php'); // Abre la página principal, que cambiará según el rol.
}
$titulo = 'Entrar · Clash Royale'; // Define el título de la página.
require __DIR__ . '/header.php'; // Carga el mismo header que usan las páginas privadas.
?>
<h1>Entra en tu arena</h1> <!-- Presenta la pantalla de acceso. -->
<p>Consulta cartas y prepara tus mazos de 8 cartas.</p> <!-- Explica la función del proyecto. -->
<form method="post" action="login.php" class="panel"> <!-- Envía las credenciales al servidor. -->
    <?php campo_csrf(); // Incluye el token de seguridad. ?>
    <label>Email <input type="email" name="email" maxlength="120" autocomplete="username" required></label> <!-- Solicita el email de la cuenta. -->
    <label>Contraseña <input type="password" name="password" maxlength="72" autocomplete="current-password" required></label> <!-- Solicita la contraseña sin mostrarla. -->
    <button type="submit">Entrar</button> <!-- Comprueba el formulario y solicita el login. -->
</form> <!-- Termina el formulario. -->
<p>¿Todavía no tienes cuenta? <a href="registro.php">Registrarse</a>.</p> <!-- Ofrece el acceso al registro. -->
</main></body></html> <!-- Cierra las etiquetas abiertas por el header. -->
