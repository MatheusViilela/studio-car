<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
        <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>

        <x-empty-state icon="camera" heading="Seu estúdio está pronto" class="py-20">
            Cadastre um veículo para começar a transformar as fotos do pátio em imagens de estúdio.

            <x-slot:actions>
                <flux:button :href="route('vehicles.create')" variant="primary" icon="plus" wire:navigate>Cadastrar veículo</flux:button>
            </x-slot:actions>
        </x-empty-state>
    </div>
</x-layouts::app>
