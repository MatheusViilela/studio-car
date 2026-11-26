@props([
    'before',
    'after',
    'placement' => null,
])

{{--
    Antes e depois arrastável. O "antes" é a foto original posicionada como no
    estúdio (placement em % da imagem final), para o carro ficar no mesmo lugar.
--}}
<div
    x-data="beforeAfter"
    x-on:pointerdown="start($event)"
    x-on:pointermove="follow($event)"
    x-on:pointerup="stop()"
    x-on:pointercancel="stop()"
    {{ $attributes->class('relative aspect-[4/3] cursor-ew-resize touch-pan-y select-none overflow-hidden bg-zinc-100 dark:bg-zinc-800') }}
>
    <img src="{{ $after }}" alt="Foto de estúdio" draggable="false" class="absolute inset-0 size-full object-cover" />

    <div class="absolute inset-0 overflow-hidden bg-zinc-200 dark:bg-zinc-900" x-bind:style="`clip-path: inset(0 ${100 - position}% 0 0)`">
        @if ($placement)
            <img
                src="{{ $before }}"
                alt="Foto original"
                draggable="false"
                class="absolute h-auto max-w-none"
                style="left: {{ $placement['left'] }}%; top: {{ $placement['top'] }}%; width: {{ $placement['width'] }}%"
            />
        @else
            <img src="{{ $before }}" alt="Foto original" draggable="false" class="size-full object-contain" />
        @endif
    </div>

    <span class="pointer-events-none absolute start-3 top-3 rounded-full bg-black/55 px-2.5 py-1 text-xs font-medium text-white backdrop-blur transition-opacity" x-bind:class="position < 12 && 'opacity-0'">Antes</span>
    <span class="pointer-events-none absolute end-3 top-3 rounded-full bg-black/55 px-2.5 py-1 text-xs font-medium text-white backdrop-blur transition-opacity" x-bind:class="position > 88 && 'opacity-0'">Depois</span>

    <div class="pointer-events-none absolute inset-y-0 -ms-px w-0.5 bg-white/90 shadow-[0_0_8px_rgba(0,0,0,0.35)]" x-bind:style="`left: ${position}%`">
        <div
            role="slider"
            tabindex="0"
            aria-label="Comparar antes e depois"
            aria-valuemin="0"
            aria-valuemax="100"
            x-bind:aria-valuenow="Math.round(position)"
            x-on:keydown.left.prevent="nudge(-5)"
            x-on:keydown.right.prevent="nudge(5)"
            class="pointer-events-auto absolute top-1/2 left-1/2 flex size-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-zinc-800 shadow-lg ring-1 ring-black/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
        >
            <flux:icon.chevron-up-down variant="mini" class="rotate-90" />
        </div>
    </div>
</div>
