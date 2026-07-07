<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Persona;
use App\Models\Usuario;
use App\Models\TipoDocumento;
use App\Models\Departamento;
use App\Models\ArchivadoEn;
use App\Models\Correspondencia;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->warn('--------------------------------------------------');
        $this->command->info('⏳ INICIANDO EL SEMBRADO DE DATOS (SEEDER GENERAL)');
        $this->command->warn('--------------------------------------------------');

        // 1. Catálogo: Tipos de Documento
        foreach (['Oficio', 'Memorándum', 'Resolución', 'Certificado', 'Circular', 'Contrato', 'Informe', 'Acta'] as $t) {
            TipoDocumento::firstOrCreate(['tipo' => $t]);
        }
        $this->command->info('✓ Catálogo: Tipos de documento cargados.');

        // 2. Catálogo: Departamentos
        foreach (['Rectorado', 'Decanato', 'Secretaría Académica', 'Secretaría Administrativa', 'Recursos Humanos', 'Finanzas', 'Informática', 'Biblioteca'] as $d) {
            Departamento::firstOrCreate(['nombre' => $d]);
        }
        $this->command->info('✓ Catálogo: Departamentos cargados.');

        // 3. Catálogo: Archivadores
        foreach (['Archivo Central', 'Secretaría Facultad', 'Caja A1', 'Caja A2', 'Estante 3B', 'Bóveda Principal'] as $a) {
            ArchivadoEn::firstOrCreate(['nombre' => $a]);
        }
        $this->command->info('✓ Catálogo: Archivadores físicos cargados.');

        // 4. Cuentas de Acceso: Administrador del Sistema
        $adminPersona = Persona::firstOrCreate(
            ['ci' => '00000001'],
            ['nombre' => 'Administrador Sistema', 'telefono' => '70000001']
        );
        $usuarioAdmin = Usuario::firstOrCreate(
            ['usuario' => 'admin'],
            [
                'id_persona' => $adminPersona->id_persona,
                'pasword'    => Hash::make('admin123'),
                'rol'        => 'admin_sistema',
                'activo'     => true,
            ]
        );

        // 5. Cuentas de Acceso: Administrador de Unidad
        $unidadPersona = Persona::firstOrCreate(
            ['ci' => '00000002'],
            ['nombre' => 'Administrador Unidad', 'telefono' => '70000002']
        );
        $usuarioUnidad = Usuario::firstOrCreate(
            ['usuario' => 'unidad'],
            [
                'id_persona' => $unidadPersona->id_persona,
                'pasword'    => Hash::make('unidad123'),
                'rol'        => 'admin_unidad',
                'activo'     => true,
            ]
        );
        $this->command->info('✓ Roles y Usuarios base desplegados con éxito.');

        // 6. Registros de Correspondencia de Prueba (Simulados alineados a los 3 estados)
        $tipo       = TipoDocumento::first();
        $archivador = ArchivadoEn::first();
        $depto      = Departamento::first();

        // Registro 1: Estado "recibido" (Procedencia: Departamento)
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0001'],
            [
                'fecha'               => now()->toDateString(),
                'hora'                => now()->format('H:i:s'),
                'detalle'             => 'Solicitud de apertura para la inscripción al curso de admisión universitaria.',
                'id_usuario_recibido' => $usuarioAdmin->id_usuario,
                'recibido_por'        => $usuarioAdmin->usuario,
                'id_tipo'             => $tipo?->id_tipo,
                'id_usuario'          => $usuarioAdmin->id_usuario,
                'id_departamento'     => $depto?->id_departamento,
                'estado'              => 'recibido'
            ]
        );

        // Registro 2: Estado "en_progreso" (Procedencia: Facultad externa ID 1)
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0002'],
            [
                'fecha'               => now()->toDateString(),
                'hora'                => now()->format('H:i:s'),
                'detalle'             => 'Habilitación de credenciales para acceso al sistema del correo institucional.',
                'id_usuario_recibido' => $usuarioUnidad->id_usuario,
                'recibido_por'        => $usuarioUnidad->usuario,
                'id_tipo'             => $tipo?->id_tipo,
                'id_usuario'          => $usuarioUnidad->id_usuario,
                'id_facultad'         => 1, // Mapeado a la tabla externa alm_
                'estado'              => 'en_progreso',
                'id_usuario_asignado' => $usuarioUnidad->id_usuario,
                'fecha_asignacion'    => now()
            ]
        );

        // Registro 3: Estado "finalizado" (Procedencia: Carrera externa ID 1)
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0003'],
            [
                'fecha'               => now()->toDateString(),
                'hora'                => now()->format('H:i:s'),
                'detalle'             => 'Designación de docente encargado de la comisión académica evaluadora.',
                'providencia'         => 'Aprobado formalmente, remitir la documentación física pertinente a Decanato.',
                'ruta_destino'        => 'Decanato de la Facultad de Ciencias Económicas',
                'id_usuario_recibido' => $usuarioAdmin->id_usuario,
                'recibido_por'        => $usuarioAdmin->usuario,
                'id_tipo'             => $tipo?->id_tipo,
                'id_archivador'       => $archivador?->id_archivador,
                'id_usuario'          => $usuarioAdmin->id_usuario,
                'id_facultad'         => 1,
                'id_programa'         => 1, // Mapeado a la tabla externa alm_
                'estado'              => 'finalizado',
                'id_usuario_asignado' => $usuarioUnidad->id_usuario,
                'fecha_asignacion'    => now()->subHours(2),
                'fecha_finalizado'    => now()
            ]
        );
        $this->command->info('✓ Registros simulados de correspondencia insertados (Estados: recibido, en_progreso, finalizado).');

        $this->command->warn('--------------------------------------------------');
        $this->command->info('👍 PROCESO COMPLETADO CORRECTAMENTE.');
        $this->command->info('   Acceso Admin  -> usuario: admin   | pass: admin123');
        $this->command->info('   Acceso Unidad -> usuario: unidad  | pass: unidad123');
        $this->command->warn('--------------------------------------------------');
    }
}