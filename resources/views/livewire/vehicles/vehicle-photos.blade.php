<section
    class="flex flex-col gap-4"
    x-data="photoUploader('uploads')"
    x-on:photos-stored.window="stored += $event.detail.count"
    @if ($this->isPreparing) wire:poll.3s @endif
>
    <div class="flex items-baseline justify-between gap-4">
        <flux:heading size="lg">Fotos</flux:heading>
        @if ($this->photos->isNotEmpty())
            <flux:text class="text-sm tabular-nums">{{ $this->photos->count() }} de {{ config('media.max_photos_per_vehicle') }}</flux:text>
        @endif
    </div>

    @can('update', $vehicle)
        {{-- Celular: câmera ou galeria. --}}
        <div class="grid grid-cols-2 gap-3 sm:hidden">
            <label class="flex h-12 cursor-pointer items-center justify-center gap-2 rounded-lg bg-accent text-sm font-medium text-accent-foreground">
                <flux:icon.camera variant="mini" />
                Tirar fotos
                <input type="file" accept="image/*" capture="environment" multiple class="sr-only" x-on:change="send($event.target.files); $event.target.value = ''" />
            </label>
            <label class="flex h-12 cursor-pointer items-center justify-center gap-2 rounded-lg border border-zinc-200 text-sm font-medium text-zinc-800 dark:border-zinc-700 dark:text-white">
                <flux:icon.photo variant="mini" />
                Escolher da galeria
                <input type="file" accept="image/*,.heic,.heif" multiple class="sr-only" x-on:change="send($event.target.files); $event.target.value = ''" />
            </label>
        </div>

        {{-- Desktop: arrastar e soltar. --}}
        <label
            class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center transition max-sm:hidden dark:border-zinc-600"
            x-bind:class="dragging && 'border-accent! bg-accent/5'"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave.prevent="dragging = false"
            x-on:drop.prevent="dragging = false; send($event.dataTransfer.files)"
        >
            <flux:icon.cloud-arrow-up class="size-8 text-zinc-400" />
            <flux:heading>Arraste as fotos aqui ou clique para escolher</flux:heading>
            <flux:text class="text-sm">JPG, PNG ou HEIC, até {{ config('media.max_photo_size_kb') / 1024 }} MB cada</flux:text>
            <input type="file" accept="image/*,.heic,.heif" multiple class="sr-only" x-on:change="send($event.target.files); $event.target.value = ''" />
        </label>

        @if ($errors->has('uploads') || $errors->has('uploads.*'))
            <flux:error :message="$errors->first('uploads') ?: $errors->first('uploads.*')" />
        @endif
    @endcan

    @if ($this->photos->isEmpty())
        <div x-show="queue.length === 0">
            <x-empty-state icon="photo" heading="Nenhuma foto ainda">
                Envie as fotos do pátio. Elas vão aparecer aqui, prontas para virar fotos de estúdio.
            </x-empty-state>
        </div>
    @else
        <div
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
            @can('update', $vehicle) wire:sort="movePhoto" @endcan
        >
            @foreach ($this->photos as $photo)
                <div
                    wire:key="photo-{{ $photo->id }}"
                    wire:sort:item="{{ $photo->id }}"
                    class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800"
                >
                    @if ($photo->status === \App\Enums\PhotoStatus::Failed)
                        <div class="flex size-full flex-col items-center justify-center gap-2 p-3 text-center">
                            <flux:icon.exclamation-triangle class="size-6 text-red-500" />
                            <flux:text class="text-xs">{{ $photo->error_message }}</flux:text>
                        </div>
                    @elseif ($photo->isPrepared())
                        <img src="{{ $photo->thumbnailUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 starting:opacity-0" />
                    @else
                        <flux:skeleton animate="shimmer" class="size-full rounded-none" />
                    @endif

                    @if ($loop->first)
                        <flux:badge size="sm" class="absolute start-2 top-2">Capa</flux:badge>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Fotos na fila de envio: pré-visualização local com progresso. --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" x-show="queue.length > 0" x-cloak>
        <template x-for="item in queue" :key="item.id">
            <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                <img x-bind:src="item.url" alt="" class="size-full object-cover opacity-50" x-on:error="$el.remove()" />
                <div class="absolute inset-x-3 bottom-3 h-1 overflow-hidden rounded-full bg-zinc-900/20 dark:bg-white/20">
                    <div class="h-full bg-accent transition-all" x-bind:style="`width: ${item.progress}%`"></div>
                </div>
            </div>
        </template>
    </div>

    @can('update', $vehicle)
        @if ($this->photos->count() > 1)
            <flux:text class="text-sm">Arraste as fotos para mudar a ordem. A primeira é a capa do anúncio.</flux:text>
        @endif
    @endcan
</section>
