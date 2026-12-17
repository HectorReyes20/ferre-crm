<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh max-w-full bg-zinc-50/70 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2"
        >
            Saltar al contenido principal
        </a>

        <flux:sidebar sticky collapsible="mobile" persist="false" class="w-64 shrink-0 border-e border-zinc-200/90 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header class="shrink-0 border-b border-zinc-100 pb-3 dark:border-zinc-800/80">
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="min-h-10 min-w-10 shrink-0 lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav
                aria-label="Menú principal"
                x-data
                x-on:click="if (window.innerWidth < 1024 && $event.target.closest('a')) { const sb = $el.closest('[data-flux-sidebar]'); if (sb && !sb.hasAttribute('data-flux-sidebar-collapsed-mobile')) { $dispatch('flux-sidebar-toggle'); } }"
                class="mt-1 min-h-0 flex-1 gap-4 overflow-y-auto py-1"
            >
                <flux:sidebar.group :heading="__('Operación Comercial')" class="grid gap-1.5">
                    <flux:sidebar.item
                        icon="squares-2x2"
                        :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                    >
                        {{ __('Panel de Control') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="cube"
                        :href="route('products.index')"
                        :current="request()->routeIs('products.*')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                    >
                        {{ __('Inventario') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="document-text"
                        :href="route('invoices.index')"
                        :current="request()->routeIs('invoices.index') || request()->routeIs('invoices.show') || request()->routeIs('invoices.edit')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                    >
                        {{ __('Ventas y Fiados') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="users"
                        :href="route('clients.index')"
                        :current="request()->routeIs('clients.*')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                    >
                        {{ __('Clientes') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group :heading="__('Acciones Rápidas')" class="grid gap-1.5">
                    <flux:sidebar.item
                        icon="plus-circle"
                        :href="route('invoices.create')"
                        :current="request()->routeIs('invoices.create')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                    >
                        {{ __('Registrar Venta') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="exclamation-triangle"
                        :href="route('products.index', ['lowStockOnly' => true])"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors lg:min-h-9"
                    >
                        {{ __('Alertas de Stock') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="cog"
                        :href="route('company.edit')"
                        :current="request()->routeIs('company.edit')"
                        wire:navigate
                        class="min-h-11 rounded-lg font-medium transition-colors data-current:bg-indigo-50 data-current:text-indigo-700 lg:min-h-9 dark:data-current:bg-indigo-950/70 dark:data-current:text-indigo-300"
                        data-test="sidebar-company-settings-link"
                    >
                        {{ __('Configuración') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="mt-auto block shrink-0" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile & Tablet Header (< 1024px) -->
        <flux:header class="sticky top-0 z-10 min-h-16 w-full min-w-0 border-b border-zinc-200/90 bg-white/95 px-4 backdrop-blur-sm sm:px-6 lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="flex min-w-0 items-center gap-2">
                <flux:sidebar.toggle
                    class="flex size-11 shrink-0 items-center justify-center rounded-lg lg:hidden"
                    icon="bars-3"
                    inset="left"
                    aria-label="Abrir menú de navegación"
                />

                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
            </div>

            <nav aria-label="Navegación rápida tablet" class="mx-4 hidden items-center gap-1 md:flex lg:hidden">
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    @class([
                        'rounded-lg px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors',
                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('dashboard'),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white' => ! request()->routeIs('dashboard'),
                    ])
                >
                    Panel
                </a>
                <a
                    href="{{ route('products.index') }}"
                    wire:navigate
                    @class([
                        'rounded-lg px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors',
                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('products.*'),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white' => ! request()->routeIs('products.*'),
                    ])
                >
                    Inventario
                </a>
                <a
                    href="{{ route('invoices.index') }}"
                    wire:navigate
                    @class([
                        'rounded-lg px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors',
                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('invoices.*'),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white' => ! request()->routeIs('invoices.*'),
                    ])
                >
                    Ventas y Fiados
                </a>
                <a
                    href="{{ route('clients.index') }}"
                    wire:navigate
                    @class([
                        'rounded-lg px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors',
                        'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300' => request()->routeIs('clients.*'),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white' => ! request()->routeIs('clients.*'),
                    ])
                >
                    Clientes
                </a>
            </nav>

            <flux:spacer />

            <flux:dropdown position="bottom" align="end">
                <flux:profile
                    circle
                    class="min-h-11 px-1.5"
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                >
                    <x-slot:avatar>
                        <flux:avatar
                            circle
                            size="sm"
                            color="indigo"
                            :name="auth()->user()->name"
                            :initials="auth()->user()->initials()"
                        />
                    </x-slot:avatar>
                </flux:profile>

                <flux:menu class="w-60">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2.5 px-2.5 py-2 text-start text-sm">
                                <flux:avatar
                                    circle
                                    size="sm"
                                    color="indigo"
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate font-semibold">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('company.edit')" icon="cog" class="min-h-11" wire:navigate>
                            {{ __('Configuración de empresa') }}
                        </flux:menu.item>
                        <flux:menu.item :href="route('profile.edit')" icon="user" class="min-h-11" wire:navigate>
                            {{ __('Mi perfil') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="min-h-11 w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Cerrar sesión') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
