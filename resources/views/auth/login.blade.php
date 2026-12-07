<x-guest-layout>
    <!-- Estado de sesión -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h1 class="text-2xl font-bold text-gray-900 mb-6">Iniciar sesión</h1>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Correo electrónico -->
        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Contraseña -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-password-input id="password" name="password" class="block mt-1 w-full" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Recordarme -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Recordarme') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('¿Olvidaste tu contraseña?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Ingresar') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 text-center space-y-3">
        <div>
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('register') }}">
                {{ __('¿No tenés cuenta? Registrarse') }}
            </a>
        </div>

        <div>
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('reactivar-cuenta.create') }}">
                ¿Diste de baja tu cuenta? Reactivala
            </a>
        </div>

        <div>
            <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'refugio-info')" class="underline text-sm text-emerald-700 hover:text-emerald-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('¿Sos un refugio? Solicitá tu usuario') }}
            </button>
        </div>
    </div>

    <x-modal name="refugio-info" focusable>
        <div class="p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-3">Solicitá tu usuario de Refugio</h2>
            <p class="text-sm text-gray-600 mb-4">
                Si sos un Refugio y querés solicitar un usuario, comunicate al mail
                <a href="mailto:admin@adoptapp.sytes.net" class="font-semibold text-emerald-700">admin@adoptapp.sytes.net</a>
                con los siguientes datos:
            </p>
            <ul class="list-disc list-inside text-sm text-gray-700 space-y-1 mb-6">
                <li>Nombre de Refugio</li>
                <li>Nombre y Apellido del Referente</li>
                <li>DNI del Referente</li>
                <li>Teléfono del Referente</li>
                <li>Dirección del Refugio</li>
                <li>Teléfono del Refugio</li>
                <li>Mail del Refugio</li>
                <li>Localidad del Refugio</li>
            </ul>
            <div class="flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Cerrar</x-secondary-button>
            </div>
        </div>
    </x-modal>
</x-guest-layout>
