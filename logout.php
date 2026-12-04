<?php
// LOGOUT: no muestra contenido; por eso no necesita incluir el header.
require_once __DIR__ . '/funciones.php'; // Recupera la sesión que vamos a cerrar.
proteger(); // Exige que exista un usuario identificado.
validar_post(); // Solo permite salir con el formulario y su token correcto.
$_SESSION = []; // Vacía los datos de usuario y los demás valores de la sesión.
$cookie = session_get_cookie_params(); // Recupera las opciones utilizadas por la cookie actual.
setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $cookie['path'], 'domain' => $cookie['domain'], 'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax']); // Ordena borrar la cookie del navegador.
session_destroy(); // Elimina la sesión del servidor.
redirigir('login.php'); // Vuelve al formulario de acceso.
