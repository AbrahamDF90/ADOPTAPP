<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Adoptantes dados de baja
        </h2>
    </x-slot>

    <div class="py-8 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4">{{ session('success') }}</div>
            @endif

            <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <a href="{{ route('admin.adoptantes.index') }}"
                   class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">
                    ← Volver a adoptantes
                </a>
                <span class="text-sm text-gray-500">
                    {{ $adoptantes->total() }} cuenta(s) dada(s) de baja
                </span>
            </div>

            <div class="bg-white shadow rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-black text-emerald-400">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase">Adoptante</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase">DNI</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase">Fecha de baja</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase">Mascotas adoptadas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($adoptantes as $adoptante)
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-4 py-3 text-sm">
                                    <p class="font-semibold text-gray-800">{{ $adoptante->alias ?: 'Sin alias' }}</p>
                                    <p class="text-gray-600">{{ $adoptante->user?->name ?? 'Usuario no disponible' }}</p>
                                    <p class="text-gray-500">{{ $adoptante->user?->email }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $adoptante->dni }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    {{ $adoptante->deleted_at?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @forelse ($adoptante->adopciones as $adopcion)
                                        <p class="mb-1">
                                            {{ $adopcion->publicacion?->especieNombre() ?? 'Publicación eliminada' }}
                                            <span class="text-xs text-gray-500">
                                                ({{ $adopcion->estado_adopcion }} · {{ $adopcion->estado_mascota }})
                                            </span>
                                        </p>
                                    @empty
                                        <span class="text-gray-500">Sin adopciones registradas</span>
                                    @endforelse
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <form method="POST"
                                          action="{{ route('admin.adoptantes.reactivar', $adoptante->id) }}"
                                          onsubmit="return confirm('¿Reactivar la cuenta de este adoptante? Su historial se conserva.');">
                                        @csrf
                                        <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded hover:bg-emerald-700 transition text-sm">
                                            Reactivar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                    No hay adoptantes dados de baja.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $adoptantes->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
