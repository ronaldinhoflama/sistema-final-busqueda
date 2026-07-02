<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    protected $table      = 'departamentos';
    protected $primaryKey = 'id_departamento';
    protected $fillable   = ['nombre'];
    public $timestamps    = false;

    public function correspondencias() {
        return $this->hasMany(Correspondencia::class, 'id_departamento', 'id_departamento');
    }
}