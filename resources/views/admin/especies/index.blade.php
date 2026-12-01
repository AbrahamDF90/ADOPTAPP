<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Catálogo de especies') }}
        </h2>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4">{{ session('success') }}</div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <p class="text-gray-600">Los tipos de animal que los refugios pueden elegir al publicar.</p>
                <a href="{{ route('admin.especies.create') }}" class="bg-emerald-600 text-white px-4 py-2 rounded hover:bg-emerald-700 transition">
                    + Nueva especie
                </a>
            </div>

            <div class="bg-white shadow rounded overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b bg-gray-100 text-gray-700">
                            <th class="p-3">Nombre</th>
                            <th class="p-3">Razas</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($especies as $especie)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 font-semibold text-gray-800">{{ $especie->nombre }}</td>
                                <td class="p-3 text-gray-600">{{ $especie->razas_count }}</td>
                                <td class="p-3">
                                    @if ($especie->activo)
                                        <span class="bg-emerald-100 text-emerald-800 px-2 py-1 rounded text-xs font-bold">Activa</span>
                                    @else
                                        <span class="bg-gray-200 text-gray-700 px-2 py-1 rounded text-xs font-bold">Inactiva</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('admin.especies.edit', $especie) }}" class="text-blue-600 text-sm font-semibold hover:underline">Editar</a>
                                        <a href="{{ route('admin.razas.index', ['especie_id' => $especie->id]) }}" class="text-gray-600 text-sm font-semibold hover:underline">Ver razas</a>
                                        <form method="POST" action="{{ route('admin.especies.toggle', $especie) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm font-semibold {{ $especie->activo ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                                {{ $especie->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-4 text-center text-gray-500">No hay especies registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $especies->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
