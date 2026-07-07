-- =============================================================================
-- SCRIPT SQL BASE (ejecutar en terminal con psql, ANTES de las migraciones)
-- =============================================================================

-- 1. CREACIÓN DE LA BASE DE DATOS
CREATE DATABASE sistema_busqueda;
\c sistema_busqueda;

-- 2. TABLAS EXTERNAS / LEGADAS QUE NO SE MANEJAN POR MIGRACIONES DE LARAVEL
--    (se consultan directamente vía DB::table() en CorrespondenciaController)

CREATE TABLE IF NOT EXISTS alm_programas_facultades (
    id_facultad SERIAL PRIMARY KEY,
    facultad VARCHAR(150) NOT NULL
);

CREATE TABLE IF NOT EXISTS alm_programas (
    id_programa SERIAL PRIMARY KEY,
    programa VARCHAR(150) NOT NULL,
    id_facultad INT
);

-- 3. DATOS DE EJEMPLO (opcional, para pruebas locales)
INSERT INTO alm_programas_facultades (facultad) VALUES
    ('Facultad de Ciencias Económicas'),
    ('Facultad de Ingeniería');

INSERT INTO alm_programas (programa, id_facultad) VALUES
    ('Contaduría Pública', 1),
    ('Administración de Empresas', 1),
    ('Ingeniería de Sistemas', 2);