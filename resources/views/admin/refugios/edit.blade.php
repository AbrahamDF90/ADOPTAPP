<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editar Refugio') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                
                <form method="POST" action="{{ route('admin.refugios.update', $refugio) }}">
                    @csrf
                    @method('PATCH')

                    <div class="mb-4">
                        <label class="block text-gray-700">Nombre del Refugio</label>
                        <input type="text" name="nombre" value="{{ $refugio->nombre }}" class="w-full border-gray-300 rounded mt-1" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700">Provincia</label>
                        <select id="provincia_id" class="w-full border-gray-300 rounded mt-1" onchange="cargarLocalidades(this.value, '{{ $refugio->localidad_id }}')">
                            <option value="">Seleccionar provincia</option>
                            @foreach ($provincias as $provincia)
                                <option value="{{ $provincia->id }}" @selected((string) $provincia->id === (string) $refugio->localidad?->provincia_id)>{{ $provincia->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700">Ciudad</label>
                        <select id="localidad_id" name="localidad_id" class="w-full border-gray-300 rounded mt-1" required>
                            <option value="">Seleccionar ciudad</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700">Dirección exacta</label>
                        <input type="text" name="direccion" value="{{ $refugio->direccion }}" class="w-full border-gray-300 rounded mt-1" required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700">Teléfono</label>
                        <input type="text" name="telefono" value="{{ $refugio->telefono }}" class="w-full border-gray-300 rounded mt-1" required>
                    </div>

                    <div class="flex justify-end mt-6">
                        <button type="submit" class="bg-emerald-600 text-white px-6 py-2 rounded hover:bg-emerald-700 transition">
                            Actualizar Refugio
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var p = document.getElementById('provincia_id');
            if (p && p.value) {
                cargarLocalidades(p.value, '{{ $refugio->localidad_id }}');
            }
        });
    </script>
</x-app-layout>