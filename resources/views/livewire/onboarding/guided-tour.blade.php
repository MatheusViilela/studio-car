@php
    $steps = [
        'welcome' => ['label' => null, 'target' => null],
        'continue' => ['label' => null, 'target' => null],
        'vehicle-form' => ['label' => 'Passo 1 de 3', 'target' => 'vehicle-form'],
        'upload' => ['label' => 'Passo 2 de 3', 'target' => 'photo-upload'],
        'process' => ['label' => 'Passo 3 de 3', 'target' => 'process-photos'],
        'processing' => ['label' => 'Passo 3 de 3', 'target' => 'photo-grid'],
        'result' => ['label' => 'Pronto', 'target' => 'processed-photo'],
    ];
    $current = $steps[$this->step];
@endphp

<div>
@unless ($finished)
<div x-data="guidedTour(@js($current['target']))" wire:key="tour-{{ $this->step }}">
    {{-- Destaque do elemento do passo. --}}
    <div
        x-show="rect && ! minimized"
        x-cloak
        class="pointer-events-none absolute z-40 rounded-xl ring-2 ring-accent ring-offset-2 ring-offset-white transition-opacity motion-safe:animate-pulse dark:ring-offset-zinc-800"
        x-bind:style="rect && `top: ${rect.top}px; left: ${rect.left}px; width: ${rect.width}px; height: ${rect.height}px`"
    ></div>

    {{-- Tour minimizado. --}}
    <button
        type="button"
        x-show="minimized"
        x-cloak
        x-on:click="minimized = false"
        class="fixed end-4 bottom-4 z-50 flex items-center gap-2 rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white shadow-lg dark:bg-white dark:text-zinc-900"
    >
        <flux:icon.map variant="mini" />
        Tour{{ $current['label'] ? ' · '.$current['label'] : '' }}
    </button>

    <div
        x-show="! minimized"
        x-transition.opacity.duration.200ms
        class="fixed inset-x-3 bottom-3 z-50 flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-xl sm:inset-x-auto sm:end-6 sm:bottom-6 sm:w-96 dark:border-zinc-700 dark:bg-zinc-900"
        role="dialog"
        aria-label="Tour guiado"
        data-test="guided-tour"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                @if ($current['label'])
                    <flux:text class="text-xs font-medium tracking-wide text-accent-content uppercase">{{ $current['label'] }}</flux:text>
                @endif

                <flux:heading size="lg">
                    @switch($this->step)
                        @case('welcome') Bem-vindo ao EstudioCar @break
                        @case('continue') Continue de onde parou @break
                        @case('vehicle-form') Cadastre o veículo @break
                        @case('upload') Envie as fotos do pátio @break
                        @case('process') Leve as fotos ao estúdio @break
                        @case('processing') Suas fotos estão no estúdio @break
                        @case('result') Suas fotos de estúdio estão prontas @break
                    @endswitch
                </flux:heading>
            </div>

            <flux:button size="xs" variant="ghost" icon="minus" x-on:click="minimized = true" aria-label="Minimizar tour" />
        </div>

        <flux:text class="text-sm">
            @switch($this->step)
                @case('welcome')
                    @if ($this->trialPhotos)
                        Este é um ambiente de teste: você pode transformar até {{ $this->trialPhotos }} fotos do pátio em fotos de estúdio.
                    @else
                        Aqui as fotos do pátio viram fotos de estúdio.
                    @endif
                    Vamos fazer juntos em 3 passos: cadastrar o carro, enviar as fotos e levar ao estúdio.
                    @break
                @case('continue')
                    Falta pouco: abra o veículo para enviar as fotos e levar ao estúdio.
                    @break
                @case('vehicle-form')
                    A placa já basta para começar. Marca, modelo, ano e preço deixam o anúncio completo e podem ser preenchidos depois.
                    @break
                @case('upload')
                    Tire as fotos no pátio ou escolha da galeria.
                    @if ($this->trialPhotos)
                        No teste você envia até {{ $this->trialPhotos }} fotos: frente em 3/4, lateral e traseira ficam ótimas.
                    @endif
                    Veja as dicas de captura acima para um resultado melhor.
                    @break
                @case('process')
                    Quando as miniaturas aparecerem, toque em <strong>Processar fotos</strong> e escolha o cenário do estúdio.
                    @break
                @case('processing')
                    Cada foto leva cerca de 1 minuto. Pode continuar usando o sistema: avisamos quando ficar pronto.
                    @break
                @case('result')
                    Toque em uma foto para comparar o antes e depois. Para baixar, use o botão <strong>Baixar fotos</strong> no topo.
                    @break
            @endswitch
        </flux:text>

        <div class="flex items-center justify-between gap-3">
            @if ($this->step === 'result')
                <span></span>
                <flux:button variant="primary" size="sm" wire:click="finish" data-test="finish-tour">Concluir tour</flux:button>
            @else
                <flux:button variant="ghost" size="sm" wire:click="finish" wire:confirm="Pular o tour? Ele não aparece de novo." class="-ms-2">Pular tour</flux:button>

                @if ($this->step === 'welcome')
                    <flux:button variant="primary" size="sm" :href="route('vehicles.create')" wire:navigate>Cadastrar veículo</flux:button>
                @elseif ($this->step === 'continue' && $this->latestVehicle)
                    <flux:button variant="primary" size="sm" :href="route('vehicles.show', $this->latestVehicle)" wire:navigate>Abrir veículo</flux:button>
                @endif
            @endif
        </div>
    </div>
</div>
@endunless
</div>
