<div class="mx-auto flex w-full max-w-3xl flex-col gap-8">
    <div class="flex flex-col gap-2">
        <flux:button :href="route('vehicles.index')" variant="subtle" size="sm" icon="arrow-left" inset="left" class="self-start" wire:navigate>Veículos</flux:button>
        <flux:heading size="xl" level="1">Novo veículo</flux:heading>
    </div>

    <form wire:submit="save" class="flex flex-col gap-10" data-tour="vehicle-form">
        <x-vehicles.form-fields />

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <flux:button :href="route('vehicles.index')" variant="ghost" wire:navigate>Cancelar</flux:button>
            <flux:button type="submit" variant="primary" data-test="save-vehicle-button">Cadastrar veículo</flux:button>
        </div>
    </form>
</div>
