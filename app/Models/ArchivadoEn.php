<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ArchivadoEn extends Model
{
    protected $table      = 'archivado_en';
    protected $primaryKey = 'id_archivador';
    protected $fillable   = ['nombre'];
    public $timestamps    = false;

    public function correspondencias() {
        return $this->hasMany(Correspondencia::class, 'id_archivador', 'id_archivador');
    }
}