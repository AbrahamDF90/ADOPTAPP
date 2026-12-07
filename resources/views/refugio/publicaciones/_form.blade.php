@php
    $edad = $publicacion->edadParaFormulario();
    $unidadSeleccionada = old('edad_unidad', $edad['unidad']);
    $valorSeleccionado = old('edad_valor', $edad['valor']);
    $especieSeleccionada = old('especie_id', $publicacion->raza?->especie_id);
    $razaSeleccionada = old('raza_id', $publicacion->raza_id);
@endphp

<div
    x-data="{
        especie: @js((string) $especieSeleccionada),
        unidad: @js($unidadSeleccionada)
    }"
>
    <div class="mb-4" x-data="{ preview: @js($publicacion->foto ? asset('storage/'.$publicacion->foto) : null) }">
        <label for="foto" class="block text-gray-700">Foto de la mascota</label>
        <p class="text-xs text-gray-500 mt-1">
            Una sola foto, con buena luz. JPG, PNG o WebP, hasta 10 MB y entre 400×300 y 6000×6000 px;
            se optimiza a 1600 px en WebP. Si tu celular guarda HEIC, elegí la opción «Más compatible» o convertila a JPG.
        </p>

        <template x-if="preview">
            <img :src="preview" alt="Vista previa de la mascota" class="w-full max-w-sm aspect-[4/3] object-contain bg-gray-100 rounded mt-2 mb-2 border border-gray-200">
        </template>

        <input
            id="foto"
            type="file"
            name="foto"
            class="w-full border-gray-300 rounded mt-1"
            accept="image/jpeg,image/png,image/webp"
            x-on:change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
            {{ $publicacion->exists ? '' : 'required' }}
        >
        <x-input-error :messages="$errors->get('foto')" class="mt-1" />
    </div>

    <div class="mb-4">
        <label for="especie_id" class="block text-gray-700">Tipo de animal</label>
        <select
            id="especie_id"
            name="especie_id"
            x-model="especie"
            x-on:change="$refs.raza.value = ''"
            class="w-full border-gray-300 rounded mt-1"
            required
        >
            <option value="">Elegí un tipo</option>
            @foreach ($especies as $especie)
                <option value="{{ $especie->id }}" @selected((string) $especieSeleccionada === (string) $especie->id)>
                    {{ $especie->nombre }}{{ $especie->activo ? '' : ' (inactiva)' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('especie_id')" class="mt-1" />
    </div>

    <div class="mb-4">
        <label for="raza_id" class="block text-gray-700">Raza</label>
        <select id="raza_id" name="raza_id" x-ref="raza" class="w-full border-gray-300 rounded mt-1" required>
            <option value="">Elegí una raza</option>
            @foreach ($razas as $raza)
                <option
                    value="{{ $raza->id }}"
                    x-show="String(especie) === '{{ $raza->especie_id }}'"
                    @selected((string) $razaSeleccionada === (string) $raza->id)
                >
                    {{ $raza->nombre }}{{ $raza->activo ? '' : ' (inactiva)' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('raza_id')" class="mt-1" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
        <div>
            <label for="sexo" class="block text-gray-700">Sexo</label>
            <select id="sexo" name="sexo" class="w-full border-gray-300 rounded mt-1" required>
                @foreach (\App\Models\Publicacion::SEXOS as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(old('sexo', $publicacion->sexo ?? 'desconocido') === $valor)>
                        {{ $etiqueta }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('sexo')" class="mt-1" />
        </div>

        <div>
            <label for="tamano" class="block text-gray-700">Tamaño</label>
            <select id="tamano" name="tamano" class="w-full border-gray-300 rounded mt-1" required>
                <option value="">Elegí un tamaño</option>
                @foreach (\App\Models\Publicacion::TAMANOS as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(old('tamano', $publicacion->tamano) === $valor)>
                        {{ $etiqueta }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('tamano')" class="mt-1" />
        </div>
    </div>

    <div class="mb-4">
        <label for="edad_valor" class="block text-gray-700">Edad</label>
        <div class="flex gap-2 mt-1">
            <input
                id="edad_valor"
                type="number"
                name="edad_valor"
                value="{{ $valorSeleccionado }}"
                min="1"
                x-bind:max="unidad === 'anios' ? 10 : 11"
                class="w-24 border-gray-300 rounded"
                required
            >
            <select name="edad_unidad" x-model="unidad" class="border-gray-300 rounded" required>
                <option value="meses">Meses</option>
                <option value="anios">Años</option>
            </select>
        </div>
        <p class="text-xs text-gray-500 mt-1">Meses: 1 a 11. Años: 1 a 10.</p>
        <x-input-error :messages="$errors->get('edad_valor')" class="mt-1" />
        <x-input-error :messages="$errors->get('edad_unidad')" class="mt-1" />
    </div>

    @if ($publicacion->exists && $publicacion->edad_meses !== null && $valorSeleccionado === null)
        <p class="text-sm text-amber-600 mb-4">
            La edad anterior ({{ $publicacion->edadLegible() }}) no entra en el nuevo rango.
            Elegí una edad válida para guardar los cambios.
        </p>
    @endif
</div>
