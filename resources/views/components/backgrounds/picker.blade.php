@props(['backgrounds'])

{{-- Escolha de cenário por miniaturas. Repasse o wire:model para o grupo. --}}
<flux:radio.group {{ $attributes }} variant="cards" :indicator="false" class="grid! grid-cols-3 gap-3">
    @foreach ($backgrounds as $background)
        <flux:radio :value="$background->id" wire:key="background-{{ $background->id }}" class="flex-col! items-stretch! gap-2! p-2!">
            <img src="{{ $background->thumbnailUrl() }}" alt="" class="aspect-4/3 w-full rounded-md object-cover" loading="lazy" />
            <span class="flex items-center justify-between gap-1 px-0.5 text-xs font-medium text-zinc-700 dark:text-zinc-200">
                <span class="truncate">{{ $background->name }}</span>
                <flux:radio.indicator />
            </span>
        </flux:radio>
    @endforeach
</flux:radio.group>
