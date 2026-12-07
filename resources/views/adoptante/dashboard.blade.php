<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-emerald-800 leading-tight">
            {{ __('Mis Solicitudes de Adopción') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                
                {{-- Mensaje de éxito si se envía o cancela una solicitud --}}
                @if(session('success'))
                    <div class="bg-emerald-100 text-emerald-800 p-3 rounded mb-4">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="bg-red-100 text-red-800 p-3 rounded mb-4">{{ session('error') }}</div>
                @endif

                {{-- Listado de tarjetas de solicitudes --}}
                <div class="grid gap-4">
                    @forelse($solicitudes as $solicitud)
                        <div class="border border-gray-200 rounded-lg p-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                            
                            <div class="flex items-center gap-4 w-full">
                                {{-- Imagen de la mascota (la publicación puede estar dada de baja) --}}
                                @if ($solicitud->publicacion?->foto)
                                    <img src="{{ asset('storage/' . $solicitud->publicacion->foto) }}" class="w-16 h-16 object-contain bg-gray-100 rounded-md" alt="Mascota">
                                @else
                                    <div class="w-16 h-16 bg-gray-200 rounded-md flex items-center justify-center text-xs text-gray-500">Sin foto</div>
                                @endif
                                <div>
                                    <h4 class="font-bold text-gray-800">{{ $solicitud->publicacion?->especieNombre() ?? 'Publicación dada de baja' }}</h4>
                                    {{-- Formateo de fecha con Carbon --}}
                                    <p class="text-sm text-gray-500">Solicitado el: {{ $solicitud->created_at->format('d/m/Y') }}</p>
                                    @if($solicitud->fecha_entrevista)
                                        <p class="text-xs text-sky-700">Entrevista: {{ $solicitud->fecha_entrevista->format('d/m/Y H:i') }}</p>
                                    @endif
                                    @if($solicitud->motivo_cierre)
                                        <p class="text-xs text-gray-500">Motivo: {{ $solicitud->motivo_cierre }}</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Badge de estado y Botón de Cancelar --}}
                            <div class="w-full sm:w-auto flex flex-col items-end gap-2">
                                @if($solicitud->estado === 'pendiente')
                                    <span class="inline-block bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-bold">Pendiente</span>
                                    
                                    {{-- HU-17: Formulario para cancelar la solicitud --}}
                                    <form method="POST" action="{{ route('adoptante.solicitudes.cancelar', $solicitud) }}" onsubmit="return confirm('¿Seguro que querés cancelar esta solicitud?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-sm font-semibold hover:underline">
                                            Cancelar Solicitud
                                        </button>
                                    </form>

                                @elseif($solicitud->estado === 'aceptada')
                                    <span class="inline-block bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-sm font-bold">¡Aceptada!</span>
                                @else
                                    <span class="inline-block bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm font-bold">{{ ucfirst($solicitud->estado) }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        {{-- Estado vacío --}}
                        <p class="text-gray-500 text-center py-8">Todavía no hiciste ninguna solicitud.</p>
                    @endforelse
                </div>

            </div>
        </div>
    </div>
</x-app-layout>