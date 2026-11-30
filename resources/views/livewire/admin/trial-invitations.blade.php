<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Convites de teste</flux:heading>
            <flux:text class="mt-1">Cada link cria uma conta no ambiente de teste, com {{ config('plans.trial_photos') }} fotos grátis.</flux:text>
        </div>

        <flux:modal.trigger name="create-invitation">
            <flux:button variant="primary" icon="plus" class="max-sm:w-full" data-test="create-invitation-button">Gerar convite</flux:button>
        </flux:modal.trigger>
    </div>

    @if ($this->invitations->isEmpty())
        <x-empty-state icon="envelope" heading="Nenhum convite ainda">
            Gere um link e envie para a concessionária testar o estúdio.
        </x-empty-state>
    @else
        <div class="flex flex-col divide-y divide-zinc-200 rounded-2xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($this->invitations as $invitation)
                <div wire:key="invitation-{{ $invitation->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <flux:heading class="truncate">{{ $invitation->note ?? 'Sem anotação' }}</flux:heading>
                        <flux:text class="text-sm">
                            @if ($invitation->company)
                                Conta criada: {{ $invitation->company->name }} · {{ $invitation->used_at?->format('d/m/Y') }}
                            @else
                                Criado em {{ $invitation->created_at?->format('d/m/Y') }} · válido até {{ $invitation->expires_at->format('d/m/Y H:i') }}
                            @endif
                        </flux:text>
                    </div>

                    <flux:badge size="sm" :color="$invitation->status()->color()">{{ $invitation->status()->label() }}</flux:badge>

                    @if ($invitation->isUsable())
                        <flux:button
                            size="sm"
                            variant="ghost"
                            wire:click="revoke({{ $invitation->id }})"
                            wire:confirm="Revogar este convite? O link deixa de funcionar."
                        >
                            Revogar
                        </flux:button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <flux:modal name="create-invitation" class="w-full md:w-[28rem]">
        <form wire:submit="create" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">Gerar convite</flux:heading>
                <flux:text class="mt-2">O link aparece uma única vez. Copie e envie para a concessionária.</flux:text>
            </div>

            <flux:input wire:model="form.note" label="Para quem é" placeholder="Ex.: Auto Cruzeiro – João" />

            <flux:select wire:model="form.days" label="Validade do link">
                <flux:select.option value="1">1 dia</flux:select.option>
                <flux:select.option value="3">3 dias</flux:select.option>
                <flux:select.option value="7">7 dias</flux:select.option>
                <flux:select.option value="15">15 dias</flux:select.option>
                <flux:select.option value="30">30 dias</flux:select.option>
            </flux:select>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Gerar link</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="invitation-link" class="w-full md:w-[32rem]">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">Convite criado</flux:heading>
                <flux:text class="mt-2">Copie o link agora: por segurança, ele não aparece de novo.</flux:text>
            </div>

            @if ($createdUrl)
                <flux:input :value="$createdUrl" readonly copyable aria-label="Link do convite" />

                <flux:button
                    variant="primary"
                    icon="chat-bubble-left-right"
                    :href="'https://wa.me/?text='.rawurlencode('Teste o EstudioCar e transforme as fotos do pátio em fotos de estúdio: '.$createdUrl)"
                    target="_blank"
                >
                    Enviar pelo WhatsApp
                </flux:button>
            @endif
        </div>
    </flux:modal>
</div>
