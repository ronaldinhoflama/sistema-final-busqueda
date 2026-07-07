<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model
{
    protected $table      = 'auditorias';
    protected $primaryKey = 'id_auditoria';
    public $timestamps    = false;

    protected $fillable = [
        'id_usuario', 'usuario_nombre', 'accion', 'modelo', 'modelo_id',
        'valores_anteriores', 'valores_nuevos', 'ip_address', 'user_agent',
        'created_at',
    ];

    protected $casts = [
        'valores_anteriores' => 'array',
        'valores_nuevos'     => 'array',
        'created_at'         => 'datetime',
    ];

    public static function registrar(string $accion, ?Model $modelo = null, ?array $anteriores = null, ?array $nuevos = null): void
    {
        $usuario = auth()->user();

        static::create([
            'id_usuario'         => $usuario?->id_usuario,
            'usuario_nombre'     => $usuario?->usuario,
            'accion'             => $accion,
            'modelo'             => $modelo ? get_class($modelo) : null,
            'modelo_id'          => $modelo?->getKey(),
            'valores_anteriores' => $anteriores,
            'valores_nuevos'     => $nuevos,
            'ip_address'         => request()?->ip(),
            'user_agent'         => substr((string) request()?->userAgent(), 0, 255),
            'created_at'         => now(),
        ]);
    }
}