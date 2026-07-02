<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    protected $table      = 'persona';
    protected $primaryKey = 'id_persona';
    protected $fillable   = ['ci', 'nombre', 'telefono'];
    public $timestamps    = false;

    public function usuario() {
        return $this->hasOne(Usuario::class, 'id_persona', 'id_persona');
    }

    public function getInicialesAttribute(): string {
        $partes = explode(' ', trim($this->nombre));
        return strtoupper(substr($partes[0] ?? '', 0, 1) . substr($partes[1] ?? '', 0, 1)) ?: 'US';
    }
}