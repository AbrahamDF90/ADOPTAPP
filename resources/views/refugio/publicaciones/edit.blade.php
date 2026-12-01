<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editar Publicación') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('refugio.publicaciones.update', $publicacion) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')

                    @include('refugio.publicaciones._form')

                    <div class="flex justify-between items-center mt-6">
                        <a href="{{ route('refugio.dashboard') }}" class="text-gray-600 hover:underline">Cancelar</a>
                        <button type="submit" class="bg-emerald-600 text-white px-6 py-2 rounded hover:bg-emerald-700 transition">
                            Actualizar Publicación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
