# Sistema UATF - Correspondencia

## Requisitos
- PHP >= 8.1
- Composer
- PostgreSQL
- Extensión `pdo_pgsql` habilitada

## 1. Configuración inicial

Copiar el archivo de entorno (si no existe) y ajustar credenciales:

```bash
cp .env.example .env
```

Verificar en `.env` que apunte a la base correcta:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sistema_busqueda
DB_USERNAME=postgres
DB_PASSWORD=admin
```

Instalar dependencias y generar key (si es necesario):

```bash
composer install
php artisan key:generate
```

## 2. Crear la base de datos

Si la base `sistema_busqueda` no existe, crearla desde PostgreSQL:

```bash
psql -U postgres -c "CREATE DATABASE sistema_busqueda;"
```

## 3. Migrar y sembrar datos base

Ejecuta las migraciones y corre el seeder base (catálogos + usuarios) en un solo paso:

```bash
php artisan migrate:fresh --seed
```

Esto va a:
- Borrar y recrear todas las tablas del sistema (persona, tipo_documento, archivado_en, departamentos, usuarios, correspondencia).
- Crear los catálogos base (tipos de documento, departamentos, archivadores).
- Crear 2 usuarios de prueba:
  - **admin** / `admin123` (rol: admin_sistema)
  - **unidad** / `unidad123` (rol: admin_unidad)

Esto **no** crea registros de correspondencia de prueba. Si los querés, ver el paso 3.1.

Si solo querés migrar sin borrar nada (primera vez, base vacía):

```bash
php artisan migrate
php artisan db:seed
```

## 3.1 (Opcional) Sembrar datos de prueba de correspondencia

Solo si necesitás probar la búsqueda/listado con registros de ejemplo (uno por cada tipo de procedencia: Departamento, Facultad, Facultad+Carrera):

```bash
php artisan db:seed --class=TestDataSeeder
```

## 4. Levantar el servidor

```bash
php artisan serve
```

Abrir en el navegador: `http://127.0.0.1:8000`

## 5. Probar el login

Ir a la vista de login y entrar con cualquiera de los 2 usuarios de prueba:

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| admin   | admin123  | admin_sistema |
| unidad  | unidad123 | admin_unidad |

## 6. Comandos útiles durante el desarrollo

Revertir la última migración:
```bash
php artisan migrate:rollback
```

Borrar todas las tablas y volver a migrar + sembrar solo lo base (reset completo):
```bash
php artisan migrate:fresh --seed
```

Correr solo el seeder de datos de prueba de correspondencia:
```bash
php artisan db:seed --class=TestDataSeeder
```

Ver estado de las migraciones:
```bash
php artisan migrate:status
```

Limpiar caché de configuración (si algo no toma cambios del `.env`):
```bash
php artisan config:clear
php artisan cache:clear
```
## 7. Testear con la DB externa (alm_*)

Las tablas `alm_programas_facultades` y `alm_programas` pertenecen a otra base de datos
externa y NO tienen migración ni Model en este proyecto. Para pruebas locales, se crean
e insertan manualmente con SQL puro (no usar artisan), después de correr `php artisan migrate`.

Conectarse a la base y pegar este bloque completo:

```sql
-- Crear tablas (simulan la DB externa, solo para pruebas locales)
CREATE TABLE alm_programas_facultades (
    ID_Facultad SERIAL PRIMARY KEY,
    Facultad VARCHAR(150) NOT NULL
);

CREATE TABLE alm_programas (
    ID_Programa SERIAL PRIMARY KEY,
    Programa VARCHAR(150) NOT NULL,
    ID_Facultad INT
);

-- Datos de prueba: Facultades
INSERT INTO alm_programas_facultades (Facultad) VALUES
('Facultad de Ciencias Económicas y Financieras'),
('Facultad de Ciencias Sociales'),
('Facultad de Ciencias Agrícolas y Pecuarias'),
('Facultad de Ciencias Jurídicas y Políticas'),
('Facultad de Ciencias de la Salud');

-- Datos de prueba: Programas/Carreras (relacionados por ID_Facultad)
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
```

Verificar que quedó bien:
```sql
SELECT * FROM alm_programas_facultades;
SELECT * FROM alm_programas;
```

Deberías ver 5 facultades y 11 programas relacionados por `ID_Facultad`.

## 8. Novedades de esta actualización

### 8.1 Login por nombre de usuario
El login ahora valida contra el campo `usuario` de la tabla `usuarios` (antes validaba
contra `persona.ci`). Usa las mismas credenciales de la tabla de prueba (`admin` / `admin123`,
`unidad` / `unidad123`).

### 8.2 Migraciones nuevas
Después de actualizar el código, correr:
```bash
php artisan migrate
```
Esto agrega a `correspondencia` las columnas `estado`, `id_usuario_asignado`,
`fecha_asignacion`, `fecha_finalizado`, `created_at` y `updated_at`; y crea la tabla
`auditorias`.

### 8.3 Flujo de 3 estados
- **Recibido**: automático al crear el documento.
- **En Progreso**: botón "Asignar" en la tabla → modal para elegir personal → guarda
  `id_usuario_asignado` y `fecha_asignacion`.
- **Finalizado**: botón "Archivar / Finalizar" (solo visible si está "En Progreso") →
  modal para indicar "Archivado en" (+ Providencia y Ruta-Destino opcionales) → guarda
  `fecha_finalizado`.

### 8.4 Validación en tiempo real del código
El formulario de Crear/Editar correspondencia ahora se envía por `fetch` (AJAX). Si el
`codigo` ya existe, el servidor responde 422 y el mensaje "The codigo has already been
taken." se muestra dentro del propio modal, sin recargar la página. Al cerrar el modal
manualmente el mensaje se limpia.

### 8.5 Auditoría interna
Toda acción crítica (login, logout, creación/actualización/eliminación de correspondencia
y usuarios) queda registrada en la tabla `auditorias` (sin vista web, solo consulta por
SQL o `php artisan tinker`):
```bash
php artisan tinker
>>> App\Models\Auditoria::latest()->take(20)->get();
```

### 8.6 Probar sesiones simultáneas en 2 dispositivos
1. Iniciar sesión con el usuario `admin` en la laptop (navegador normal).
2. Iniciar sesión con el usuario `unidad` en el celular (o en una ventana de incógnito).
3. Verificar que cada dispositivo mantiene su propia sesión y su propio nombre/rol en la
   topbar, sin mezclarse. Esto funciona porque Laravel usa una cookie de sesión distinta
   por navegador/dispositivo (`SESSION_DRIVER=database` en `.env`); no requiere código
   adicional, solo mantener `session()->regenerate()` en el login (ya incluido).