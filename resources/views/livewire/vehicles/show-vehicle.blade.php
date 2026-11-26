<div class="mx-auto flex w-full max-w-5xl flex-col gap-10">
    <div class="flex flex-col gap-2">
        <flux:button :href="route('vehicles.index')" variant="subtle" size="sm" icon="arrow-left" inset="left" class="self-start" wire:navigate>Veículos</flux:button>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="xl" level="1">{{ $vehicle->displayName() }}</flux:heading>
                    <flux:badge size="sm" :color="$vehicle->status->color()">{{ $vehicle->status->label() }}</flux:badge>
                </div>
                @if ($vehicle->formattedPlate())
                    <flux:text>{{ $vehicle->formattedPlate() }}</flux:text>
                @endif
            </div>

            @can('update', $vehicle)
                <flux:button :href="route('vehicles.edit', $vehicle)" icon="pencil-square" wire:navigate>Editar</flux:button>
            @endcan
        </div>
    </div>

    <section class="flex flex-col gap-4">
        <flux:heading size="lg">Fotos</flux:heading>
        <x-empty-state icon="photo" heading="Nenhuma foto ainda">
            As fotos deste veículo vão aparecer aqui, prontas para o anúncio.
        </x-empty-state>
    </section>

    <section class="flex flex-col gap-4">
        <flux:heading size="lg">Dados do veículo</flux:heading>

        <dl class="grid grid-cols-2 gap-x-6 gap-y-5 rounded-2xl border border-zinc-200 p-5 sm:grid-cols-3 dark:border-zinc-700">
            @foreach ([
                'Marca' => $vehicle->brand,
                'Modelo' => $vehicle->model,
                'Versão' => $vehicle->version,
                'Ano' => $vehicle->formattedYears(),
                'Cor' => $vehicle->color,
                'Quilometragem' => $vehicle->formattedMileage(),
                'Câmbio' => $vehicle->transmission?->label(),
                'Combustível' => $vehicle->fuel?->label(),
                'Portas' => $vehicle->doors,
                'Preço' => $vehicle->formattedPrice(),
            ] as $label => $value)
                <div class="flex flex-col gap-0.5">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="text-sm font-medium text-zinc-800 dark:text-white">{{ $value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($vehicle->notes)
            <div class="flex flex-col gap-1">
                <flux:text class="text-sm">Observações</flux:text>
                <flux:text variant="strong" class="whitespace-pre-line">{{ $vehicle->notes }}</flux:text>
            </div>
        @endif
    </section>
</div>
