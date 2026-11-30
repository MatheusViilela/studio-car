<div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
    <div class="flex items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Veículos</flux:heading>
        <flux:button :href="route('vehicles.create')" variant="primary" icon="plus" wire:navigate>
            <span class="max-sm:hidden">Novo veículo</span>
            <span class="sm:hidden">Novo</span>
        </flux:button>
    </div>

    @if ($this->vehicles->isEmpty() && $search === '')
        <x-empty-state icon="car" heading="Nenhum veículo ainda">
            Cadastre o primeiro veículo do pátio. Depois é só enviar as fotos.

            <x-slot:actions>
                <flux:button :href="route('vehicles.create')" variant="primary" icon="plus" wire:navigate>Cadastrar veículo</flux:button>
            </x-slot:actions>
        </x-empty-state>
    @else
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="Buscar por placa, marca ou modelo"
            clearable
            class="sm:max-w-sm"
        />

        @if ($this->vehicles->isEmpty())
            <x-empty-state icon="magnifying-glass" heading="Nenhum veículo encontrado">
                Nada corresponde a "{{ $search }}". Confira a placa ou tente outro termo.
            </x-empty-state>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-60" wire:target="search">
                @foreach ($this->vehicles as $vehicle)
                    <a
                        wire:key="vehicle-{{ $vehicle->id }}"
                        href="{{ route('vehicles.show', $vehicle) }}"
                        wire:navigate
                        class="group flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white transition hover:border-zinc-300 hover:shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600"
                    >
                        <div class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                            @if ($vehicle->coverPhoto?->isPrepared())
                                <img src="{{ $vehicle->coverPhoto->bestThumbnailUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-[1.02]" />
                            @else
                                <flux:icon.car class="size-10 text-zinc-300 dark:text-zinc-600" />
                            @endif
                        </div>

                        <div class="flex flex-col gap-1 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <flux:heading class="truncate">{{ $vehicle->displayName() }}</flux:heading>
                                <flux:badge size="sm" :color="$vehicle->status->color()" inset="top bottom">{{ $vehicle->status->label() }}</flux:badge>
                            </div>
                            <flux:text class="truncate">
                                {{ collect([$vehicle->formattedPlate(), $vehicle->formattedMileage()])->filter()->join(' · ') ?: 'Sem placa' }}
                            </flux:text>
                            @if ($vehicle->formattedPrice())
                                <flux:text variant="strong" class="mt-1 font-medium">{{ $vehicle->formattedPrice() }}</flux:text>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <flux:pagination :paginator="$this->vehicles" />
        @endif
    @endif
</div>
