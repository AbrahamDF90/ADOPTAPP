<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Notificaciones del refugio
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-emerald-100 text-emerald-800 p-4 mb-4 rounded">{{ session('success') }}</div>
            @endif

            <div class="mb-4 flex items-center justify-between">
                <p class="text-sm text-gray-600">No leídas: <strong>{{ $noLeidas }}</strong></p>
            </div>

            @if ($notificaciones->isEmpty())
                <p class="text-gray-500">No tenés notificaciones.</p>
            @else
                <div class="bg-white shadow rounded-lg divide-y divide-gray-200">
                    @foreach ($notificaciones as $notificacion)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $notificacion->read_at ? 'bg-gray-50' : 'bg-emerald-50' }}">
                            <div>
                                <p class="font-bold text-gray-800">
                                    {{ $notificacion->data['mensaje'] ?? 'Notificación' }}
                                </p>

                                @if (isset($notificacion->data['adoptante_nombre']) || isset($notificacion->data['especie']))
                                    <p class="text-sm text-gray-600">
                                        {{ $notificacion->data['adoptante_nombre'] ?? 'Adoptante' }}
                                        @if (isset($notificacion->data['especie']))
                                            · {{ $notificacion->data['especie'] }}
                                        @endif
                                    </p>
                                @endif

                                @if (isset($notificacion->data['estado']))
                                    <p class="text-sm text-gray-600">
                                        Estado: {{ ucfirst($notificacion->data['estado']) }}
                                    </p>
                                @endif

                                <p class="text-xs text-gray-400">{{ $notificacion->created_at->diffForHumans() }}</p>
                            </div>

                            @if (! $notificacion->read_at)
                                <form method="POST" action="{{ route('refugio.notificaciones.leer', $notificacion->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-emerald-600 hover:text-emerald-800 font-medium">
                                        Marcar como leída
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">Leída</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">{{ $notificaciones->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
