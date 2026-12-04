<?php
// ERRORES: todos los mensajes de validación se localizan en este archivo.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión; no abre una conexión a MySQL.
$errores = [ // Relaciona cada código con su mensaje y su estado HTTP.
    'datos' => ['El formulario contiene datos con un formato incorrecto.', 400], // Campo recibido como array o tipo incorrecto.
    'nombre' => ['El nombre es obligatorio y no puede superar el límite indicado.', 400], // Nombre vacío o demasiado largo.
    'email' => ['Introduce un email válido de un máximo de 120 caracteres.', 400], // Email con formato o longitud incorrectos.
    'password' => ['La contraseña debe tener entre 8 y 72 bytes y no contener caracteres nulos.', 400], // Longitud compatible con password_hash.
    'coincidencia' => ['Las dos contraseñas no coinciden.', 400], // Confirmación de contraseña incorrecta.
    'email_repetido' => ['Ya existe un usuario con ese email.', 409], // Email duplicado en el registro.
    'credenciales' => ['El email o la contraseña no son correctos.', 401], // No confirma a un visitante qué usuarios existen.
    'campos' => ['Completa todos los campos obligatorios.', 400], // Campos del login vacíos.
    'permiso' => ['Tu rol no permite realizar esta operación.', 403], // Operación reservada al administrador.
    'id' => ['El identificador debe ser un número entero positivo.', 400], // Identificador inválido.
    'no_existe' => ['El registro no existe o no pertenece a tu cuenta.', 404], // Evita acceder a mazos de otro usuario.
    'tipo' => ['Selecciona tropa, hechizo o estructura.', 400], // Tipo de carta fuera de las opciones permitidas.
    'elixir' => ['El elixir debe ser un número entero entre 1 y 10.', 400], // Coste fuera del rango de esta práctica.
    'descripcion' => ['La descripción es obligatoria y admite hasta 1000 caracteres.', 400], // Descripción de carta incorrecta.
    'estrategia' => ['La estrategia es obligatoria y admite hasta 1500 caracteres.', 400], // Estrategia de mazo incorrecta.
    'fecha' => ['Introduce una fecha real con formato AAAA-MM-DD, entre los años 1000 y 9999.', 400], // Fecha imposible o fuera de rango.
    'cartas' => ['El mazo debe contener exactamente 8 cartas diferentes que existan en el catálogo.', 400], // Cantidad, repetición o relación incorrecta.
    'carta_repetida' => ['Ya existe una carta con ese nombre.', 409], // Nombre de carta duplicado.
    'mazo_repetido' => ['Ya tienes un mazo con ese nombre. Elige otro nombre.', 409], // Nombre de mazo repetido para ese usuario.
    'carta_usada' => ['No puedes eliminar esta carta porque está incluida en un mazo. Cámbiala en ese mazo o elimina primero el mazo.', 409], // Protege las relaciones existentes.
    'busqueda' => ['La búsqueda admite un máximo de 80 caracteres.', 400], // Limita el texto del buscador.
    'csrf' => ['El formulario ha caducado o no pertenece a esta sesión. Vuelve a abrirlo.', 403], // Token de formulario incorrecto.
    'metodo' => ['Utiliza el formulario de la página para realizar esta operación.', 405], // Cambio solicitado mediante un método no permitido.
    'duplicado' => ['No se ha guardado: ya existe un registro con ese valor único.', 409], // Respaldo para un conflicto UNIQUE simultáneo.
    'relacion' => ['No se ha guardado: existen registros relacionados o alguna relación ha cambiado. Revisa los datos.', 409], // Respaldo para conflictos de claves foráneas.
    'conexion' => ['No se puede conectar. Activa MySQL, importa database.sql y revisa config.php y la extensión mysqli.', 503], // Error de conexión sin detalles privados.
    'servidor' => ['No se ha podido completar la operación. Consulta el registro de errores de PHP.', 500], // Error inesperado registrado por funciones.php.
]; // Termina el catálogo de errores.
$codigo = $_GET['codigo'] ?? ''; // Lee el código recibido desde fallo().
if (!is_string($codigo) || !isset($errores[$codigo])) { // No confía en códigos escritos manualmente en la URL.
    $codigo = 'datos'; // Utiliza un mensaje conocido si el código no existe.
}
[$mensaje, $estado] = $errores[$codigo]; // Extrae el texto y el estado HTTP de ese error.
http_response_code($estado); // Comunica al navegador el tipo de error real.
$volver = $_SESSION['volver_error'] ?? 'acces.php'; // Recupera la página de regreso.
$permitidas = ['login.php', 'registro.php', 'acces.php', 'cartas.php', 'mazos.php']; // Solo permite regresar a estas páginas internas.
if (!in_array($volver, $permitidas, true)) { // Evita utilizar un destino desconocido.
    $volver = 'acces.php'; // Usa la página de inicio como alternativa.
}
$titulo = 'Revisa los datos · Clash Royale'; // Prepara el título de esta página.
require __DIR__ . '/header.php'; // Incluye el mismo header que el resto de pantallas.
?>
<h1>No se ha completado la operación</h1> <!-- Identifica la pantalla de error. -->
<p class="error" role="alert"><?= e($mensaje) ?></p> <!-- Muestra el mensaje específico de forma segura. -->
<p><a href="<?= e($volver) ?>">Volver al formulario o al inicio</a></p> <!-- Permite corregir los datos o regresar. -->
</main></body></html> <!-- Cierra las etiquetas que abrió header.php. -->
