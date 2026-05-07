-- Creación de la base de datos
CREATE DATABASE IF NOT EXISTS tp_computacion;
USE tp_computacion;

-- Borrado de tablas previas
DROP TABLE IF EXISTS Mediciones;
DROP TABLE IF EXISTS Sensores;
DROP TABLE IF EXISTS Estaciones;

-- 1. MODELADO DE DATOS
CREATE TABLE Estaciones (
    id_estacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    latitud DECIMAL(10, 8),
    longitud DECIMAL(11, 8),
    localidad VARCHAR(100),
    provincia VARCHAR(100),
    pais VARCHAR(100)
);

CREATE TABLE Sensores (
    id_sensor INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(50),
    id_estacion INT,
    FOREIGN KEY (id_estacion) REFERENCES Estaciones(id_estacion)
);

CREATE TABLE Mediciones (
    id_medicion INT AUTO_INCREMENT PRIMARY KEY,
    valor DECIMAL(10, 2),
    fecha DATE,
    hora TIME,
    id_sensor INT,
    FOREIGN KEY (id_sensor) REFERENCES Sensores(id_sensor)
);

-- 2. CARGA DE DATOS (6 Estaciones y valores)
INSERT INTO Estaciones (nombre, latitud, longitud, localidad, provincia, pais) VALUES
('Central Villa Ballester', 34.5400377, -58.5588413, 'Villa Ballester', 'Buenos Aires', 'Argentina'),
('Estación Gesell', -37.2639000, -56.9730000, 'Villa Gesell', 'Buenos Aires', 'Argentina'),
('Nodo Tesei', -34.6133000, -58.6361000, 'Villa Tesei', 'Buenos Aires', 'Argentina'),
('Central Rosario', -32.9468000, -60.6393000, 'Rosario', 'Santa Fe', 'Argentina'),
('Estación Cordobesa', -31.4135000, -64.1811000, 'Córdoba', 'Córdoba', 'Argentina'),
('Planta Mendoza', -32.8895000, -68.8458000, 'Mendoza', 'Mendoza', 'Argentina');

INSERT INTO Sensores (tipo, id_estacion) VALUES
('Corriente', 1), ('Tensión', 1), ('Potencia', 1),
('Corriente', 2), ('Potencia', 2),
('Tensión', 3), ('Coseno Phi', 4);

INSERT INTO Mediciones (valor, fecha, hora, id_sensor) VALUES
(15.5, CURDATE(), '10:30:00', 1),
(220.0, '2026-04-15', '08:00:00', 2),
(500.0, CURDATE(), '12:00:00', 3),
(12.2, CURDATE(), '09:15:00', 4),
(218.5, '2026-04-10', '14:20:00', 2);

-- 3. QUERIES DEL TP
-- 1. Listado ordenado
SELECT tipo FROM Sensores ORDER BY tipo ASC;

-- 2. Cantidad por central
SELECT E.nombre, COUNT(S.id_sensor) AS cantidad FROM Estaciones E LEFT JOIN Sensores S ON E.id_estacion = S.id_estacion GROUP BY E.nombre;

-- 3. Listado por Coordenadas
SELECT S.tipo FROM Sensores S JOIN Estaciones E ON S.id_estacion = E.id_estacion WHERE E.latitud = 34.5400377 AND E.longitud = -58.5588413;

-- 4. Localidades con "V"
SELECT S.tipo, E.localidad FROM Sensores S JOIN Estaciones E ON S.id_estacion = E.id_estacion WHERE E.localidad LIKE 'V%';

-- 5. Promedio Corriente Hoy Ballester
SELECT AVG(M.valor) FROM Mediciones M JOIN Sensores S ON M.id_sensor = S.id_sensor JOIN Estaciones E ON S.id_estacion = E.id_estacion WHERE E.localidad = 'Villa Ballester' AND S.tipo = 'Corriente' AND M.fecha = CURDATE();

-- 6. Máximo Potencia Hoy Ballester
SELECT MAX(M.valor) FROM Mediciones M JOIN Sensores S ON M.id_sensor = S.id_sensor JOIN Estaciones E ON S.id_estacion = E.id_estacion WHERE E.localidad = 'Villa Ballester' AND S.tipo = 'Potencia' AND M.fecha = CURDATE();

-- 7. Mínimo Tensión Abril Ballester
SELECT MIN(M.valor) FROM Mediciones M JOIN Sensores S ON M.id_sensor = S.id_sensor JOIN Estaciones E ON S.id_estacion = E.id_estacion WHERE E.localidad = 'Villa Ballester' AND S.tipo = 'Tensión' AND MONTH(M.fecha) = 4;