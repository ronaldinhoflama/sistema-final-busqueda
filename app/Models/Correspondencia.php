<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Correspondencia extends Model
{
    protected $table      = 'correspondencia';
    protected $primaryKey = 'id_correspondencia';

    protected $fillable = [
        'fecha', 'hora', 'codigo', 'detalle', 'providencia', 'ruta_destino',
        'id_usuario_recibido', 'recibido_por',
        'documento_img', 'documento_nombre', 'documento_mime',
        'horas',
        'id_tipo', 'id_archivador', 'id_usuario',
        'id_departamento', 'id_facultad', 'id_programa',
    ];
    protected $appends = ['tiene_archivo'];

    protected $casts = [
        'fecha' => 'date',
        'horas' => 'integer',
    ];

    public $timestamps = false;

    // Relaciones con FK física (sí existen en Laravel)
    public function tipo()         { return $this->belongsTo(TipoDocumento::class, 'id_tipo', 'id_tipo'); }
    public function archivador()   { return $this->belongsTo(ArchivadoEn::class, 'id_archivador', 'id_archivador'); }
    public function usuario()      { return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario'); }
    public function usuarioRecibido() { return $this->belongsTo(Usuario::class, 'id_usuario_recibido', 'id_usuario'); }
    public function departamento() { return $this->belongsTo(Departamento::class, 'id_departamento', 'id_departamento'); }

    // Facultad y Programa NO tienen Model (viven en otra DB), se accede por ID suelto

    public function getTieneArchivoAttribute(): bool
    {
        return !empty($this->documento_img);
    }

    // Scopes
    public function scopeBuscar($query, ?string $texto) {
        if (!$texto) return $query;
        return $query->where(function($q) use ($texto) {
            $q->where('codigo', 'ilike', "%$texto%")
            ->orWhere('detalle', 'ilike', "%$texto%");
        });
    }

    public function scopeEntreFechas($query, ?string $desde, ?string $hasta) {
        if ($desde) $query->whereDate('fecha', '>=', $desde);
        if ($hasta) $query->whereDate('fecha', '<=', $hasta);
        return $query;
    }
}