<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Refugio extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'nombre', 'localidad_id', 'direccion', 'telefono', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function publicaciones()
    {
        return $this->hasMany(Publicacion::class);
    }

    public function localidad()
    {
        return $this->belongsTo(Localidad::class);
    }

    /**
     * 4FN: la ciudad se deriva de localidad; la provincia, de localidad.provincia.
     */
    public function ubicacionNombre(): string
    {
        $ciudad = $this->localidad?->nombre;
        $provincia = $this->localidad?->provincia?->nombre;

        return $ciudad ? trim($ciudad.', '.($provincia ?? ''), ', ') : 'Sin ubicación';
    }
}
