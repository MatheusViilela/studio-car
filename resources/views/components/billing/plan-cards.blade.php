@props([
    'plans',
    'canSubscribe' => false,
])

<div {{ $attributes->class('grid gap-3 md:grid-cols-3') }}>
    @foreach ($plans as $key => $plan)
        <div
            wire:key="plan-{{ $key }}"
            @class([
                'relative flex flex-col gap-4 rounded-2xl border p-5',
                'border-accent ring-1 ring-accent' => $plan['featured'] ?? false,
                'border-zinc-200 dark:border-zinc-700' => ! ($plan['featured'] ?? false),
            ])
        >
            @if ($plan['featured'] ?? false)
                <flux:badge size="sm" color="accent" class="absolute -top-2.5 start-5">Mais escolhido</flux:badge>
            @endif

            <div>
                <flux:heading size="lg">{{ $plan['name'] }}</flux:heading>
                <flux:text class="mt-1 text-sm">{{ $plan['description'] }}</flux:text>
            </div>

            <div class="flex items-baseline gap-1">
                <span class="text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ \Illuminate\Support\Number::currency($plan['price_cents'] / 100, in: 'BRL', locale: 'pt_BR', precision: 0) }}</span>
                <flux:text class="text-sm">/mês</flux:text>
            </div>

            <ul class="flex flex-col gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                <li class="flex items-center gap-2">
                    <flux:icon.check variant="mini" class="text-accent-content" />
                    {{ $plan['photos_per_month'] }} fotos de estúdio por mês
                </li>
                <li class="flex items-center gap-2">
                    <flux:icon.check variant="mini" class="text-accent-content" />
                    Cerca de {{ intdiv($plan['photos_per_month'], 20) }} carros com 20 fotos
                </li>
                <li class="flex items-center gap-2">
                    <flux:icon.check variant="mini" class="text-accent-content" />
                    Logo da loja e todos os cenários
                </li>
            </ul>

            <div class="mt-auto">
                @if ($canSubscribe)
                    <form method="POST" action="{{ route('billing.checkout', $key) }}">
                        @csrf
                        <flux:button
                            type="submit"
                            :variant="($plan['featured'] ?? false) ? 'primary' : 'filled'"
                            class="w-full"
                            data-test="subscribe-{{ $key }}"
                        >
                            Assinar {{ $plan['name'] }}
                        </flux:button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>

@unless ($canSubscribe)
    <flux:text class="text-sm">Só o responsável pela conta pode assinar. Peça para ele escolher um plano.</flux:text>
@endunless
