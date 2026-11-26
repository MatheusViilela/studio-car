@props([
    'icon' => null,
    'heading',
])

<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-zinc-200 px-6 py-16 text-center dark:border-zinc-700') }}>
    @if ($icon)
        <flux:icon :icon="$icon" class="size-10 text-zinc-300 dark:text-zinc-600" />
    @endif

    <flux:heading size="lg">{{ $heading }}</flux:heading>

    @if ($slot->isNotEmpty())
        <flux:text class="max-w-sm">{{ $slot }}</flux:text>
    @endif

    @isset($actions)
        <div class="mt-3 flex flex-wrap justify-center gap-3">{{ $actions }}</div>
    @endisset
</div>
