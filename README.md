<<<<<<< HEAD
CLASH ROYALE · MAZOS
Proyecto final de PHP y MySQL
Alumno/a: escribe aquí tu nombre y apellidos antes de entregar.

DESCRIPCIÓN
Aplicación pequeña para consultar cartas y preparar mazos de Clash Royale.
El administrador mantiene el catálogo y los jugadores crean sus mazos.
Cada mazo pertenece a una cuenta y contiene exactamente 8 cartas diferentes.
Incluye registro, acceso, dos CRUD completos, búsqueda y validaciones.
Los datos de cartas son ejemplos didácticos; no se usa la API del juego.

INSTALACIÓN LOCAL CON XAMPP
1. Copia la carpeta clash_royale dentro de C:\xampp\htdocs\.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Abre http://localhost/phpmyadmin e importa database.sql desde Importar.
   El SQL crea la base de datos clash_royale y carga los ejemplos.
   ATENCIÓN: DROP DATABASE IF EXISTS borra una copia anterior de ESA base
   de datos. No lo reimportes si necesitas conservar tus cambios.
4. Revisa config.php: servidor, puerto, usuario y contraseña de MySQL.
   Valores iniciales: 127.0.0.1, 3306, root y contraseña vacía.
   Estos son datos locales de ejemplo; adáptalos a tu instalación.
5. Abre http://localhost/clash_royale/ en el navegador.
   index.html lleva al login; no abras los archivos con doble clic.
6. Entra con una cuenta de prueba o registra una cuenta nueva.

Requisitos: PHP 8.0 o posterior con mysqli/mysqlnd y MySQL o MariaDB.
No necesita Composer, Node, Internet, una API ni bibliotecas externas.
Si Apache usa otro puerto, añádelo a la URL, por ejemplo localhost:8080.
Si aparece el error de conexión, revisa MySQL y los valores de config.php.
Si tu usuario MySQL no puede crear bases de datos, importa el SQL con
un usuario que tenga permiso y usa después una cuenta con acceso al proyecto.

USUARIOS DE PRUEBA
Rol administrador: admin@clash.test / Admin1234
Rol jugador:       jugador@clash.test / Jugador1234
Segundo jugador:   rival@clash.test / Rival1234
Las contraseñas distinguen mayúsculas y minúsculas.
Cada cuenta nueva se registra siempre como jugador.
La cuenta Rival permite comprobar que no puedes editar mazos ajenos.

PERMISOS DE LOS DOS ROLES
Administrador: consulta, crea, modifica y elimina cartas; busca y filtra;
               gestiona sus propios mazos y ve el total de usuarios.
Jugador:       consulta, busca y filtra cartas; crea, consulta, modifica
               y elimina únicamente sus propios mazos.
El administrador también puede crear sus propios mazos; no modifica los de otros.
Los permisos se comprueban en PHP, aunque alguien manipule una URL o un POST.

MAPA DE ARCHIVOS: DÓNDE BUSCAR EN EL EXAMEN
database.sql  -> Base de datos, relaciones, restricciones y datos de ejemplo.
index.html    -> Entrada mínima que lleva a login.php; no duplica la cabecera.
config.php    -> Datos de conexión a MySQL; es el archivo que debes adaptar.
funciones.php -> session_start, conexión mysqli, consultas y ayudas comunes.
header.php    -> ÚNICA CABECERA: título, nombre/email, rol, menú y botón de salida.
error.php     -> Mensajes de error específicos y enlace para volver.
registro.php  -> Validaciones de registro, duplicados y password_hash.
login.php     -> Comprobación con password_verify y creación de $_SESSION.
logout.php    -> Borrado de la cookie, vaciado y destrucción de la sesión.
acces.php     -> Página inicial distinta según el rol y estadísticas pequeñas.
cartas.php    -> CRUD completo de cartas, búsqueda, filtro y ordenación.
mazos.php     -> CRUD completo de mazos, 8 cartas, propietario y transacción.
estilo.css    -> Estilos básicos compartidos por todas las pantallas.
README.txt    -> Instalación, cuentas y esta guía para estudiar.

El PHP se explica con comentarios junto a las instrucciones. El HTML y el
SQL también están comentados. No hay un framework ni carpetas de dependencias.
Las operaciones de cada CRUD están juntas para encontrarlas rápidamente.

FUNCIONALIDADES PRINCIPALES
- Registro con nombre, email, contraseña y confirmación.
- Login, sesiones y cierre de sesión mediante el botón del header.
- Dos roles con inicio, navegación y permisos diferenciados.
- CRUD 1: crear, listar, modificar y eliminar cartas (administrador).
- CRUD 2: crear, listar, modificar y eliminar mazos propios (ambos roles).
- Búsqueda por nombre de carta y filtro por tipo, combinables.
- Cartas ordenadas por elixir ascendente y después por nombre.
- Mazos ordenados por fecha de práctica descendente y después por nombre.
- Formularios validados también en PHP, no solo mediante atributos HTML.
- Nombres de carta únicos, emails únicos y nombre de mazo único por usuario.
- Fecha real, elixir entero de 1 a 10 y selección de 8 cartas distintas.
- Error específico si se intenta borrar una carta utilizada en algún mazo.
- Consultas preparadas, salida HTML escapada y token CSRF en formularios POST.

EXTRAS PEQUEÑOS
- Elixir medio de cada mazo calculado con AVG y ROUND.
- Contadores de cartas, mazos propios y usuarios para el administrador.
- Filtros combinados por nombre y tipo.
- Confirmación al eliminar y mensajes de operación completada.
Estos extras no añaden páginas ni instalaciones adicionales.

LAS CUATRO TABLAS Y SUS RELACIONES
usuarios:    id, nombre, email, password, rol, creado_en.
cartas:      id, nombre, tipo, elixir, descripcion.
mazos:       id, usuario_id, nombre, estrategia, fecha.
mazo_cartas: mazo_id, carta_id; los dos campos forman una clave primaria.

Un usuario tiene muchos mazos: mazos.usuario_id apunta a usuarios.id.
Un mazo contiene cartas: mazo_cartas.mazo_id apunta a mazos.id.
Una carta aparece en muchos mazos: mazo_cartas.carta_id apunta a cartas.id.
La tabla intermedia evita guardar ocho columnas de cartas en cada mazo.

ON DELETE RESTRICT impide eliminar una carta que todavía utiliza un mazo.
ON DELETE CASCADE borra los enlaces al eliminar un mazo, pero conserva
las cartas del catálogo. No hay una función de borrado de usuarios.
Se incluyen INT, VARCHAR, TEXT, ENUM, DECIMAL, DATE y DATETIME.
El elixir se almacena como DECIMAL para practicar ese tipo; esta aplicación
admite costes enteros de 1 a 10 y muestra la media con un decimal.
Datos iniciales: 3 usuarios + 12 cartas + 2 mazos + 16 enlaces = 33 registros.

QUÉ EXPLICAR SI TE PREGUNTAN POR EL CÓDIGO
1. require_once carga un archivo una sola vez. Todas las páginas empiezan
   cargando funciones.php, donde session_start recupera o inicia la sesión.
2. proteger() comprueba $_SESSION['usuario']; si no existe, lleva al login.
3. es_admin() mira el rol. solo_admin() impide cambios sin ese permiso.
4. consulta() hace mysqli_prepare, mysqli_stmt_bind_param y
   mysqli_stmt_execute. Los ? reciben valores sin concatenarlos al SQL.
   La letra s significa texto; i significa entero. ...$datos reparte el array.
5. password_hash crea un hash al registrar; password_verify lo comprueba
   al entrar. El hash no es una contraseña cifrada que pueda descifrarse.
6. e() utiliza htmlspecialchars para mostrar textos sin ejecutar HTML.
7. En cartas.php y mazos.php, id = 0 significa crear y un ID positivo editar.
   accion = eliminar realiza el DELETE. Los cambios se envían con POST.
8. El SELECT de mazos incluye usuario_id para que cada cuenta solo vea lo suyo.
   El propietario siempre sale de la sesión, nunca de un campo del formulario.
9. La transacción de mazos guarda el mazo y sus 8 enlaces juntos:
   begin_transaction comienza; commit confirma; rollback deshace un fallo.
10. fallo() redirige a error.php, donde se elige un mensaje según el código.
11. campo_csrf() añade una clave oculta y validar_post() la compara con
    la sesión para rechazar formularios ajenos o de una sesión anterior.
12. exito() redirige después de guardar: recargar la página no repite el POST.
13. largo() cuenta caracteres Unicode; strlen se usa para los bytes del
    email y de la contraseña. Las contraseñas admiten entre 8 y 72 bytes.
14. header.php cambia según $_SESSION: sin sesión muestra la aplicación y
    enlaces de acceso; con sesión muestra nombre, email, rol y navegación.
    Es el único header y se incluye incluso en error.php. Los archivos
    auxiliares y logout.php no muestran pantallas y no necesitan incluirlo.

RECORRIDO DE PRUEBA PARA LA PRESENTACIÓN
1. Entra con admin@clash.test. Verás el panel del administrador.
2. Crea una carta llamada Prueba, modifica su descripción y elimínala.
3. Intenta borrar Caballero: se bloqueará porque está usado en un mazo.
4. Busca Bola y filtra por hechizo. Limpia los filtros para ver todo.
5. Cierra la sesión y entra con jugador@clash.test: el menú y el inicio cambian.
6. En Mis mazos crea uno con nombre, estrategia, fecha y exactamente 8 cartas.
7. Edítalo, cambia una carta por otra y guarda; después elimina ese mazo.
8. Cierra sesión y registra una cuenta nueva; repite el registro con ese email.
   El segundo intento debe mostrar el error de email duplicado.
9. Entra en esa cuenta, cierra sesión e intenta abrir acces.php: verás el login.
10. Revisa que Rival solo vea su mazo y Jugador solo los suyos.

VERIFICACIÓN FUNCIONAL
Probado con PHP 8.4.27 y MariaDB 11.8.6 mediante peticiones HTTP reales.
Superadas 149 comprobaciones: importación, autenticación, ambos CRUD,
permisos, búsquedas, validaciones, relaciones, transacciones y logout.
La instalación concreta de XAMPP puede requerir adaptar config.php.

ENTREGA
La carpeta del proyecto debe permanecer con el nombre clash_royale.
Escribe tu nombre arriba y cambia el nombre del ZIP por el que te pida
el profesor: nombreapellido_projecte_final.zip.
=======
# Projecte final PHP IAW
## Gonzalo Sanz i Aniol Bes

Curs: ASIX 2 B  
Assignatura: IAW  
>>>>>>> fbe8b0161ed50109247936f3707e291da115a33e
