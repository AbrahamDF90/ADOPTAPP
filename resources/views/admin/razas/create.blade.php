<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Nueva raza') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow rounded p-6">
                <form method="POST" action="{{ route('admin.razas.store') }}">
                    @csrf

                    <div class="mb-4">
                        <label for="especie_id" class="block text-gray-700">Especie</label>
                        <select id="especie_id" name="especie_id" class="w-full border-gray-300 rounded mt-1" required>
                            <option value="">Elegí una especie</option>
                            @foreach ($especies as $especie)
                                <option value="{{ $especie->id }}" @selected((string) old('especie_id', $especieSeleccionada) === (string) $especie->id)>
                                    {{ $especie->nombre }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('especie_id')" class="mt-1" />
                    </div>

                    <div class="mb-4">
                        <label for="nombre" class="block text-gray-700">Nombre de la raza</label>
                        <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" class="w-full border-gray-300 rounded mt-1" required>
                        <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                    </div>

                    <div class="flex justify-between items-center mt-6">
                        <a href="{{ route('admin.razas.index') }}" class="text-gray-600 hover:underline">Cancelar</a>
                        <button type="submit" class="bg-emerald-600 text-white px-6 py-2 rounded hover:bg-emerald-700 transition">
                            Guardar raza
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
