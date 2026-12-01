<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Patrón: Active Record.
 *
 * Raza de una especie (HU-50). El nombre es único dentro de su especie y
 * una raza inactiva no se ofrece en el formulario, pero las publicaciones
 * existentes la conservan.
 */
class Raza extends Model
{
    use HasFactory;

    protected $table = 'razas';

    protected $fillable = ['especie_id', 'nombre', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function especie()
    {
        return $this->belongsTo(Especie::class);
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
