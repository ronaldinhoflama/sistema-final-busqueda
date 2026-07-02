<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Correspondencia;
use App\Models\TipoDocumento;
use App\Models\ArchivadoEn;
use App\Models\Departamento;
use App\Models\Usuario;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        $tipo        = TipoDocumento::first();
        $archivador  = ArchivadoEn::first();
        $departamento = Departamento::first();
        $usuarioAdmin  = Usuario::where('usuario', 'admin')->first();
        $usuarioUnidad = Usuario::where('usuario', 'unidad')->first();

        // NOTA: id_facultad e id_programa son valores sueltos de prueba,
        // ya que esas tablas viven en otra base de datos externa.

        // Caso 1: procedencia = Departamento
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0001'],
            [
                'fecha'   => now()->toDateString(),
                'hora'    => now()->toTimeString(),
                'detalle' => 'Solicitud de apertura para la inscripción al curso de admisión',
                'id_usuario_recibido' => $usuarioAdmin?->id_usuario,
                'recibido_por' => $usuarioAdmin?->usuario,
                'id_tipo' => $tipo?->id_tipo,
                'id_archivador' => $archivador?->id_archivador,
                'id_usuario' => $usuarioAdmin?->id_usuario,
                'id_departamento' => $departamento?->id_departamento,
            ]
        );

        // Caso 2: procedencia = Facultad
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0002'],
            [
                'fecha'   => now()->toDateString(),
                'hora'    => now()->toTimeString(),
                'detalle' => 'Habilitar el sistema del correo institucional',
                'id_usuario_recibido' => $usuarioUnidad?->id_usuario,
                'recibido_por' => $usuarioUnidad?->usuario,
                'id_tipo' => $tipo?->id_tipo,
                'id_archivador' => $archivador?->id_archivador,
                'id_usuario' => $usuarioUnidad?->id_usuario,
                'id_facultad' => 1, // valor de prueba, tabla externa
            ]
        );

        // Caso 3: procedencia = Facultad + Carrera
        Correspondencia::firstOrCreate(
            ['codigo' => 'R-0003'],
            [
                'fecha'   => now()->toDateString(),
                'hora'    => now()->toTimeString(),
                'detalle' => 'Designación de responsable académico',
                'providencia' => 'Aprobado, remitir a Decanato',
                'ruta_destino' => 'Decanato Facultad de Ciencias Económicas',
                'id_usuario_recibido' => $usuarioAdmin?->id_usuario,
                'recibido_por' => $usuarioAdmin?->usuario,
                'id_tipo' => $tipo?->id_tipo,
                'id_archivador' => $archivador?->id_archivador,
                'id_usuario' => $usuarioAdmin?->id_usuario,
                'id_facultad' => 1,   // valor de prueba, tabla externa
                'id_programa' => 1,   // valor de prueba, tabla externa
            ]
        );

        $this->command->info('✓ Correspondencia de prueba creada (3 registros).');
    }
}