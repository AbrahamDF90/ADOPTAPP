<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Patrón: Active Record.
 *
 * Catálogo de tipos de animal (HU-50). Solo el admin lo crea, edita o
 * desactiva; las publicaciones lo referencian por `especie_id`.
 */
class Especie extends Model
{
    use HasFactory;

    protected $table = 'especies';

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function razas()
    {
        return $this->hasMany(Raza::class);
    }

    public function publicaciones()
    {
        return $this->hasMany(Publicacion::class);
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }
}
