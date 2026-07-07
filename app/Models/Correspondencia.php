<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Correspondencia extends Model
{
    use HasFactory;

    protected $table = 'correspondencia';
    protected $primaryKey = 'id_correspondencia';
    public $timestamps = true;

    protected $fillable = [
        'fecha', 'hora', 'codigo', 'detalle', 'providencia', 'ruta_destino',
        'id_usuario_recibido', 'recibido_por', 'documento_img', 'documento_nombre',
        'documento_mime', 'horas', 'id_tipo', 'id_archivador', 'id_usuario',
        'id_departamento', 'id_facultad', 'id_programa', 'estado',
        'id_usuario_asignado', 'fecha_asignacion', 'fecha_finalizado'
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
        'fecha_asignacion' => 'datetime',
        'fecha_finalizado' => 'datetime',
    ];

    protected $appends = ['tiene_archivo'];

    public function getTieneArchivoAttribute()
    {
        return !empty($this->documento_img);
    }

    public function tipo()
    {
        return $this->belongsTo(TipoDocumento::class, 'id_tipo', 'id_tipo');
    }

    public function archivador()
    {
        return $this->belongsTo(ArchivadoEn::class, 'id_archivador', 'id_archivador');
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'id_departamento', 'id_departamento');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
    
    public function usuarioRecibido()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_recibido', 'id_usuario');
    }

    public function usuarioAsignado()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_asignado', 'id_usuario');
    }

    public function scopeBuscar($query, $term)
    {
        if (empty(trim($term))) return $query;
        $term = '%' . trim($term) . '%';

        return $query->where(function ($query) use ($term) {
            $query->where('codigo', 'ILIKE', $term)
                  ->orWhere('detalle', 'ILIKE', $term)
                  ->orWhere('providencia', 'ILIKE', $term)
                  ->orWhere('ruta_destino', 'ILIKE', $term)
                  ->orWhere('recibido_por', 'ILIKE', $term);

            $query->orWhereHas('usuarioRecibido.persona', function ($sub) use ($term) {
                $sub->where('nombre', 'ILIKE', $term);
            });

            $query->orWhereHas('usuarioAsignado.persona', function ($sub) use ($term) {
                $sub->where('nombre', 'ILIKE', $term);
            });

            $query->orWhereHas('tipo', function ($sub) use ($term) {
                $sub->where('tipo', 'ILIKE', $term);
            });

            $query->orWhereExists(function ($sub) use ($term) {
                $sub->select(\DB::raw(1))
                    ->from('alm_programas_facultades')
                    ->whereColumn('alm_programas_facultades.id_facultad', 'correspondencia.id_facultad')
                    ->where('alm_programas_facultades.facultad', 'ILIKE', $term);
            });

            $query->orWhereExists(function ($sub) use ($term) {
                $sub->select(\DB::raw(1))
                    ->from('alm_programas')
                    ->whereColumn('alm_programas.id_programa', 'correspondencia.id_programa')
                    ->where('alm_programas.programa', 'ILIKE', $term);
            });
        });
    }

    public function scopeEntreFechas($query, $desde, $hasta)
    {
        if ($desde) {
            $query->where('fecha', '>=', $desde);
        }
        if ($hasta) {
            $query->where('fecha', '<=', $hasta);
        }
        return $query;
    }
}