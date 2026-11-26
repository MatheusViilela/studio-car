{{-- Campos do VehicleForm. Usado dentro de um componente Livewire com `public VehicleForm $form`. --}}
<div class="flex flex-col gap-10">
    <section class="flex flex-col gap-5">
        <div>
            <flux:heading size="lg">Identificação</flux:heading>
            <flux:text>Preencha a placa ou a marca e o modelo. O resto pode ficar para depois.</flux:text>
        </div>

        <div class="grid items-start gap-5 sm:grid-cols-2">
            <flux:input
                wire:model="form.plate"
                label="Placa"
                placeholder="ABC1D23"
                maxlength="8"
                autocapitalize="characters"
                class:input="uppercase"
            />
            <flux:input wire:model="form.brand" label="Marca" placeholder="Volkswagen" />
            <flux:input wire:model="form.model" label="Modelo" placeholder="Polo" />
            <flux:input wire:model="form.version" label="Versão" placeholder="Highline 1.0 TSI" />
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <flux:heading size="lg">Detalhes</flux:heading>

        <div class="grid items-start gap-5 sm:grid-cols-2">
            <flux:input wire:model="form.manufacture_year" label="Ano de fabricação" type="number" inputmode="numeric" placeholder="2023" />
            <flux:input wire:model="form.model_year" label="Ano do modelo" type="number" inputmode="numeric" placeholder="2024" />
            <flux:input wire:model="form.color" label="Cor" placeholder="Branco" />
            <flux:input
                wire:model="form.mileage"
                label="Quilometragem"
                inputmode="numeric"
                mask:dynamic="$money($input, ',', '.', 0)"
                placeholder="45.000"
            >
                <x-slot name="iconTrailing">
                    <span class="text-sm text-zinc-400">km</span>
                </x-slot>
            </flux:input>

            <flux:select wire:model="form.transmission" label="Câmbio" placeholder="Selecione">
                @foreach (\App\Enums\Transmission::cases() as $transmission)
                    <flux:select.option :value="$transmission->value">{{ $transmission->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="form.fuel" label="Combustível" placeholder="Selecione">
                @foreach (\App\Enums\Fuel::cases() as $fuel)
                    <flux:select.option :value="$fuel->value">{{ $fuel->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="form.doors" label="Portas" placeholder="Selecione">
                @foreach ([2, 3, 4, 5] as $doors)
                    <flux:select.option :value="$doors">{{ $doors }} portas</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </section>

    <section class="flex flex-col gap-5">
        <flux:heading size="lg">Venda</flux:heading>

        <div class="grid items-start gap-5 sm:grid-cols-2">
            <flux:input
                wire:model="form.price"
                label="Preço"
                inputmode="decimal"
                mask:dynamic="$money($input, ',', '.')"
                placeholder="85.900,00"
            >
                <x-slot name="iconLeading">
                    <span class="text-sm text-zinc-400">R$</span>
                </x-slot>
            </flux:input>
        </div>

        <flux:textarea wire:model="form.notes" label="Observações" rows="3" placeholder="Único dono, revisões em dia..." />
    </section>
</div>
