<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Mis Adopciones y Estado de Mascotas
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-emerald-100 text-emerald-800 p-4 mb-4 rounded">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="bg-red-100 text-red-800 p-4 mb-4 rounded">{{ session('error') }}</div>
            @endif

            @if ($adopciones->isEmpty())
                <p class="text-gray-500">No hay adopciones registradas aún.</p>
            @else
                <div class="bg-white shadow rounded-lg overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mascota</th>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Adoptante</th>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Adopción</th>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mascota</th>
                                <th class="px-4 md:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($adopciones as $adopcion)
                                <tr class="align-top">
                                    <td class="px-4 md:px-6 py-4">
                                        {{ $adopcion->publicacion?->especieNombre() ?? 'Publicación eliminada' }}
                                    </td>
                                    <td class="px-4 md:px-6 py-4">
                                        {{ $adopcion->adoptante?->user?->name ?? 'Adoptante no disponible' }}
                                        @if ($adopcion->adoptante?->alias)
                                            <span class="block text-xs text-gray-500">{{ $adopcion->adoptante->alias }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 md:px-6 py-4 text-sm text-gray-500">
                                        {{ $adopcion->fecha_adopcion?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-4 md:px-6 py-4">
                                        <span class="px-2 py-1 rounded text-xs font-semibold {{ $adopcion->estado_adopcion === 'activa' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-800' }}">
                                            {{ ucfirst($adopcion->estado_adopcion) }}
                                        </span>
                                    </td>
                                    <td class="px-4 md:px-6 py-4">
                                        <span class="px-2 py-1 rounded text-xs font-semibold bg-sky-100 text-sky-800">
                                            {{ ucfirst($adopcion->estado_mascota) }}
                                        </span>
                                    </td>
                                    <td class="px-4 md:px-6 py-4">
                                        @if ($adopcion->estado_adopcion === 'activa')
                                            <form method="POST" action="{{ route('refugio.adopciones.estado', $adopcion) }}" class="flex flex-col sm:flex-row gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="estado_mascota" class="border-gray-300 rounded-md shadow-sm">
                                                    <option value="adoptada" @selected($adopcion->estado_mascota === 'adoptada')>Adoptada</option>
                                                    <option value="fallecida" @selected($adopcion->estado_mascota === 'fallecida')>Fallecida</option>
                                                    <option value="robada" @selected($adopcion->estado_mascota === 'robada')>Robada</option>
                                                    <option value="perdida" @selected($adopcion->estado_mascota === 'perdida')>Perdida</option>
                                                </select>
                                                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded hover:bg-emerald-700">
                                                    Actualizar
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">Solo lectura</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $adopciones->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
