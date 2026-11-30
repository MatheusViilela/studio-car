<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="car" :href="route('vehicles.index')" :current="request()->routeIs('vehicles.*')" wire:navigate>
                    Veículos
                </flux:sidebar.item>
                <flux:sidebar.item icon="credit-card" :href="route('billing.edit')" :current="request()->routeIs('billing.*')" wire:navigate>
                    Assinatura
                </flux:sidebar.item>
            </flux:sidebar.nav>

            @can('access-platform-admin')
                <flux:sidebar.nav>
                    <flux:sidebar.group heading="Plataforma">
                        <flux:sidebar.item icon="envelope" :href="route('admin.invitations')" :current="request()->routeIs('admin.*')" wire:navigate>
                            Convites de teste
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                </flux:sidebar.nav>
            @endcan

            <flux:spacer />

            <flux:dropdown position="bottom" align="start" class="hidden lg:block">
                <flux:sidebar.profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down"
                    data-test="sidebar-menu-button"
                />

                <x-user-menu />
            </flux:dropdown>
        </flux:sidebar>

        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <x-user-menu />
            </flux:dropdown>
        </flux:header>

        <flux:main>
            <livewire:billing.plan-status />

            {{ $slot }}
        </flux:main>

        @unless (auth()->user()->isOnboarded())
            <livewire:onboarding.guided-tour />
        @endunless

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
