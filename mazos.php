<?php
// CRUD 2: cada usuario, incluido el administrador, gestiona únicamente sus mazos.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión y carga las funciones comunes.
proteger(); // Exige una sesión antes de consultar o modificar datos.
$usuarioId = $_SESSION['usuario']['id']; // Usa el propietario de la sesión; nunca acepta un propietario enviado por POST.
$catalogo = mysqli_fetch_all(consulta('SELECT id, nombre, elixir FROM cartas ORDER BY nombre ASC'), MYSQLI_ASSOC); // Obtiene las cartas disponibles para las casillas del formulario.
$mazo = ['id' => 0, 'nombre' => '', 'estrategia' => '', 'fecha' => date('Y-m-d')]; // Prepara los valores de un mazo nuevo.
$seleccionadas = []; // Al crear un mazo todavía no hay cartas marcadas.

// 1. CREATE, UPDATE Y DELETE.
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Procesa el formulario antes de mostrar contenido.
    validar_post(); // Comprueba el token de seguridad.
    $accion = texto($_POST['accion'] ?? ''); // Lee la operación solicitada.
    $id = ($_POST['id'] ?? '') === '0' ? 0 : id_valido($_POST['id'] ?? ''); // Distingue un mazo nuevo de uno ya existente.
    if (!in_array($accion, ['guardar', 'eliminar'], true)) { // Acepta solamente las operaciones previstas.
        fallo('datos', 'mazos.php'); // Rechaza operaciones inventadas.
    }
    if ($id > 0 && !mysqli_fetch_assoc(consulta('SELECT id FROM mazos WHERE id = ? AND usuario_id = ?', 'ii', [$id, $usuarioId]))) { // Comprueba existencia y propiedad antes de escribir.
        fallo('no_existe', 'mazos.php'); // Impide modificar un mazo ajeno aunque se adivine su ID.
    }
    if ($accion === 'eliminar') { // Ejecuta la parte DELETE del CRUD.
        if ($id === 0) { // Un mazo no guardado no tiene un registro que borrar.
            fallo('id', 'mazos.php'); // Pide un identificador válido.
        }
        consulta('DELETE FROM mazos WHERE id = ? AND usuario_id = ?', 'ii', [$id, $usuarioId]); // Elimina el mazo; ON DELETE CASCADE borra sus enlaces, no las cartas.
        exito('Mazo eliminado. Las cartas siguen en el catálogo.', 'mazos.php'); // Confirma el resultado y evita reenviar el formulario.
    }
    $nombre = texto($_POST['nombre'] ?? ''); // Lee el nombre del mazo.
    $estrategia = texto($_POST['estrategia'] ?? ''); // Lee la explicación de cómo se piensa jugar.
    $fecha = texto($_POST['fecha'] ?? ''); // Lee la fecha de práctica indicada por el usuario.
    if ($nombre === '' || largo($nombre) > 80) { // Comprueba que el nombre no esté vacío ni sea demasiado largo.
        fallo('nombre', 'mazos.php'); // Centraliza el mensaje de validación.
    }
    if ($estrategia === '' || largo($estrategia) > 1500) { // Exige una estrategia breve.
        fallo('estrategia', 'mazos.php'); // Informa del problema en este campo.
    }
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $fecha) || $fecha < '1000-01-01') { // Comprueba el formato exacto y el rango admitido por DATE.
        fallo('fecha', 'mazos.php'); // Rechaza una fecha mal escrita o fuera de rango.
    }
    $fechaReal = DateTime::createFromFormat('!Y-m-d', $fecha); // Intenta construir una fecha real a partir del texto.
    if (!$fechaReal || $fechaReal->format('Y-m-d') !== $fecha) { // Detecta casos como 2026-02-30, que PHP normalizaría a otro día.
        fallo('fecha', 'mazos.php'); // No permite guardar días que no existen.
    }
    $recibidas = $_POST['cartas'] ?? []; // Lee las casillas seleccionadas como un array.
    if (!is_array($recibidas) || count($recibidas) !== 8) { // Exige exactamente ocho valores.
        fallo('cartas', 'mazos.php'); // Explica la regla de composición del mazo.
    }
    $ids = array_map('id_valido', $recibidas); // Comprueba cada identificador y lo convierte en entero.
    if (count(array_unique($ids)) !== 8 || array_diff($ids, array_column($catalogo, 'id'))) { // Rechaza cartas repetidas o que no existen en el catálogo.
        fallo('cartas', 'mazos.php'); // Impide relaciones falsas o mazos incompletos.
    }
    $repetido = mysqli_fetch_assoc(consulta('SELECT id FROM mazos WHERE usuario_id = ? AND nombre = ? AND id <> ?', 'isi', [$usuarioId, $nombre, $id])); // Busca un nombre repetido únicamente entre los mazos de esta cuenta.
    if ($repetido) { // Comprueba el resultado de la búsqueda de duplicados.
        fallo('mazo_repetido', 'mazos.php'); // Permite el mismo nombre a otros jugadores, pero no dos veces al propietario.
    }
    mysqli_begin_transaction(db()); // Empieza un guardado conjunto del mazo y de sus ocho relaciones.
    try { // Si falla alguna consulta, se deshará todo el guardado.
        if ($id === 0) { // Decide si se está creando un mazo nuevo.
            consulta('INSERT INTO mazos (usuario_id, nombre, estrategia, fecha) VALUES (?, ?, ?, ?)', 'isss', [$usuarioId, $nombre, $estrategia, $fecha]); // CREATE: guarda el mazo con el propietario autenticado.
            $id = mysqli_insert_id(db()); // Recupera el ID generado para relacionar las cartas.
        } else { // Prepara la modificación de un mazo existente.
            consulta('UPDATE mazos SET nombre = ?, estrategia = ?, fecha = ? WHERE id = ? AND usuario_id = ?', 'sssii', [$nombre, $estrategia, $fecha, $id, $usuarioId]); // UPDATE: cambia los datos sin cambiar al propietario.
            consulta('DELETE FROM mazo_cartas WHERE mazo_id = ?', 'i', [$id]); // Quita las relaciones anteriores para sustituir la selección completa.
        }
        foreach ($ids as $cartaId) { // Recorre las ocho cartas ya validadas.
            consulta('INSERT INTO mazo_cartas (mazo_id, carta_id) VALUES (?, ?)', 'ii', [$id, $cartaId]); // Relaciona cada carta con el mazo mediante sus claves foráneas.
        }
        mysqli_commit(db()); // Confirma solo cuando el mazo y las ocho relaciones se han guardado.
    } catch (Throwable $error) { // Captura cualquier fallo dentro de la transacción.
        mysqli_rollback(db()); // Restaura el estado anterior para no dejar medio mazo guardado.
        throw $error; // Deja que funciones.php envíe el error a error.php.
    }
    exito('Mazo guardado con 8 cartas.', 'mazos.php'); // Confirma el guardado y redirige al listado.
}

// 2. CARGAR UN MAZO PROPIO PARA EDITARLO.
if (isset($_GET['editar'])) { // Detecta el enlace Editar.
    $mazo = mysqli_fetch_assoc(consulta('SELECT * FROM mazos WHERE id = ? AND usuario_id = ?', 'ii', [id_valido($_GET['editar']), $usuarioId])); // Busca el mazo solamente dentro de esta cuenta.
    if (!$mazo) { // Rechaza un ID inexistente o perteneciente a otro usuario.
        fallo('no_existe', 'mazos.php'); // No muestra datos privados de otros jugadores.
    }
    $relaciones = mysqli_fetch_all(consulta('SELECT carta_id FROM mazo_cartas WHERE mazo_id = ?', 'i', [$mazo['id']]), MYSQLI_ASSOC); // Obtiene las cartas actuales del mazo.
    $seleccionadas = array_map('intval', array_column($relaciones, 'carta_id')); // Crea una lista de IDs enteros para marcar las casillas.
}

// 3. READ: combina las tres tablas del mazo y calcula su elixir medio.
$sql = "SELECT m.id, m.nombre, m.estrategia, m.fecha, GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ') AS cartas, ROUND(AVG(c.elixir), 1) AS media "; // Selecciona los datos y prepara dos cálculos.
$sql .= 'FROM mazos m JOIN mazo_cartas mc ON mc.mazo_id = m.id JOIN cartas c ON c.id = mc.carta_id '; // Une cada mazo con sus relaciones y sus cartas.
$sql .= 'WHERE m.usuario_id = ? GROUP BY m.id, m.nombre, m.estrategia, m.fecha ORDER BY m.fecha DESC, m.nombre ASC'; // Muestra solo mazos propios, ordenados por fecha de práctica y nombre.
$resultado = consulta($sql, 'i', [$usuarioId]); // Ejecuta el listado con el propietario como parámetro preparado.
$titulo = 'Mis mazos · Clash Royale'; // Define el título de la pestaña.
require __DIR__ . '/header.php'; // Incluye la cabecera compartida.
?>
<h1>Mis mazos</h1> <!-- Identifica la pantalla personal de mazos. -->
<form method="post" action="mazos.php" class="panel"> <!-- Reutiliza el mismo formulario para crear y editar. -->
    <h2><?= $mazo['id'] ? 'Editar mazo' : 'Nuevo mazo' ?></h2> <!-- Indica la operación actual. -->
    <?php campo_csrf(); // Añade el token de seguridad. ?>
    <input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= e($mazo['id']) ?>"> <!-- Envía la acción y el identificador del mazo. -->
    <label>Nombre <input name="nombre" value="<?= e($mazo['nombre']) ?>" maxlength="80" required></label> <!-- Solicita el nombre del mazo. -->
    <label>Estrategia <textarea name="estrategia" maxlength="1500" required><?= e($mazo['estrategia']) ?></textarea></label> <!-- Describe cómo utilizar las cartas. -->
    <label>Fecha de práctica <input type="date" name="fecha" value="<?= e($mazo['fecha']) ?>" min="1000-01-01" max="9999-12-31" required></label> <!-- Permite practicar hoy o planificar otra fecha. -->
    <fieldset><legend>Selecciona exactamente 8 cartas diferentes</legend><div class="seleccion"> <!-- Agrupa la selección sin añadir un script. -->
        <?php foreach ($catalogo as $carta): // Crea una casilla para cada carta del catálogo. ?>
            <label><input type="checkbox" name="cartas[]" value="<?= (int) $carta['id'] ?>" <?= in_array((int) $carta['id'], $seleccionadas, true) ? 'checked' : '' ?>> <?= e($carta['nombre']) ?> (<?= (int) $carta['elixir'] ?>)</label> <!-- Marca las cartas actuales al editar; el número es su elixir. -->
        <?php endforeach; // Termina la lista de cartas seleccionables. ?>
    </div></fieldset> <!-- Cierra el grupo de casillas. -->
    <?php if (count($catalogo) < 8): // Avisa si el administrador ha dejado pocas cartas disponibles. ?>
        <p class="error">El administrador debe añadir cartas: el catálogo necesita al menos 8.</p> <!-- Explica por qué no se puede completar un mazo. -->
    <?php endif; // Termina el aviso de catálogo insuficiente. ?>
    <div class="acciones"><button type="submit">Guardar mazo</button><a href="mazos.php">Cancelar edición</a></div> <!-- Guarda los cambios o reinicia el formulario. -->
</form> <!-- Termina el formulario de alta y edición. -->
<h2>Mazos guardados: <?= mysqli_num_rows($resultado) ?></h2> <!-- Cuenta los mazos de esta cuenta. -->
<p>Orden: fecha de práctica de más reciente a más antigua y, en caso de empate, nombre.</p> <!-- Explica la ordenación del SELECT. -->
<?php while ($fila = mysqli_fetch_assoc($resultado)): // Recorre los mazos devueltos por la consulta. ?>
<section class="panel"> <!-- Agrupa la información de un mazo. -->
    <h2><?= e($fila['nombre']) ?></h2> <!-- Muestra el nombre escapado. -->
    <p>Fecha: <?= e($fila['fecha']) ?> · Elixir medio: <strong><?= e($fila['media']) ?></strong></p> <!-- Muestra la fecha y la media calculada por MySQL. -->
    <p><?= e($fila['estrategia']) ?></p> <!-- Muestra la estrategia sin interpretar HTML del usuario. -->
    <p><strong>Cartas:</strong> <?= e($fila['cartas']) ?></p> <!-- Lista las ocho cartas relacionadas. -->
    <div class="acciones"> <!-- Agrupa los controles del mazo. -->
        <a href="mazos.php?editar=<?= (int) $fila['id'] ?>">Editar</a> <!-- Carga sus datos y casillas en el formulario superior. -->
        <form method="post" action="mazos.php" onsubmit="return confirm('¿Eliminar este mazo? Las cartas del catálogo se conservarán.')"> <!-- Solicita confirmación antes de borrar. -->
            <?php campo_csrf(); // Protege también el borrado de cada mazo. ?>
            <input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $fila['id'] ?>"> <!-- Identifica el mazo que se eliminará. -->
            <button type="submit" class="peligro">Eliminar</button> <!-- Envía la solicitud de borrado real. -->
        </form> <!-- Termina el formulario de eliminación. -->
    </div> <!-- Cierra las acciones. -->
</section> <!-- Termina la información de ese mazo. -->
<?php endwhile; // Repite hasta mostrar todos los mazos del usuario. ?>
</main></body></html> <!-- Cierra las etiquetas abiertas por header.php. -->
