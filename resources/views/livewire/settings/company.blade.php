<section class="w-full">
    <x-settings.heading />

    <flux:heading level="2" class="sr-only">Empresa</flux:heading>

    <x-settings.layout heading="Empresa" subheading="Nome, logo e cor da sua concessionária">
        <form wire:submit="save" class="my-6 flex w-full flex-col gap-8">
            <flux:input wire:model="form.name" label="Nome da concessionária" required autocomplete="organization" />

            <div class="flex flex-col gap-3">
                <div>
                    <flux:heading>Logo</flux:heading>
                    <flux:text>Aplicado nas fotos processadas. Use PNG com fundo transparente.</flux:text>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-zinc-200 bg-[repeating-conic-gradient(var(--color-zinc-100)_0_25%,transparent_0_50%)] bg-[length:16px_16px] dark:border-zinc-700 dark:bg-[repeating-conic-gradient(var(--color-zinc-700)_0_25%,transparent_0_50%)]">
                        @if ($this->logoUrl)
                            <img src="{{ $this->logoUrl }}" alt="Logo da concessionária" class="max-h-full max-w-full object-contain p-2" />
                        @else
                            <flux:icon.photo class="size-6 text-zinc-400" />
                        @endif
                    </div>

                    <flux:file-upload wire:model="form.logo" class="flex-1">
                        <flux:file-upload.dropzone heading="Enviar logo" text="PNG ou WEBP, até 2 MB" inline />
                    </flux:file-upload>
                </div>

                <flux:error name="form.logo" />
            </div>

            <div class="flex flex-col gap-3">
                <div>
                    <flux:heading>Cor da marca</flux:heading>
                    <flux:text>Usada nos botões e destaques do sistema para toda a equipe. Ajustamos o tom no modo escuro para manter a leitura.</flux:text>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <flux:color-picker wire:model.live="form.brand_color" placeholder="Cor padrão" class="w-48" />
                    @if ($form->brand_color !== '')
                        <flux:button wire:click="useDefaultColor" variant="ghost" size="sm">Voltar à cor padrão</flux:button>
                    @endif
                </div>

                <flux:error name="form.brand_color" />

                @if ($this->preview)
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (['light' => ['Claro', 'bg-white border-zinc-200'], 'dark' => ['Escuro', 'bg-[#262626] border-zinc-700']] as $mode => [$label, $classes])
                            <div
                                class="flex flex-col gap-3 rounded-xl border p-4 {{ $classes }}"
                                style="--color-accent: {{ $this->preview[$mode]['accent'] }}; --color-accent-content: {{ $this->preview[$mode]['content'] }}; --color-accent-foreground: {{ $this->preview[$mode]['foreground'] }};"
                            >
                                <span class="text-xs {{ $mode === 'dark' ? 'text-zinc-400' : 'text-zinc-500' }}">{{ $label }}</span>
                                <span class="self-start rounded-lg bg-accent px-3 py-1.5 text-sm font-medium text-accent-foreground">Cadastrar veículo</span>
                                <span class="text-sm font-medium text-accent-content">Ver fotos</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($this->backgrounds->isNotEmpty())
                <div class="flex flex-col gap-3">
                    <div>
                        <flux:heading>Cenário padrão</flux:heading>
                        <flux:text>Já vem marcado ao processar as fotos. Dá para trocar em cada veículo.</flux:text>
                    </div>

                    <flux:radio.group wire:model="form.default_background_id" variant="cards" :indicator="false" class="grid! grid-cols-3 gap-3">
                        @foreach ($this->backgrounds as $background)
                            <flux:radio :value="$background->id" wire:key="background-{{ $background->id }}" class="flex-col! items-stretch! gap-2! p-2!">
                                <img src="{{ $background->thumbnailUrl() }}" alt="" class="aspect-4/3 w-full rounded-md object-cover" loading="lazy" />
                                <span class="flex items-center justify-between gap-1 px-0.5 text-xs font-medium text-zinc-700 dark:text-zinc-200">
                                    <span class="truncate">{{ $background->name }}</span>
                                    <flux:radio.indicator />
                                </span>
                            </flux:radio>
                        @endforeach
                    </flux:radio.group>

                    <flux:error name="form.default_background_id" />
                </div>
            @endif

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" data-test="save-company-button">Salvar</flux:button>
            </div>
        </form>
    </x-settings.layout>
</section>
