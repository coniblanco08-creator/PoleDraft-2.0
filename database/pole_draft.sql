DROP DATABASE IF EXISTS pole_draft;
CREATE DATABASE pole_draft CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pole_draft;

CREATE TABLE niveles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(40) NOT NULL UNIQUE,
  descripcion VARCHAR(180) NOT NULL
);

CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  descripcion VARCHAR(180) NOT NULL
);

CREATE TABLE movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  descripcion VARCHAR(255) NOT NULL,
  nivel_id INT NOT NULL,
  categoria_id INT NOT NULL,
  dificultad DECIMAL(5,2) NOT NULL,
  tecnica DECIMAL(5,2) NOT NULL,
  artistica DECIMAL(5,2) NOT NULL,
  FOREIGN KEY (nivel_id) REFERENCES niveles(id),
  FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  INDEX idx_mov_nivel_categoria (nivel_id, categoria_id)
);

CREATE TABLE partidas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_rutina VARCHAR(80) NOT NULL,
  nivel_id INT NOT NULL,
  cantidad_movimientos TINYINT NOT NULL DEFAULT 8,
  fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado ENUM('en_curso','finalizada') NOT NULL DEFAULT 'en_curso',
  sorteos_usados TINYINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (nivel_id) REFERENCES niveles(id)
);

CREATE TABLE equipo_partida (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partida_id INT NOT NULL,
  movimiento_id INT NOT NULL,
  slot TINYINT NOT NULL,
  FOREIGN KEY (partida_id) REFERENCES partidas(id) ON DELETE CASCADE,
  FOREIGN KEY (movimiento_id) REFERENCES movimientos(id),
  UNIQUE (partida_id, slot),
  UNIQUE (partida_id, movimiento_id)
);

CREATE TABLE resultados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partida_id INT NOT NULL UNIQUE,
  puntuacion_final DECIMAL(5,2) NOT NULL,
  tecnica DECIMAL(5,2) NOT NULL,
  artistica DECIMAL(5,2) NOT NULL,
  dificultad DECIMAL(5,2) NOT NULL,
  variedad DECIMAL(5,2) NOT NULL,
  comentario VARCHAR(255) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (partida_id) REFERENCES partidas(id) ON DELETE CASCADE
);

INSERT INTO niveles (id,nombre,descripcion) VALUES
(1,'Principiante','Elementos básicos para conocer la barra y construir una secuencia inicial.'),
(2,'Intermedio','Movimientos que requieren mayor control, fuerza, coordinación y fluidez.'),
(3,'Avanzado','Elementos de alta exigencia técnica y combinaciones complejas.');

INSERT INTO categorias (id,nombre,descripcion) VALUES
(1,'Spins','Giros alrededor de la barra.'),
(2,'Tricks','Figuras estáticas y posiciones de fuerza.'),
(3,'Transiciones','Elementos para conectar movimientos.'),
(4,'Floorwork','Trabajo coreográfico realizado en el piso.'),
(5,'Combos','Combinaciones de varios elementos.');

INSERT INTO movimientos (nombre,descripcion,nivel_id,categoria_id,dificultad,tecnica,artistica) VALUES
('Fireman Spin','Giro básico con agarre y piernas juntas.',1,1,35,65,60),
('Chair Spin','Giro sentado con apertura de piernas.',1,1,40,68,65),
('Front Hook Spin','Giro con una pierna enganchada por delante.',1,1,45,72,68),
('Back Hook Spin','Giro con la pierna enganchada por detrás.',1,1,48,74,70),
('Crucifix','Figura vertical de fuerza con el cuerpo separado de las manos.',1,2,50,75,68),
('Step Around','Entrada caminada para iniciar un giro o transición.',1,3,30,60,58),
('Body Wave','Onda corporal utilizada para enlazar elementos.',1,3,35,64,75),
('Floor Spin','Giro coreográfico realizado cerca del piso.',1,4,38,62,78),
('Knee Slide','Deslizamiento controlado con una rodilla apoyada.',1,4,34,58,76),
('Spin Combo','Secuencia inicial de dos giros conectados.',1,5,48,70,72),
('Attitude Spin','Giro con una pierna flexionada y línea corporal abierta.',2,1,58,78,77),
('Carousel Spin','Giro dinámico con extensión corporal.',2,1,62,80,82),
('Peter Pan','Figura lateral con piernas abiertas y control corporal.',2,2,62,80,78),
('Gemini','Inversión con pierna superior enganchada.',2,2,70,84,82),
('Scorpio','Inversión con agarre de pierna y extensión posterior.',2,2,73,86,86),
('Pirouette','Giro corporal para cambiar la orientación de la secuencia.',2,3,52,76,80),
('Shoulder Roll','Transición rodando sobre hombros hacia el piso.',2,3,56,78,84),
('Leg Wave','Onda de piernas para acompañar la música.',2,4,46,70,88),
('Floor Split','Extensión de piernas en el piso integrada a la coreografía.',2,4,60,76,90),
('Trick Combo','Secuencia de figura y transición.',2,5,68,84,84),
('Phoenix Spin','Giro avanzado con extensión y control de piernas.',3,1,82,91,92),
('Ayesha','Equilibrio invertido sostenido sobre la barra.',3,2,88,94,90),
('Iron X','Posición de fuerza lateral con brazos extendidos.',3,2,96,98,94),
('Split Transition','Cambio de posición con extensión de piernas.',3,3,78,90,91),
('Inversion Combo','Secuencia invertida con cambio de figura.',3,5,90,95,93),
('Aerial Floor Flow','Secuencia avanzada de floorwork con cambios de nivel.',3,4,76,88,95);

-- Ampliación del catálogo: 15 movimientos por nivel (45 en total).
INSERT INTO movimientos (nombre,descripcion,nivel_id,categoria_id,dificultad,tecnica,artistica) VALUES
-- PRINCIPIANTE: 5 nuevos (15 en total)
('Basic Walk','Caminata controlada alrededor de la barra para enlazar el inicio de la secuencia.',1,3,28,58,68),
('Dip Turn','Giro simple con apoyo y cambio de dirección.',1,1,38,64,66),
('Front Attitude','Posición básica con una pierna flexionada y control del eje.',1,2,42,68,70),
('Floor Mermaid','Figura sentada en el piso con extensión lateral del torso.',1,4,32,58,78),
('Step Spin Combo','Combinación inicial de pasos y un giro sencillo.',1,5,45,68,72),
-- INTERMEDIO: 5 nuevos (15 en total)
('Reverse Grab Spin','Giro con agarre invertido y control del desplazamiento.',2,1,64,82,79),
('Extended Butterfly','Figura lateral extendida que requiere fuerza y estabilidad.',2,2,72,86,84),
('Shoulder Mount Prep','Transición preparatoria de fuerza y control hacia una inversión.',2,3,68,84,80),
('Floor Shoulder Bridge','Puente de hombros integrado a una transición coreográfica.',2,4,54,74,86),
('Gemini to Scorpio','Combinación de dos posiciones invertidas con transición controlada.',2,5,76,88,86),
-- AVANZADO: 9 nuevos (15 en total)
('Jade Split','Figura invertida con apertura amplia de piernas y control corporal.',3,2,88,94,96),
('Brass Monkey','Posición invertida de alta exigencia con agarre y enganche de piernas.',3,2,90,95,91),
('Deadlift','Entrada de fuerza hacia una posición elevada sin impulso.',3,2,98,99,90),
('Advanced Aerial Spin','Giro aéreo avanzado con extensión y control continuo.',3,1,86,94,93),
('Shoulder Mount Spin','Giro iniciado desde una inversión de fuerza.',3,1,94,98,92),
('Aerial Regrip Transition','Cambio avanzado de agarres durante una secuencia aérea.',3,3,92,97,90),
('Dynamic Inversion Flow','Transición dinámica entre inversiones y posiciones de fuerza.',3,3,91,96,94),
('Advanced Floor Flow','Secuencia de floorwork con cambios de nivel y enlaces fluidos.',3,4,82,91,98),
('Aerial Combo Sequence','Combinación avanzada de giro, inversión y transición aérea.',3,5,96,98,96);

