<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Persona;
use App\Models\Usuario;
use App\Models\TipoDocumento;
use App\Models\Departamento;
use App\Models\ArchivadoEn;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tipos de Documento
        foreach (['Oficio','Memorándum','Resolución','Certificado','Circular','Contrato','Informe','Acta'] as $t) {
            TipoDocumento::firstOrCreate(['tipo' => $t]);
        }

        // Departamentos
        foreach (['Rectorado','Decanato','Secretaría Académica','Secretaría Administrativa','Recursos Humanos','Finanzas','Informática','Biblioteca'] as $d) {
            Departamento::firstOrCreate(['nombre' => $d]);
        }

        // Archivadores
        foreach (['Archivo Central','Secretaría Facultad','Caja A1','Caja A2','Estante 3B','Bóveda Principal'] as $a) {
            ArchivadoEn::firstOrCreate(['nombre' => $a]);
        }

        // Admin Sistema
        $adminPersona = Persona::firstOrCreate(
            ['ci' => '00000001'],
            ['nombre' => 'Administrador Sistema', 'telefono' => '70000001']
        );
        if (!$adminPersona->usuario) {
            Usuario::create([
                'id_persona' => $adminPersona->id_persona,
                'usuario'    => 'admin',
                'pasword'    => Hash::make('admin123'),
                'rol'        => 'admin_sistema',
                'activo'     => true,
            ]);
        }

        // Admin Unidad
        $unidadPersona = Persona::firstOrCreate(
            ['ci' => '00000002'],
            ['nombre' => 'Administrador Unidad', 'telefono' => '70000002']
        );
        if (!$unidadPersona->usuario) {
            Usuario::create([
                'id_persona' => $unidadPersona->id_persona,
                'usuario'    => 'unidad',
                'pasword'    => Hash::make('unidad123'),
                'rol'        => 'admin_unidad',
                'activo'     => true,
            ]);
        }

        $this->command->info('✓ Datos base creados correctamente.');
        $this->command->info('  Admin Sistema → usuario: admin  | pass: admin123');
        $this->command->info('  Admin Unidad  → usuario: unidad | pass: unidad123');
    }
}