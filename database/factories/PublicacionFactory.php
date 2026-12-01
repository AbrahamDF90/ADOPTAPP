<?php

namespace Database\Factories;

use App\Models\Especie;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Refugio;
use Illuminate\Database\Eloquent\Factories\Factory;

class PublicacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'refugio_id' => Refugio::factory(),
            'especie_id' => Especie::factory(),
            'raza_id' => function (array $attributes) {
                return Raza::factory()->create([
                    'especie_id' => $attributes['especie_id'],
                ])->id;
            },
            'sexo' => $this->faker->randomElement(array_keys(Publicacion::SEXOS)),
            'tamano' => $this->faker->randomElement(array_keys(Publicacion::TAMANOS)),
            'edad_meses' => $this->faker->numberBetween(1, 120),
            'estado' => 'activa',
            'foto' => 'publicaciones/test.jpg',
        ];
    }
}
