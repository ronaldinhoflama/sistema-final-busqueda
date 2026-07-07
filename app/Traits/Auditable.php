<?php
namespace App\Traits;

use App\Models\Auditoria;

trait Auditable
{
    protected static function camposExcluidosAuditoria(): array
    {
        return ['pasword', 'remember_token', 'documento_img'];
    }

    public static function bootAuditable(): void
    {
        static::created(function ($modelo) {
            $atributos = collect($modelo->getAttributes())
                ->except(static::camposExcluidosAuditoria())
                ->toArray();
            Auditoria::registrar('crear', $modelo, null, $atributos);
        });

        static::updated(function ($modelo) {
            $anteriores = [];
            $nuevos = [];
            foreach ($modelo->getChanges() as $campo => $valorNuevo) {
                if (in_array($campo, array_merge(['updated_at'], static::camposExcluidosAuditoria()))) {
                    continue;
                }
                $anteriores[$campo] = $modelo->getOriginal($campo);
                $nuevos[$campo] = $valorNuevo;
            }
            if (empty($nuevos)) {
                return;
            }
            Auditoria::registrar('actualizar', $modelo, $anteriores, $nuevos);
        });

        static::deleted(function ($modelo) {
            $atributos = collect($modelo->getAttributes())
                ->except(static::camposExcluidosAuditoria())
                ->toArray();
            Auditoria::registrar('eliminar', $modelo, $atributos, null);
        });
    }
}