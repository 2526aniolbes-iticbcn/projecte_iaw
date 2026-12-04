<?php
// CRUD 1: todos consultan cartas; únicamente el administrador las modifica.
require_once __DIR__ . '/funciones.php'; // Inicia la sesión y carga la conexión y las ayudas.
proteger(); // Impide entrar sin identificarse.
$tipos = ['tropa', 'hechizo', 'estructura']; // Define los valores admitidos por el ENUM de la base de datos.
$carta = ['id' => 0, 'nombre' => '', 'tipo' => 'tropa', 'elixir' => 1, 'descripcion' => '']; // Prepara el formulario para crear una carta.

// 1. CREATE, UPDATE Y DELETE: se ejecutan antes de mostrar HTML.
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Detecta un formulario enviado.
    solo_admin(); // Comprueba el rol en el servidor, aunque se manipule el formulario.
    validar_post(); // Comprueba la clave de seguridad.
    $accion = texto($_POST['accion'] ?? ''); // Lee si se quiere guardar o eliminar.
    $id = ($_POST['id'] ?? '') === '0' ? 0 : id_valido($_POST['id'] ?? ''); // El cero representa una carta nueva; los demás IDs deben ser positivos.
    if (!in_array($accion, ['guardar', 'eliminar'], true)) { // Rechaza operaciones que no existen.
        fallo('datos', 'cartas.php'); // Muestra un error de formulario manipulado.
    }
    if ($id > 0 && !mysqli_fetch_assoc(consulta('SELECT id FROM cartas WHERE id = ?', 'i', [$id]))) { // Comprueba que la carta a editar o eliminar exista.
        fallo('no_existe', 'cartas.php'); // Evita operar sobre un registro inexistente.
    }
    if ($accion === 'eliminar') { // Ejecuta la parte DELETE del CRUD.
        if ($id === 0) { // Una carta nueva todavía no se puede borrar.
            fallo('id', 'cartas.php'); // Pide un identificador real.
        }
        $usada = mysqli_fetch_assoc(consulta('SELECT carta_id FROM mazo_cartas WHERE carta_id = ? LIMIT 1', 'i', [$id])); // Busca si la carta pertenece a algún mazo.
        if ($usada) { // Comprueba la relación antes de eliminar.
            fallo('carta_usada', 'cartas.php'); // Explica por qué no se puede borrar esa carta.
        }
        consulta('DELETE FROM cartas WHERE id = ?', 'i', [$id]); // Elimina la carta; la clave foránea también protege sus relaciones.
        exito('Carta eliminada.', 'cartas.php'); // Confirma y vuelve al listado mediante GET.
    }
    $nombre = texto($_POST['nombre'] ?? ''); // Lee el nombre que se quiere guardar.
    $tipo = texto($_POST['tipo'] ?? ''); // Lee el tipo de carta.
    $elixir = filter_var($_POST['elixir'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]); // Exige un coste entero de 1 a 10.
    $descripcion = texto($_POST['descripcion'] ?? ''); // Lee la explicación de la carta.
    if ($nombre === '' || largo($nombre) > 80) { // Comprueba el nombre antes de escribir en MySQL.
        fallo('nombre', 'cartas.php'); // Informa de un nombre vacío o demasiado largo.
    }
    if (!in_array($tipo, $tipos, true)) { // Acepta únicamente los tres tipos declarados.
        fallo('tipo', 'cartas.php'); // Rechaza valores inventados.
    }
    if ($elixir === false) { // Detecta números fuera del rango o texto que no sea un entero.
        fallo('elixir', 'cartas.php'); // Explica el rango permitido.
    }
    if ($descripcion === '' || largo($descripcion) > 1000) { // Comprueba que la descripción sea breve y no esté vacía.
        fallo('descripcion', 'cartas.php'); // Envía el error de descripción.
    }
    $repetida = mysqli_fetch_assoc(consulta('SELECT id FROM cartas WHERE nombre = ? AND id <> ?', 'si', [$nombre, $id])); // Busca otra carta con ese nombre, excluyendo la que se edita.
    if ($repetida) { // Detecta un nombre repetido.
        fallo('carta_repetida', 'cartas.php'); // Evita guardar dos cartas con el mismo nombre.
    }
    if ($id === 0) { // Decide si el formulario corresponde a una creación.
        consulta('INSERT INTO cartas (nombre, tipo, elixir, descripcion) VALUES (?, ?, ?, ?)', 'ssis', [$nombre, $tipo, $elixir, $descripcion]); // CREATE: inserta una carta nueva.
    } else { // Si hay ID, el registro ya existe.
        consulta('UPDATE cartas SET nombre = ?, tipo = ?, elixir = ?, descripcion = ? WHERE id = ?', 'ssisi', [$nombre, $tipo, $elixir, $descripcion, $id]); // UPDATE: modifica la carta elegida.
    }
    exito('Carta guardada.', 'cartas.php'); // Vuelve al listado sin repetir el envío al recargar.
}

// 2. CARGAR LA CARTA QUE SE QUIERE EDITAR.
if (isset($_GET['editar'])) { // Detecta el enlace Editar del listado.
    solo_admin(); // Tampoco permite que un jugador abra el formulario de edición por URL.
    $carta = mysqli_fetch_assoc(consulta('SELECT * FROM cartas WHERE id = ?', 'i', [id_valido($_GET['editar'])])); // Recupera los valores actuales.
    if (!$carta) { // Comprueba que el ID siga existiendo.
        fallo('no_existe', 'cartas.php'); // Muestra el error si la carta ya se eliminó.
    }
}

// 3. READ, BÚSQUEDA, FILTRO Y ORDENACIÓN.
$buscar = texto($_GET['buscar'] ?? ''); // Lee el texto del buscador.
$tipoFiltro = texto($_GET['tipo'] ?? ''); // Lee el filtro; una cadena vacía significa todos los tipos.
if (largo($buscar) > 80) { // Limita el tamaño de la búsqueda.
    fallo('busqueda', 'cartas.php'); // Indica que se necesita un texto más corto.
}
if ($tipoFiltro !== '' && !in_array($tipoFiltro, $tipos, true)) { // Comprueba el filtro también en el servidor.
    fallo('tipo', 'cartas.php'); // Rechaza tipos que no existen.
}
$patron = '%' . $buscar . '%'; // LIKE encontrará el texto en cualquier parte del nombre.
$resultado = consulta("SELECT * FROM cartas WHERE nombre LIKE ? AND (? = '' OR tipo = ?) ORDER BY elixir ASC, nombre ASC", 'sss', [$patron, $tipoFiltro, $tipoFiltro]); // Filtra y ordena primero por menor elixir, después alfabéticamente.
$titulo = 'Cartas · Clash Royale'; // Define el título de la pestaña.
require __DIR__ . '/header.php'; // Carga la única cabecera de la aplicación.
?>
<h1><?= es_admin() ? 'Gestión de cartas' : 'Catálogo de cartas' ?></h1> <!-- Adapta el título al rol. -->
<form method="get" action="cartas.php" class="panel"> <!-- La búsqueda usa GET porque no modifica datos. -->
    <label>Buscar por nombre <input name="buscar" value="<?= e($buscar) ?>" maxlength="80"></label> <!-- Conserva el texto buscado. -->
    <label>Tipo <select name="tipo"> <!-- Ofrece el filtro por tipo. -->
        <option value="">Todos los tipos</option> <!-- Permite quitar el filtro. -->
        <?php foreach ($tipos as $tipo): // Recorre los tipos permitidos. ?>
            <option value="<?= e($tipo) ?>" <?= $tipoFiltro === $tipo ? 'selected' : '' ?>><?= e($tipo) ?></option> <!-- Conserva el tipo seleccionado. -->
        <?php endforeach; // Termina las opciones del filtro. ?>
    </select></label> <!-- Cierra el filtro. -->
    <div class="acciones"><button type="submit">Buscar</button><a href="cartas.php">Limpiar filtros</a></div> <!-- Ejecuta o reinicia la búsqueda. -->
</form> <!-- Termina el buscador. -->
<?php if (es_admin()): // Solo el administrador ve el formulario para modificar cartas. ?>
<form method="post" action="cartas.php" class="panel"> <!-- Sirve tanto para CREATE como para UPDATE. -->
    <h2><?= $carta['id'] ? 'Editar carta' : 'Nueva carta' ?></h2> <!-- Indica qué operación se está preparando. -->
    <?php campo_csrf(); // Añade la protección del formulario POST. ?>
    <input type="hidden" name="accion" value="guardar"> <!-- Identifica la operación de guardado. -->
    <input type="hidden" name="id" value="<?= e($carta['id']) ?>"> <!-- Cero crea; un ID existente modifica. -->
    <label>Nombre <input name="nombre" value="<?= e($carta['nombre']) ?>" maxlength="80" required></label> <!-- Carga el nombre actual si se edita. -->
    <label>Tipo <select name="tipo"> <!-- Permite elegir uno de los valores del ENUM. -->
        <?php foreach ($tipos as $tipo): // Genera una opción por cada tipo permitido. ?>
            <option value="<?= e($tipo) ?>" <?= $carta['tipo'] === $tipo ? 'selected' : '' ?>><?= e($tipo) ?></option> <!-- Marca el tipo actual. -->
        <?php endforeach; // Termina las opciones de tipo. ?>
    </select></label> <!-- Cierra el selector. -->
    <label>Elixir <input type="number" name="elixir" min="1" max="10" step="1" value="<?= (int) $carta['elixir'] ?>" required></label> <!-- Pide un coste entero. -->
    <label>Descripción <textarea name="descripcion" maxlength="1000" required><?= e($carta['descripcion']) ?></textarea></label> <!-- Permite explicar la carta. -->
    <div class="acciones"><button type="submit">Guardar carta</button><a href="cartas.php">Cancelar edición</a></div> <!-- Guarda o vuelve al formulario vacío. -->
</form> <!-- Termina el formulario compartido de alta y edición. -->
<?php endif; // Los jugadores solo ven el buscador y el listado. ?>
<h2>Cartas encontradas: <?= mysqli_num_rows($resultado) ?></h2> <!-- Informa del número de coincidencias. -->
<p>Orden: menor elixir primero y, en caso de empate, nombre de la carta.</p> <!-- Explica la ordenación de la consulta. -->
<div class="tabla"><table> <!-- Permite desplazar el catálogo si la pantalla es pequeña. -->
    <thead><tr><th>Nombre</th><th>Tipo</th><th>Elixir</th><th>Descripción</th><?php if (es_admin()): ?><th>Acciones</th><?php endif; ?></tr></thead> <!-- Añade acciones solo para el administrador. -->
    <tbody> <!-- Abre las filas de resultados. -->
    <?php while ($fila = mysqli_fetch_assoc($resultado)): // Lee cada carta devuelta por el SELECT. ?>
        <tr> <!-- Inicia la fila de una carta. -->
            <td><?= e($fila['nombre']) ?></td><td><?= e($fila['tipo']) ?></td><td><?= (int) $fila['elixir'] ?></td><td><?= e($fila['descripcion']) ?></td> <!-- Escapa los textos antes de mostrarlos. -->
            <?php if (es_admin()): // Añade los controles de edición y borrado al rol permitido. ?>
            <td><div class="acciones"> <!-- Agrupa las dos acciones de la carta. -->
                <a href="cartas.php?editar=<?= (int) $fila['id'] ?>">Editar</a> <!-- Carga esa carta en el formulario superior. -->
                <form method="post" action="cartas.php" onsubmit="return confirm('¿Eliminar esta carta?')"> <!-- Pide confirmación antes de enviar el DELETE. -->
                    <?php campo_csrf(); // Protege también cada formulario de eliminación. ?>
                    <input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $fila['id'] ?>"> <!-- Indica la carta que se quiere borrar. -->
                    <button type="submit" class="peligro">Eliminar</button> <!-- Solicita el borrado real del registro. -->
                </form> <!-- Termina la petición de borrado. -->
            </div></td> <!-- Cierra las acciones de esta fila. -->
            <?php endif; // Termina el contenido exclusivo del administrador. ?>
        </tr> <!-- Cierra la fila de la carta. -->
    <?php endwhile; // Continúa hasta que no quedan cartas en el resultado. ?>
    </tbody> <!-- Cierra las filas de datos. -->
</table></div> <!-- Cierra la tabla del catálogo. -->
</main></body></html> <!-- Cierra las etiquetas que abrió header.php. -->
