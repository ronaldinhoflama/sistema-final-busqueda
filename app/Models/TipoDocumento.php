<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    protected $table      = 'tipo_documento';
    protected $primaryKey = 'id_tipo';
    protected $fillable   = ['tipo'];
    public $timestamps    = false;

    public function correspondencias() {
        return $this->hasMany(Correspondencia::class, 'id_tipo', 'id_tipo');
    }
}