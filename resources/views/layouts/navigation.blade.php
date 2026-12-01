<nav x-data="{ open: false }" class="bg-black border-b border-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ url('/') }}">
                        <img src="{{ asset('images/adoptapp.png') }}" alt="ADOPTAPP" class="h-14 w-auto">
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @auth
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-gray-300 hover:text-emerald-400">
                            {{ __('Dashboard') }}
                        </x-nav-link>

                        {{-- Botón para Adoptante --}}
                        @if(auth()->user()->role === 'adoptante')
                            <x-nav-link :href="route('adoptante.dashboard')" :active="request()->routeIs('adoptante.dashboard')" class="text-gray-300 hover:text-emerald-400">
                                {{ __('Mis Solicitudes') }}
                            </x-nav-link>
                        @endif

                        {{-- Botón para Admin --}}
                        @if(auth()->user()->role === 'admin')
                            <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" class="text-gray-300 hover:text-emerald-400">
                                {{ __('Panel Admin') }}
                            </x-nav-link>
                        @endif

                        {{-- Botón para Refugio --}}
                        @if(auth()->user()->role === 'refugio')
                            <x-nav-link :href="route('refugio.dashboard')" :active="request()->routeIs('refugio.dashboard')" class="text-gray-300 hover:text-emerald-400">
                                {{ __('Panel Refugio') }}
                            </x-nav-link>
                            <x-nav-link :href="route('refugio.adopciones.index')" :active="request()->routeIs('refugio.adopciones.*')" class="text-gray-300 hover:text-emerald-400">
                                {{ __('Adopciones') }}
                            </x-nav-link>
                            <x-nav-link :href="route('refugio.notificaciones.index')" :active="request()->routeIs('refugio.notificaciones.*')" class="text-gray-300 hover:text-emerald-400">
                                {{ __('Notificaciones') }}
                                @php($noLeidas = auth()->user()->unreadNotifications()->count())
                                @if($noLeidas > 0)
                                    <span class="ml-1 inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-500 text-white">{{ $noLeidas }}</span>
                                @endif
                            </x-nav-link>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Settings Dropdown o Botones de Login -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @auth
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-300 bg-black hover:text-emerald-400 focus:outline-none transition ease-in-out duration-150">
                                <div>{{ Auth::user()->name }}</div>
                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Perfil') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Cerrar Sesión') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-gray-300 hover:text-emerald-400 font-medium">Iniciar Sesión</a>
                    <a href="{{ route('register') }}" class="ms-4 text-sm text-gray-300 hover:text-emerald-400 font-medium">Registrarse</a>
                @endauth
            </div>

            <!-- Hamburger (Móvil) -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-white hover:bg-gray-800 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
</nav>