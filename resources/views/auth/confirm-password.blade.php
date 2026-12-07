<x-guest-layout>
    <h1 class="text-2xl font-bold text-gray-900 mb-4">Confirmar contraseña</h1>

    <div class="mb-4 text-sm text-gray-600">
        {{ __('Esta es un área segura. Confirmá tu contraseña antes de continuar.') }}
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Contraseña -->
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-password-input id="password" name="password" class="block mt-1 w-full" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button>
                {{ __('Confirmar') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
