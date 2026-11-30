<section class="flex flex-col gap-4" x-data="{ copied: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="lg">Descrição para venda</flux:heading>
            <flux:text class="mt-1 text-sm">Escrita pela IA com os dados e as observações do veículo, pronta para colar nos portais.</flux:text>
        </div>

        @can('update', $vehicle)
            <div class="flex gap-2 max-sm:w-full">
                @if ($description !== '')
                    <flux:button
                        icon="clipboard-document"
                        class="max-sm:flex-1"
                        x-on:click="navigator.clipboard.writeText($wire.description); copied = true; setTimeout(() => copied = false, 2000)"
                        wire:loading.attr="disabled"
                        wire:target="generate"
                    >
                        <span x-show="! copied">Copiar</span>
                        <span x-show="copied" x-cloak>Copiado</span>
                    </flux:button>
                @endif

                <flux:button
                    variant="primary"
                    icon="sparkles"
                    wire:click="generate"
                    wire:loading.attr="disabled"
                    wire:target="generate"
                    class="max-sm:flex-1"
                    data-test="generate-listing-button"
                >
                    <span wire:loading.remove wire:target="generate">{{ $description === '' ? 'Gerar descrição' : 'Gerar novamente' }}</span>
                    <span wire:loading wire:target="generate">Escrevendo…</span>
                </flux:button>
            </div>
        @endcan
    </div>

    <div
        @class([
            'rounded-2xl border border-zinc-200 p-5 dark:border-zinc-700',
            'hidden' => $description === '',
        ])
        wire:loading.class.remove="hidden"
        wire:target="generate"
    >
        <div
            wire:stream="listing"
            class="text-sm leading-relaxed whitespace-pre-line text-zinc-800 dark:text-zinc-200"
            data-test="listing-description"
        >{{ $description }}</div>
    </div>

    @if ($description === '')
        <div wire:loading.remove wire:target="generate">
            <x-empty-state icon="document-text" heading="Nenhuma descrição ainda">
                Preencha os dados e as observações do veículo (opcionais, revisões, condições) e gere uma descrição em segundos. A IA usa só o que estiver cadastrado.
            </x-empty-state>
        </div>
    @endif
</section>
