-- Este archivo recrea SOLO la base de datos de este proyecto; elimina sus datos anteriores.
-- Las cartas y sus valores son ejemplos didácticos, no una referencia del balance actual del juego.
DROP DATABASE IF EXISTS clash_royale; -- Borra la base de datos si ya existe, como exige el enunciado.
CREATE DATABASE clash_royale CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; -- Crea la base con soporte para tildes.
USE clash_royale; -- Selecciona la base de datos en la que trabajarán las siguientes instrucciones.
SET NAMES utf8mb4; -- Indica que el texto de este archivo utiliza la codificación UTF-8.

CREATE TABLE usuarios ( -- Guarda las cuentas que pueden iniciar sesión.
    id INT AUTO_INCREMENT PRIMARY KEY, -- Identifica a cada usuario con un número único y automático.
    nombre VARCHAR(60) NOT NULL, -- Guarda el nombre que aparecerá en el header.
    email VARCHAR(120) NOT NULL UNIQUE, -- Impide registrar dos cuentas con el mismo correo.
    password VARCHAR(255) NOT NULL, -- Guarda el hash de la contraseña, nunca la contraseña original.
    rol ENUM('jugador', 'admin') NOT NULL DEFAULT 'jugador', -- Limita los roles y asigna jugador por defecto.
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP -- Guarda automáticamente la fecha y hora del registro.
) ENGINE=InnoDB; -- Usa un motor que permite claves foráneas y transacciones.

CREATE TABLE cartas ( -- Guarda el catálogo de cartas disponible para crear mazos.
    id INT AUTO_INCREMENT PRIMARY KEY, -- Asigna un identificador único a cada carta.
    nombre VARCHAR(80) NOT NULL UNIQUE, -- Evita que existan dos cartas con el mismo nombre.
    tipo ENUM('tropa', 'hechizo', 'estructura') NOT NULL, -- Acepta únicamente uno de los tres tipos indicados.
    elixir DECIMAL(3,1) NOT NULL, -- Guarda el coste numérico con un decimal, por ejemplo 3.0.
    descripcion TEXT NOT NULL -- Permite escribir una explicación más larga de la carta.
) ENGINE=InnoDB; -- Activa el soporte de relaciones para esta tabla.

CREATE TABLE mazos ( -- Guarda los mazos creados por los usuarios.
    id INT AUTO_INCREMENT PRIMARY KEY, -- Identifica cada mazo de forma única.
    usuario_id INT NOT NULL, -- Guarda el identificador del propietario del mazo.
    nombre VARCHAR(80) NOT NULL, -- Guarda el nombre elegido por el propietario.
    estrategia TEXT NOT NULL, -- Explica cómo se quiere utilizar el mazo.
    fecha DATE NOT NULL, -- Guarda la fecha de práctica sin incluir una hora.
    UNIQUE (usuario_id, nombre), -- Impide repetir el nombre de un mazo dentro de la misma cuenta.
    CONSTRAINT fk_mazos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT -- Impide borrar usuarios que aún tengan mazos.
) ENGINE=InnoDB; -- Permite comprobar que el propietario exista en usuarios.

CREATE TABLE mazo_cartas ( -- Relaciona los mazos con sus cartas: un mazo tiene varias y una carta puede estar en varios mazos.
    mazo_id INT NOT NULL, -- Indica a qué mazo pertenece esta relación.
    carta_id INT NOT NULL, -- Indica qué carta se añade a ese mazo.
    PRIMARY KEY (mazo_id, carta_id), -- Evita añadir dos veces la misma carta al mismo mazo.
    CONSTRAINT fk_mc_mazo FOREIGN KEY (mazo_id) REFERENCES mazos(id) ON DELETE CASCADE, -- Al borrar un mazo elimina sus relaciones, pero no las cartas.
    CONSTRAINT fk_mc_carta FOREIGN KEY (carta_id) REFERENCES cartas(id) ON DELETE RESTRICT -- Impide borrar una carta que todavía esté en algún mazo.
) ENGINE=InnoDB; -- Mantiene las relaciones y permite guardar un mazo completo mediante una transacción.

-- Cuentas locales de prueba; los hashes se han generado con password_hash y comprobado con password_verify.
INSERT INTO usuarios (id, nombre, email, password, rol, creado_en) VALUES -- Indica las columnas que rellenará cada fila.
(1, 'Administrador', 'admin@clash.test', '$2y$12$N3TYqL3pOIC/Y1jaCEFpxe0T0or.I4amr9zpOmxAB18qgbksOump2', 'admin', '2026-11-13 10:00:00'), -- Contraseña de prueba: Admin1234.
(2, 'Jugador', 'jugador@clash.test', '$2y$12$MnUp/8VGYZ.8bSJsvqnEyudsRMhsx0VhsoIsGdgU3F5cIcJvLR1VS', 'jugador', '2026-11-13 10:00:00'), -- Contraseña de prueba: Jugador1234.
(3, 'Rival', 'rival@clash.test', '$2y$12$WHJrUlPsli0HRPLN3G3BPePpKnBgimdRnLgUycjnnIqOm6znjZXN6', 'jugador', '2026-11-13 10:00:00'); -- Contraseña de prueba: Rival1234.

INSERT INTO cartas (id, nombre, tipo, elixir, descripcion) VALUES -- Añade doce cartas para poder construir y modificar mazos.
(1, 'Caballero', 'tropa', 3.0, 'Combatiente cuerpo a cuerpo para acompañar un ataque.'), -- Carta de tropa con coste bajo.
(2, 'Arqueras', 'tropa', 3.0, 'Pareja de tropas que ataca a distancia.'), -- Otra tropa disponible en el catálogo.
(3, 'Gigante', 'tropa', 5.0, 'Tropa resistente que permite organizar un ataque.'), -- Carta principal del primer mazo de ejemplo.
(4, 'Mosquetera', 'tropa', 4.0, 'Tropa de apoyo con ataque a distancia.'), -- Carta de apoyo utilizada en los dos mazos.
(5, 'Mini P.E.K.K.A', 'tropa', 4.0, 'Tropa para concentrar daño en un objetivo.'), -- El nombre contiene puntos que se guardan como texto normal.
(6, 'Bombardero', 'tropa', 2.0, 'Tropa de apoyo para enfrentarse a grupos terrestres.'), -- Ejemplo de carta de dos puntos de elixir.
(7, 'Esqueletos', 'tropa', 1.0, 'Grupo de tropas para distraer y acompañar la defensa.'), -- Ejemplo de carta de un punto de elixir.
(8, 'Duendes', 'tropa', 2.0, 'Grupo de tropas rápidas de cuerpo a cuerpo.'), -- Carta que aparece en el segundo mazo.
(9, 'Flechas', 'hechizo', 3.0, 'Hechizo para atacar una zona.'), -- Ejemplo de carta del tipo hechizo.
(10, 'Bola de Fuego', 'hechizo', 4.0, 'Hechizo de daño concentrado en una zona.'), -- Segundo hechizo disponible.
(11, 'Cañón', 'estructura', 3.0, 'Edificio defensivo para proteger el campo.'), -- Ejemplo de carta del tipo estructura.
(12, 'Torre Infernal', 'estructura', 5.0, 'Edificio defensivo para concentrar daño en un objetivo.'); -- No está en ningún mazo inicial y permite probar su eliminación.

INSERT INTO mazos (id, usuario_id, nombre, estrategia, fecha) VALUES -- Crea dos mazos con propietarios distintos.
(1, 2, 'Gigante clásico', 'Acompañar al Gigante con tropas de apoyo y reservar los hechizos para defender.', '2026-11-13'), -- Este mazo pertenece a la cuenta Jugador.
(2, 3, 'Defensa rápida', 'Defender con cartas de coste bajo y aprovechar las tropas que sobrevivan.', '2026-11-13'); -- Este mazo pertenece a la cuenta Rival.

INSERT INTO mazo_cartas (mazo_id, carta_id) VALUES -- Añade exactamente ocho cartas diferentes a cada mazo inicial.
(1, 1), -- Añade Caballero al mazo Gigante clásico.
(1, 2), -- Añade Arqueras al mazo Gigante clásico.
(1, 3), -- Añade Gigante al mazo Gigante clásico.
(1, 4), -- Añade Mosquetera al mazo Gigante clásico.
(1, 5), -- Añade Mini P.E.K.K.A al mazo Gigante clásico.
(1, 6), -- Añade Bombardero al mazo Gigante clásico.
(1, 9), -- Añade Flechas al mazo Gigante clásico.
(1, 10), -- Añade Bola de Fuego al mazo Gigante clásico.
(2, 1), -- Añade Caballero al mazo Defensa rápida.
(2, 2), -- Añade Arqueras al mazo Defensa rápida.
(2, 4), -- Añade Mosquetera al mazo Defensa rápida.
(2, 7), -- Añade Esqueletos al mazo Defensa rápida.
(2, 8), -- Añade Duendes al mazo Defensa rápida.
(2, 9), -- Añade Flechas al mazo Defensa rápida.
(2, 10), -- Añade Bola de Fuego al mazo Defensa rápida.
(2, 11); -- Añade Cañón al mazo Defensa rápida y termina la inserción.
