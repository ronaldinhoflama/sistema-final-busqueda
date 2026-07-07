<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Traits\Auditable;

class Usuario extends Authenticatable
{
    use Notifiable, Auditable;

    protected $table      = 'usuarios';
    protected $primaryKey = 'id_usuario';
    protected $fillable   = ['id_persona', 'usuario', 'pasword', 'rol', 'activo'];
    protected $rememberTokenName = 'remember_token';
    protected $hidden     = ['pasword', 'remember_token'];
    protected $casts      = ['activo' => 'boolean'];
    public $timestamps    = false;

    public function getAuthPassword() {
        return $this->pasword;
    }

    public function persona() {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    // Correspondencias registradas por este usuario (ID_Usuario)
    public function correspondenciasRegistradas() {
        return $this->hasMany(Correspondencia::class, 'id_usuario', 'id_usuario');
    }

    // Correspondencias recibidas por este usuario (ID_Usuario_Recibido)
    public function correspondenciasRecibidas() {
        return $this->hasMany(Correspondencia::class, 'id_usuario_recibido', 'id_usuario');
    }

    public function getRolLabelAttribute(): string {
        return match($this->rol) {
            'admin_sistema' => 'Admin Sistema',
            'admin_unidad'  => 'Admin Unidad',
            default         => 'Sin rol',
        };
    }
}