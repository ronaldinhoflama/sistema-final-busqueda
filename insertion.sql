-- Crear tablas de contingencia que simulan la DB externa académica de la UATF
CREATE TABLE IF NOT EXISTS alm_programas_facultades (
    ID_Facultad SERIAL PRIMARY KEY,
    Facultad VARCHAR(150) NOT NULL
);

CREATE TABLE IF NOT EXISTS alm_programas (
    ID_Programa SERIAL PRIMARY KEY,
    Programa VARCHAR(150) NOT NULL,
    ID_Facultad INT
);

-- Vaciar registros previos de simulacro por si acaso
TRUNCATE TABLE alm_programas RESTART IDENTITY CASCADE;
TRUNCATE TABLE alm_programas_facultades RESTART IDENTITY CASCADE;

-- Inserción limpia: Facultades de la UATF
INSERT INTO alm_programas_facultades (Facultad) VALUES
('Facultad de Ciencias Económicas y Financieras'),
('Facultad de Ciencias Sociales'),
('Facultad de Ciencias Agrícolas y Pecuarias'),
('Facultad de Ciencias Jurídicas y Políticas'),
('Facultad de Ciencias de la Salud');

-- Inserción limpia: Carreras / Programas académicos correspondientes
INSERT INTO alm_programas (Programa, ID_Facultad) VALUES
('Ingeniería Comercial', 1),
('Contaduría Pública', 1),
('Ingeniería Financiera', 1),
('Trabajo Social', 2),
('Comunicación Social', 2),
('Ingeniería Agronómica', 3),
('Medicina Veterinaria y Zootecnia', 3),
('Derecho', 4),
('Ciencias Políticas', 4),
('Medicina', 5),
('Enfermería', 5);