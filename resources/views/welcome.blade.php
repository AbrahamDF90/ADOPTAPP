<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ADOPTAPP - Adopción Responsable</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-50">
    <div class="min-h-screen">

        @include('layouts.navigation')

        <!-- Hero -->
        <header class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-600 to-teal-500">
            <svg class="absolute inset-0 h-full w-full text-white opacity-10" viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs>
                    <pattern id="pawpat" width="110" height="110" patternUnits="userSpaceOnUse">
                        <g fill="currentColor">
                            <ellipse cx="50" cy="66" rx="17" ry="13"/>
                            <circle cx="32" cy="46" r="7"/><circle cx="48" cy="40" r="7"/><circle cx="64" cy="40" r="7"/><circle cx="78" cy="50" r="7"/>
                        </g>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#pawpat)"/>
            </svg>

            <div class="relative max-w-7xl mx-auto px-6 py-10 lg:py-14">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 bg-white/10 border border-white/20 text-emerald-50 rounded-full px-4 py-1.5 text-sm font-semibold mb-6">🐾 Adopción responsable</span>
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-white leading-tight">Encontrá a tu nuevo <span class="text-yellow-300">mejor amigo</span></h1>
                    <p class="mt-5 text-lg text-emerald-50/90">Mascotas en adopción de refugios verificados: postulaciones, entrevistas y seguimiento post-adopción en un solo lugar.</p>
                </div>
            </div>
            <div class="h-1.5 bg-gradient-to-r from-yellow-400 via-emerald-300 to-teal-400"></div>
        </header>

        <!-- Galería -->
        <main id="mascotas" class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between mb-8">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-900">Mascotas en adopción</h2>
                    <p class="text-gray-500 mt-1">Ellos te están esperando.</p>
                </div>
                <span class="hidden sm:inline-flex items-center gap-2 bg-emerald-100 text-emerald-800 text-sm font-semibold rounded-full px-4 py-1.5">{{ $publicaciones->total() }} en adopción</span>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-8">
                <form method="GET" action="{{ url('/') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label for="provincia_id" class="block text-sm font-semibold text-gray-700 mb-1">Provincia</label>
                        <select id="provincia_id" class="w-full border-gray-300 rounded-lg" onchange="cargarLocalidades(this.value, '{{ request('localidad_id') }}')">
                            <option value="">Todas</option>
                            @foreach ($provincias as $provincia)
                                <option value="{{ $provincia->id }}" @selected((string) request('provincia_id') === (string) $provincia->id)>{{ $provincia->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="localidad_id" class="block text-sm font-semibold text-gray-700 mb-1">Ciudad</label>
                        <select id="localidad_id" name="localidad_id" class="w-full border-gray-300 rounded-lg">
                            <option value="">Todas</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="w-full bg-emerald-600 text-white font-semibold py-2.5 rounded-lg hover:bg-emerald-700 transition">Filtrar</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

                @forelse($publicaciones as $publicacion)
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-xl hover:-translate-y-1 transition duration-300 flex flex-col h-full">
                        <div class="aspect-[4/3] w-full bg-gray-100 flex items-center justify-center overflow-hidden shrink-0">
                            <img src="{{ asset('storage/' . $publicacion->foto) }}" alt="{{ $publicacion->especieNombre() }}" class="h-full w-full object-contain">
                        </div>
                        <div class="p-4 flex flex-1 flex-col">
                            <div class="flex items-center justify-between mb-1">
                                <h3 class="text-xl font-bold text-gray-900">{{ $publicacion->especieNombre() }}</h3>
                                <span class="text-xs font-bold text-emerald-700 bg-emerald-50 rounded-full px-2.5 py-1">{{ $publicacion->razaNombre() }}</span>
                            </div>
                            <p class="text-sm text-gray-500 mb-2">{{ $publicacion->sexoLegible() }} • {{ $publicacion->tamanoLegible() }} • {{ $publicacion->edadLegible() }}</p>
                            <p class="text-xs text-emerald-700 font-semibold mb-4">🏠 {{ $publicacion->refugio->nombre }}</p>

                            <a href="{{ route('publicaciones.show', $publicacion) }}" class="mt-auto block text-center w-full bg-emerald-600 text-white font-semibold py-2.5 rounded-xl hover:bg-emerald-700 transition">
                                Ver Detalle
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-4 text-center py-16">
                        <p class="text-gray-400 text-4xl mb-3">🐾</p>
                        <p class="text-gray-600 text-lg">No hay mascotas en adopción por el momento. ¡Volvé pronto!</p>
                    </div>
                @endforelse

            </div>

            <div class="mt-10">
                {{ $publicaciones->links() }}
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var p = document.getElementById('provincia_id');
            if (p && p.value) {
                cargarLocalidades(p.value, '{{ (int) request('localidad_id') }}');
            }
        });
    </script>
</body>
</html>
