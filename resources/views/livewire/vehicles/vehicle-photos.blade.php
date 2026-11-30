<section
    class="flex flex-col gap-4"
    x-data="photoUploader('uploads')"
    x-on:photos-stored.window="stored += $event.detail.count"
    @if ($this->isPreparing || $this->isProcessing) wire:poll.3s="checkProgress" @endif
>
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <div class="flex items-baseline gap-3">
            <flux:heading size="lg">Fotos</flux:heading>
            @if ($this->photos->isNotEmpty())
                <flux:text class="text-sm tabular-nums">{{ $this->photos->count() }} de {{ config('media.max_photos_per_vehicle') }}</flux:text>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 max-sm:w-full">
            @if (! $this->isProcessing && $this->processedCount > 0)
                <flux:button
                    :href="route('vehicles.photos.download', $vehicle)"
                    icon="arrow-down-tray"
                    class="max-sm:flex-1"
                    data-test="download-photos-button"
                >
                    {{ $this->processedCount === 1 ? 'Baixar foto' : 'Baixar fotos' }}
                </flux:button>
            @endif

            @can('update', $vehicle)
                @if ($this->isProcessing)
                    <flux:text class="flex items-center gap-2 text-sm">
                        <flux:icon.loading variant="mini" />
                        Levando as fotos para o estúdio…
                    </flux:text>
                @elseif ($this->processableCount > 0 && $this->backgrounds->isNotEmpty())
                    <flux:modal.trigger name="process-photos">
                        <flux:button variant="primary" icon="sparkles" class="max-sm:flex-1" data-tour="process-photos">
                            {{ $this->processedCount > 0 ? 'Processar novamente' : 'Processar fotos' }}
                        </flux:button>
                    </flux:modal.trigger>
                @endif
            @endcan
        </div>
    </div>

    @can('update', $vehicle)
        <x-vehicles.photo-tips :open="$this->photos->isEmpty()" />

        {{-- Celular: câmera ou galeria. --}}
        <div class="grid grid-cols-2 gap-3 sm:hidden" data-tour="photo-upload">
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
            data-tour="photo-upload"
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
            data-tour="photo-grid"
            @can('update', $vehicle)
                wire:sort="movePhoto"
                {{-- No toque, arrastar só depois de segurar: um toque simples abre a foto e a rolagem não move as fotos. --}}
                wire:sort:config="{ delay: 300, delayOnTouchOnly: true, touchStartThreshold: 5 }"
            @endcan
        >
            @foreach ($this->photos as $photo)
                <div
                    wire:key="photo-{{ $photo->id }}"
                    wire:sort:item="{{ $photo->id }}"
                    class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800"
                >
                    @if ($photo->status === \App\Enums\PhotoStatus::Failed && ! $photo->isPrepared())
                        <div class="flex size-full flex-col items-center justify-center gap-2 p-3 text-center">
                            <flux:icon.exclamation-triangle class="size-6 text-red-500" />
                            <flux:text class="text-xs">{{ $photo->error_message }}</flux:text>
                        </div>
                    @elseif ($photo->status === \App\Enums\PhotoStatus::Failed)
                        <img src="{{ $photo->thumbnailUrl() }}" alt="" loading="lazy" class="size-full object-cover opacity-40" />
                        <div class="absolute inset-x-0 bottom-0 flex items-start gap-1.5 bg-white/90 p-2 dark:bg-zinc-900/90">
                            <flux:icon.exclamation-triangle variant="micro" class="mt-0.5 shrink-0 text-red-500" />
                            <span class="text-xs text-zinc-700 dark:text-zinc-200">{{ $photo->error_message }}</span>
                        </div>
                    @elseif ($photo->status === \App\Enums\PhotoStatus::Processing)
                        <img src="{{ $photo->thumbnailUrl() }}" alt="" class="size-full object-cover opacity-60 blur-[2px]" />
                        <flux:skeleton animate="shimmer" class="absolute inset-0 size-full rounded-none bg-transparent!" />
                    @elseif ($photo->isProcessed())
                        <button
                            type="button"
                            wire:click="showPhoto({{ $photo->id }})"
                            data-tour="processed-photo"
                            class="block size-full cursor-zoom-in focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-inset"
                            aria-label="Ver antes e depois"
                        >
                            <img src="{{ $photo->processedThumbnailUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-700 starting:opacity-0 starting:scale-[1.02]" />
                            <span class="absolute end-2 bottom-2 flex items-center gap-1 rounded-full bg-black/55 px-2 py-1 text-xs font-medium text-white opacity-0 backdrop-blur transition group-hover:opacity-100 max-sm:opacity-100">
                                <flux:icon.arrows-right-left variant="micro" />
                                <span class="max-sm:sr-only">Antes e depois</span>
                            </span>
                        </button>
                    @elseif ($photo->isPrepared())
                        <img src="{{ $photo->thumbnailUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 starting:opacity-0" />
                    @else
                        <flux:skeleton animate="shimmer" class="size-full rounded-none" />
                    @endif

                    @if ($loop->first)
                        <flux:badge size="sm" class="absolute start-2 top-2">Capa</flux:badge>
                    @endif

                    @if ($photo->isInterior())
                        <flux:badge size="sm" icon="eye" class="pointer-events-none absolute start-2 bottom-2">Interior</flux:badge>
                    @endif

                    @can('update', $vehicle)
                        @if ($photo->isPrepared() && ! $this->isProcessing)
                            <div wire:sort:ignore class="absolute end-2 top-2 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100 max-sm:opacity-100">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button size="xs" icon="ellipsis-horizontal" class="bg-white/90! backdrop-blur dark:bg-zinc-900/90!" aria-label="Opções da foto" />

                                    <flux:menu>
                                        @if ($photo->isProcessed())
                                            <flux:menu.item icon="arrow-down-tray" :href="route('vehicles.photos.download-one', [$vehicle, $photo])">
                                                Baixar foto de estúdio
                                            </flux:menu.item>
                                            <flux:menu.separator />
                                        @endif
                                        <flux:menu.item
                                            :icon="$photo->isInterior() ? null : 'check'"
                                            wire:click="changePhotoKind({{ $photo->id }}, 'exterior')"
                                        >
                                            Foto externa (vai para o estúdio)
                                        </flux:menu.item>
                                        <flux:menu.item
                                            :icon="$photo->isInterior() ? 'check' : null"
                                            wire:click="changePhotoKind({{ $photo->id }}, 'interior')"
                                        >
                                            Foto do interior (só luz e cor)
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        @endif
                    @endcan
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

    <flux:modal name="photo-viewer" class="m-auto! w-[calc(100%-1.5rem)]! max-w-5xl overflow-hidden p-0! md:p-0!">
        @if ($this->viewingPhoto?->isProcessed())
            <div class="flex flex-col">
                <div class="flex flex-wrap items-end justify-between gap-3 px-5 pt-5 pb-4 pe-12">
                    <div>
                        <flux:heading size="lg">Antes e depois</flux:heading>
                        <flux:text class="mt-1 text-sm">Arraste a divisória para comparar com a foto original.</flux:text>
                    </div>
                    <flux:button
                        size="sm"
                        icon="arrow-down-tray"
                        :href="route('vehicles.photos.download-one', [$vehicle, $this->viewingPhoto])"
                    >
                        Baixar
                    </flux:button>
                </div>

                <x-before-after
                    wire:key="before-after-{{ $this->viewingPhoto->id }}-{{ $this->viewingPhoto->processed_at?->timestamp }}"
                    :before="$this->viewingPhoto->originalUrl()"
                    :after="$this->viewingPhoto->processedUrl()"
                    :placement="$this->viewingPhoto->beforePlacement()"
                    class="rounded-b-xl"
                />
            </div>
        @endif
    </flux:modal>

    @can('update', $vehicle)
        <flux:modal name="process-photos" class="w-full md:w-[34rem]">
            <div class="flex flex-col gap-6">
                <div>
                    <flux:heading size="lg">Processar fotos</flux:heading>
                    <flux:text class="mt-2">
                        {{ $this->processableCount === 1 ? 'A foto vai' : $this->processableCount.' fotos vão' }} para o estúdio escolhido. O carro continua exatamente como na foto original.
                    </flux:text>
                </div>

                <x-backgrounds.picker :backgrounds="$this->backgrounds" wire:model="backgroundId" />
                <flux:error name="backgroundId" />

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancelar</flux:button>
                    </flux:modal.close>
                    <flux:button variant="primary" icon="sparkles" wire:click="process" data-test="process-photos-button">Processar</flux:button>
                </div>
            </div>
        </flux:modal>

        @if ($this->photos->count() > 1)
            <flux:text class="text-sm">Arraste as fotos para mudar a ordem (no celular, segure a foto antes de arrastar). A primeira é a capa do anúncio. Fotos do interior: marque no menu de cada foto.</flux:text>
        @endif
    @endcan
</section>
