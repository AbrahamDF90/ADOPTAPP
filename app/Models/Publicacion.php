<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publicacion extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Valores fijos de sexo (HU-50). La columna sigue siendo string, pero
     * solo se aceptan estas claves mediante `PublicacionRequest`.
     */
    public const SEXOS = [
        'macho' => 'Macho',
        'hembra' => 'Hembra',
        'desconocido' => 'Desconocido',
    ];

    /**
     * Valores fijos de tamaño (HU-50). No es un catálogo administrable:
     * son tres opciones estables.
     */
    public const TAMANOS = [
        'pequeno' => 'Pequeño',
        'mediano' => 'Mediano',
        'grande' => 'Grande',
    ];

    protected $table = 'publicaciones';

    protected $fillable = [
        'refugio_id',
        'foto',
        'raza_id',
        'sexo',
        'tamano',
        'edad_meses',
        'estado',
        'motivo_baja',
    ];

    protected function casts(): array
    {
        return [
            'edad_meses' => 'integer',
        ];
    }

    public function refugio()
    {
        return $this->belongsTo(Refugio::class);
    }

    /**
     * 4FN: la especie se deriva de la raza; no se guarda `especie_id`.
     */
    public function getEspecieAttribute(): ?Especie
    {
        return $this->raza?->especie;
    }

    public function raza()
    {
        return $this->belongsTo(Raza::class);
    }

    public function solicitudes()
    {
        return $this->hasMany(Solicitud::class);
    }

    public function adopciones()
    {
        return $this->hasMany(Adopcion::class);
    }

    public function especieNombre(): string
    {
        return $this->especie?->nombre ?? 'Sin especie';
    }

    public function razaNombre(): string
    {
        return $this->raza?->nombre ?? 'Sin raza';
    }

    public function sexoLegible(): string
    {
        return self::SEXOS[$this->sexo] ?? 'Desconocido';
    }

    public function tamanoLegible(): string
    {
        return self::TAMANOS[$this->tamano] ?? 'Sin informar';
    }

    public function edadLegible(): string
    {
        if ($this->edad_meses === null) {
            return 'Edad no informada';
        }

        $meses = (int) $this->edad_meses;

        if ($meses < 12) {
            return $meses.' '.($meses === 1 ? 'mes' : 'meses');
        }

        $anios = intdiv($meses, 12);
        $resto = $meses % 12;
        $texto = $anios.' '.($anios === 1 ? 'año' : 'años');

        if ($resto > 0) {
            $texto .= ' y '.$resto.' '.($resto === 1 ? 'mes' : 'meses');
        }

        return $texto;
    }

    /**
     * Edad para precargar el formulario (valor + unidad).
     *
     * @return array{unidad: string, valor: int|null}
     */
    public function edadParaFormulario(): array
    {
        if ($this->edad_meses === null) {
            return ['unidad' => 'meses', 'valor' => null];
        }

        if ($this->edad_meses >= 12 && $this->edad_meses <= 120 && $this->edad_meses % 12 === 0) {
            return ['unidad' => 'anios', 'valor' => intdiv($this->edad_meses, 12)];
        }

        if ($this->edad_meses >= 1 && $this->edad_meses <= 11) {
            return ['unidad' => 'meses', 'valor' => $this->edad_meses];
        }

        // Dato legado fuera del rango nuevo (por ejemplo, 21 meses):
        // se deja vacío para que el refugio elija una edad válida.
        return ['unidad' => 'meses', 'valor' => null];
    }
}
