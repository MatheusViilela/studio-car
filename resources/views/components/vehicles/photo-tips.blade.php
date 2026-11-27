@props([
    'open' => false,
])

{{-- Dicas de captura no pátio. Aberto enquanto o veículo não tem fotos. --}}
<details {{ $attributes->class('group rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50') }} @if ($open) open @endif>
    <summary class="flex cursor-pointer list-none items-center gap-2 px-4 py-3 text-sm font-medium text-zinc-800 select-none dark:text-white [&::-webkit-details-marker]:hidden">
        <flux:icon.light-bulb variant="mini" class="text-accent-content" />
        Dicas para fotos de estúdio perfeitas
        <flux:icon.chevron-down variant="micro" class="ms-auto text-zinc-400 transition group-open:rotate-180" />
    </summary>

    <ul class="grid gap-x-6 gap-y-2.5 px-4 pb-4 text-sm text-zinc-600 sm:grid-cols-2 dark:text-zinc-300">
        <li class="flex gap-2">
            <flux:icon.arrows-pointing-out variant="mini" class="mt-0.5 shrink-0 text-zinc-400" />
            <span><strong class="font-medium text-zinc-800 dark:text-white">Carro inteiro na foto</strong>, com um pouco de espaço em volta. Pneus e para-choques não podem ficar cortados.</span>
        </li>
        <li class="flex gap-2">
            <flux:icon.device-phone-mobile variant="mini" class="mt-0.5 shrink-0 -rotate-90 text-zinc-400" />
            <span><strong class="font-medium text-zinc-800 dark:text-white">Celular deitado</strong>, na altura da maçaneta, sem inclinar para cima ou para baixo.</span>
        </li>
        <li class="flex gap-2">
            <flux:icon.window variant="mini" class="mt-0.5 shrink-0 text-zinc-400" />
            <span><strong class="font-medium text-zinc-800 dark:text-white">Vidros fechados.</strong> O que aparece através do vidro vai junto para o estúdio.</span>
        </li>
        <li class="flex gap-2">
            <flux:icon.squares-2x2 variant="mini" class="mt-0.5 shrink-0 text-zinc-400" />
            <span><strong class="font-medium text-zinc-800 dark:text-white">Fundo limpo atrás do carro</strong>, como um muro ou uma parede, sem outros carros encostados.</span>
        </li>
        <li class="flex gap-2 sm:col-span-2">
            <flux:icon.sun variant="mini" class="mt-0.5 shrink-0 text-zinc-400" />
            <span><strong class="font-medium text-zinc-800 dark:text-white">Luz uniforme:</strong> dia nublado ou sombra aberta. Evite garagem com lâmpadas no teto e sol forte de lado, que viram reflexo na lataria e nos vidros.</span>
        </li>
    </ul>
</details>
