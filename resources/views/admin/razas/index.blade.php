<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Catálogo de razas') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4">{{ session('success') }}</div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4">
                <form method="GET" action="{{ route('admin.razas.index') }}" class="flex items-end gap-2">
                    <div>
                        <label for="especie_id" class="block text-sm text-gray-600">Filtrar por especie</label>
                        <select id="especie_id" name="especie_id" class="border-gray-300 rounded mt-1" onchange="this.form.submit()">
                            <option value="">Todas las especies</option>
                            @foreach ($especies as $especie)
                                <option value="{{ $especie->id }}" @selected((string) request('especie_id') === (string) $especie->id)>
                                    {{ $especie->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <a href="{{ route('admin.razas.create', ['especie_id' => request('especie_id')]) }}" class="bg-emerald-600 text-white px-4 py-2 rounded hover:bg-emerald-700 transition">
                    + Nueva raza
                </a>
            </div>

            <div class="bg-white shadow rounded overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-gray-100 text-gray-700">
                            <th class="p-3">Raza</th>
                            <th class="p-3">Especie</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($razas as $raza)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 font-semibold text-gray-800">{{ $raza->nombre }}</td>
                                <td class="p-3 text-gray-600">{{ $raza->especie->nombre }}</td>
                                <td class="p-3">
                                    @if ($raza->activo)
                                        <span class="bg-emerald-100 text-emerald-800 px-2 py-1 rounded text-xs font-bold">Activa</span>
                                    @else
                                        <span class="bg-gray-200 text-gray-700 px-2 py-1 rounded text-xs font-bold">Inactiva</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('admin.razas.edit', $raza) }}" class="text-blue-600 text-sm font-semibold hover:underline">Editar</a>
                                        <form method="POST" action="{{ route('admin.razas.toggle', $raza) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm font-semibold {{ $raza->activo ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                                {{ $raza->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-4 text-center text-gray-500">No hay razas registradas para este filtro.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $razas->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
