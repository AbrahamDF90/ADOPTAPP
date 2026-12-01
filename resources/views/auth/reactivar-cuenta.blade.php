<x-guest-layout>
    <div class="mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Reactivar mi cuenta</h2>
        <p class="text-sm text-gray-600 mt-1">
            Si diste de baja tu cuenta de adoptante, ingresá tu email y contraseña.
            Tu historial de adopciones se conserva; las solicitudes que estaban activas
            quedaron canceladas al darte de baja.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('reactivar-cuenta.store') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                Volver al login
            </a>

            <x-primary-button>
                Reactivar cuenta
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
