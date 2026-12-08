<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ficha del Adoptante</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Mensajes de éxito / error tras acciones --}}
            @if(session('success'))
                <div class="mb-4 bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow rounded-lg p-6 space-y-4">
                <h3 class="text-lg font-semibold text-emerald-600">Datos del Adoptante</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <p><strong>Nombre:</strong> {{ $solicitud->adoptante->user->name }}</p>
                    <p><strong>Alias:</strong> {{ $solicitud->adoptante->alias ?? '—' }}</p>
                    <p><strong>DNI:</strong> {{ $solicitud->adoptante->dni }}</p>
                    <p><strong>Teléfono:</strong> {{ $solicitud->adoptante->telefono ?? '—' }}</p>
                    <p class="md:col-span-2"><strong>Dirección:</strong> {{ $solicitud->adoptante->direccion ?? '—' }}</p>
                </div>

                @if($solicitud->adoptante->foto)
                    <img src="{{ Storage::url($solicitud->adoptante->foto) }}" alt="Foto del adoptante" class="w-32 h-32 object-contain bg-gray-100 rounded-md">
                @endif

                <hr>

                <h3 class="text-lg font-semibold text-emerald-600">Historial de adopciones</h3>
                @if($solicitud->adoptante->adopciones->isEmpty())
                    <p class="text-sm text-gray-500">Sin adopciones registradas.</p>
                @else
                    <ul class="space-y-3">
                        @foreach($solicitud->adoptante->adopciones as $adopcion)
                            @php
                                $devuelta = $adopcion->estado_adopcion === 'cancelada';
                                $badge = $devuelta
                                    ? 'bg-gray-200 text-gray-700'
                                    : match($adopcion->estado_mascota) {
                                        'adoptada' => 'bg-emerald-100 text-emerald-700',
                                        'fallecida' => 'bg-gray-200 text-gray-700',
                                        'robada' => 'bg-red-100 text-red-700',
                                        'perdida' => 'bg-amber-100 text-amber-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                $etiqueta = $devuelta ? 'Devuelta al refugio' : $adopcion->estadoMascotaLegible();
                            @endphp
                            <li class="flex items-center justify-between border border-gray-200 rounded-md p-3">
                                <div>
                                    <p class="font-semibold">{{ $adopcion->publicacion->especieNombre() }} ({{ $adopcion->publicacion->razaNombre() }})</p>
                                    <p class="text-xs text-gray-500">Adoptada el {{ $adopcion->fecha_adopcion?->format('d/m/Y') ?? '—' }}</p>
                                </div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $badge }}">{{ $etiqueta }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <hr>

                <h3 class="text-lg font-semibold text-emerald-600">Solicitud</h3>
                <p><strong>Mascota:</strong> {{ $solicitud->publicacion->especieNombre() }} ({{ $solicitud->publicacion->sexoLegible() }})</p>
                <p><strong>Estado:</strong> {{ ucfirst(str_replace('_', ' ', $solicitud->estado)) }}</p>
                @if($solicitud->fecha_entrevista)
                    <p><strong>Entrevista:</strong> {{ $solicitud->fecha_entrevista->format('d/m/Y H:i') }}</p>
                @endif

                {{-- HU-45: Agendar o reprogramar entrevista --}}
                @if(in_array($solicitud->estado, ['pendiente', 'en_entrevista']))
                    <details class="mt-4">
                        <summary class="cursor-pointer text-sky-700 font-semibold">Agendar / reprogramar entrevista</summary>
                        <form action="{{ route('refugio.solicitudes.entrevista', $solicitud) }}" method="POST" class="mt-2 space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="fecha_entrevista" class="block text-sm font-medium text-gray-700">Fecha y hora</label>
                            <input type="datetime-local" name="fecha_entrevista" id="fecha_entrevista"
                                   value="{{ old('fecha_entrevista', $solicitud->fecha_entrevista?->format('Y-m-d\TH:i')) }}"
                                   required class="w-full border-gray-300 rounded-md shadow-sm">
                            <x-input-error :messages="$errors->get('fecha_entrevista')" class="mt-1" />
                            <button type="submit" class="bg-sky-600 hover:bg-sky-500 text-white font-semibold px-4 py-2 rounded transition">
                                Guardar entrevista
                            </button>
                        </form>
                    </details>
                @endif

                {{-- HU-20: Acción para aceptar la solicitud --}}
                @if(in_array($solicitud->estado, ['pendiente', 'en_entrevista']))
                    <form action="{{ route('refugio.solicitudes.aceptar', $solicitud) }}"
                          method="POST"
                          class="inline-block mt-4"
                          onsubmit="return confirm('¿Confirmás aceptar esta solicitud? Se cerrarán las demás solicitudes activas.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-4 py-2 rounded transition">
                            Aceptar solicitud
                        </button>
                    </form>
                @endif

                {{-- HU-44: Rechazar con motivo --}}
                @if(in_array($solicitud->estado, ['pendiente', 'en_entrevista']))
                    <details class="mt-4">
                        <summary class="cursor-pointer text-red-600 font-semibold">Rechazar solicitud</summary>
                        <form action="{{ route('refugio.solicitudes.rechazar', $solicitud) }}" method="POST" class="mt-2 space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="motivo_cierre" class="block text-sm font-medium text-gray-700">Motivo del rechazo</label>
                            <textarea name="motivo_cierre" id="motivo_cierre" rows="3" required maxlength="255"
                                      class="w-full border-gray-300 rounded-md shadow-sm">{{ old('motivo_cierre') }}</textarea>
                            <x-input-error :messages="$errors->get('motivo_cierre')" class="mt-1" />
                            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold px-4 py-2 rounded transition">
                                Confirmar rechazo
                            </button>
                        </form>
                    </details>
                @endif

                {{-- HU-21: Acción para revertir una adopción aceptada --}}
                @if($solicitud->estado === 'aceptada')
                    <form action="{{ route('refugio.solicitudes.revertir', $solicitud) }}"
                          method="POST"
                          class="inline-block mt-4 ml-2"
                          onsubmit="return confirm('¿Revertir la adopción? La publicación volverá a estar disponible y la solicitud quedará pendiente.');">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="bg-red-500 hover:bg-red-600 text-white font-semibold px-4 py-2 rounded transition">
                            Revertir adopción
                        </button>
                    </form>
                @endif

                <a href="{{ route('refugio.solicitudes.index') }}" class="inline-block mt-4 text-emerald-600 hover:text-emerald-800">← Volver al listado</a>
            </div>
        </div>
    </div>
</x-app-layout>