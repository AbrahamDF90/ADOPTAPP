<?php

namespace App\Http\Requests;

use App\Models\Publicacion;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * HU-50: validación del alta/edición de publicaciones con catálogo.
 *
 * La raza se valida contra la especie elegida: no alcanza con que exista,
 * tiene que pertenecer al tipo de animal. La edad se recibe como valor +
 * unidad (meses 1-11 o años 1-10) y se guarda en `edad_meses`.
 */
class PublicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $esCreacion = $this->isMethod('post');

        $reglasFoto = [
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:10240',
            'dimensions:min_width=400,min_height=300,max_width=6000,max_height=6000',
        ];

        return [
            'foto' => $esCreacion
                ? ['required', ...$reglasFoto]
                : ['nullable', ...$reglasFoto],
            'especie_id' => ['required', 'integer', 'exists:especies,id'],
            'raza_id' => [
                'required',
                'integer',
                Rule::exists('razas', 'id')->where('especie_id', $this->input('especie_id')),
            ],
            'sexo' => ['required', Rule::in(array_keys(Publicacion::SEXOS))],
            'tamano' => ['required', Rule::in(array_keys(Publicacion::TAMANOS))],
            'edad_unidad' => ['required', Rule::in(['meses', 'anios'])],
            'edad_valor' => [
                'required',
                'integer',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) {
                    $max = $this->input('edad_unidad') === 'anios' ? 10 : 11;

                    if ((int) $value > $max) {
                        $fail("La edad debe ser un número entre 1 y {$max}.");
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Adjuntá una foto de la mascota.',
            'foto.file' => 'Adjuntá una sola foto, no un archivo.',
            'foto.image' => 'La foto debe ser una imagen JPG, PNG o WebP.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'foto.mimetypes' => 'El archivo no es una imagen válida.',
            'foto.max' => 'La foto no puede superar los 10 MB.',
            'foto.dimensions' => 'La foto debe medir al menos 400×300 px y como máximo 6000×6000 px.',
            'tamano.in' => 'Elegí Pequeño, Mediano o Grande.',
            'raza_id.exists' => 'La raza elegida no pertenece al tipo de animal seleccionado.',
            'edad_valor.integer' => 'La edad debe ser un número entero.',
            'edad_valor.min' => 'La edad debe ser mayor que cero.',
        ];
    }

    public function edadEnMeses(): int
    {
        $valor = (int) $this->input('edad_valor');

        return $this->input('edad_unidad') === 'anios' ? $valor * 12 : $valor;
    }
}
