<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Adopcion extends Model
{
    use HasFactory;

    protected $table = 'adopciones';

    protected $fillable = ['publicacion_id', 'adoptante_id', 'estado_adopcion', 'motivo_cancelacion', 'estado_mascota', 'fecha_adopcion'];

    protected function casts(): array
    {
        return [
            'fecha_adopcion' => 'date',
        ];
    }

    public function publicacion()
    {
        return $this->belongsTo(Publicacion::class);
    }

    public function adoptante()
    {
        return $this->belongsTo(Adoptante::class);
    }

    public function estadoMascotaLegible(): string
    {
        return match ($this->estado_mascota) {
            'adoptada' => 'Adoptada',
            'fallecida' => 'Fallecida',
            'robada' => 'Robada',
            'perdida' => 'Perdida',
            default => ucfirst((string) $this->estado_mascota),
        };
    }
}
