<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:spacer />
            <x-theme-toggle />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.group :heading="__('Plataforma')" class="grid">
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    {{ __('Dashboard') }}
                </flux:sidebar.item>
                @canany(['methods.view', 'categories.view', 'products.view', 'warehouses.view'])
                    <flux:sidebar.group expandable icon="list-bullet" heading="Catalogos" class="grid" :expanded="request()->routeIs([
                                            'categories.index',
                                            'products.*',
                                            'warehouses.index',
                                            'methods.index'
                                        ])">
                        @can('methods.view')
                            <flux:sidebar.item icon="credit-card" :href="route('methods.index')"
                                :current="request()->routeIs('methods.index')" wire:navigate>
                                Metodos de Pago
                            </flux:sidebar.item>
                        @endcan
                        @can('categories.view')
                            <flux:sidebar.item icon="swatch" :href="route('categories.index')"
                                :current="request()->routeIs('categories.index')" wire:navigate>
                                Categorías
                            </flux:sidebar.item>
                        @endcan
                        @can('products.view')
                            <flux:sidebar.item icon="cube" :href="route('products.index')"
                                :current="request()->routeIs('products.*')" wire:navigate>
                                Productos
                            </flux:sidebar.item>
                        @endcan
                        @can('warehouses.view')
                            <flux:sidebar.item icon="building-storefront" :href="route('warehouses.index')"
                                :current="request()->routeIs('warehouses.index')" wire:navigate>
                                Almacenes
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany


            </flux:sidebar.group>

            @canany(['purchases.view', 'inventory-adjustments.view', 'transfers.view'])
                <flux:sidebar.group :heading="__('Movimientos')" class="grid">
                    @can('purchases.view')
                        <flux:sidebar.item icon="shopping-cart" :href="route('purchases.index')"
                            :current="request()->routeIs('purchases.*')" wire:navigate>
                            {{ __('Compras') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('inventory-adjustments.view')
                        <flux:sidebar.item icon="adjustments-horizontal" :href="route('inventory-adjustments.index')"
                            :current="request()->routeIs('inventory-adjustments.*')" wire:navigate>
                            {{ __('Ajustes de inventario') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('transfers.view')
                        <flux:sidebar.item icon="arrows-right-left" :href="route('transfers.index')"
                            :current="request()->routeIs('transfers.*')" wire:navigate>
                            {{ __('Transferencias') }}
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>
            @endcanany

            @canany(['cash.sessions.view', 'quotes.view', 'sales.view'])
                <flux:sidebar.group :heading="__('Ventas')" class="grid">
                    @can('cash.sessions.view')
                        <flux:sidebar.item icon="banknotes" :href="route('cash-registers.index')"
                            :current="request()->routeIs('cash-registers.*')" wire:navigate>
                            {{ __('Cajas') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('quotes.view')
                        <flux:sidebar.item icon="document-text" :href="route('quotes.index')"
                            :current="request()->routeIs('quotes.*')" wire:navigate>
                            Presupuestos
                        </flux:sidebar.item>
                    @endcan
                    @can('sales.view')
                        <flux:sidebar.item icon="shopping-bag" :href="route('sales.index')"
                            :current="request()->routeIs('sales.*')" wire:navigate>
                            Ventas
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>
            @endcanany


            @canany(['identities.view', 'customers.view', 'suppliers.view', 'employees.view', 'roles.view'])
                <flux:sidebar.group :heading="__('Usuarios')" class="grid">
                    @can('employees.view')
                        <flux:sidebar.item icon="identification" :href="route('employees.index')"
                            :current="request()->routeIs('employees.*')" wire:navigate>
                            Empleados
                        </flux:sidebar.item>
                    @endcan
                    @can('roles.view')
                        <flux:sidebar.item icon="shield-check" :href="route('roles.index')"
                            :current="request()->routeIs('roles.*')" wire:navigate>
                            Roles y permisos
                        </flux:sidebar.item>
                    @endcan
                    @canany(['identities.view', 'customers.view', 'suppliers.view'])
                        <flux:sidebar.group expandable icon="users" heading="Clientes y Proveedores" class="grid" :expanded="request()->routeIs([
                                                'customers.*',
                                                'suppliers.*',
                                                'identities.index'
                                            ])">
                            @can('identities.view')
                                <flux:sidebar.item icon="document-text" :href="route('identities.index')"
                                    :current="request()->routeIs('identities.index')" wire:navigate>
                                    Identidades
                                </flux:sidebar.item>
                            @endcan
                            @can('customers.view')
                                <flux:sidebar.item icon="user" :href="route('customers.index')"
                                    :current="request()->routeIs('customers.*')" wire:navigate>
                                    Clientes
                                </flux:sidebar.item>
                            @endcan
                            @can('suppliers.view')
                                <flux:sidebar.item icon="user" :href="route('suppliers.index')"
                                    :current="request()->routeIs('suppliers.*')" wire:navigate>
                                    Proveedores
                                </flux:sidebar.item>
                            @endcan
                        </flux:sidebar.group>
                    @endcanany
                </flux:sidebar.group>
            @endcanany

        </flux:sidebar.nav>

        <flux:spacer />

        <flux:sidebar.nav>
            <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit"
                target="_blank">
                {{ __('Repository') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire"
                target="_blank">
                {{ __('Documentation') }}
            </flux:sidebar.item>
        </flux:sidebar.nav>

        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <x-theme-toggle />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('Log out') }}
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

    @if (session()->has('toast'))
        <div x-data x-init="$flux.toast(@js(session('toast')))" hidden></div>
    @endif

    @fluxScripts
</body>

</html>