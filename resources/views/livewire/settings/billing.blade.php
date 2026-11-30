<section class="w-full">
    <x-settings.heading />

    <flux:heading level="2" class="sr-only">Assinatura</flux:heading>

    <x-settings.layout heading="Assinatura" subheading="Seu plano e as fotos usadas" wide>
        <div class="my-6 flex w-full flex-col gap-8" @if ($this->isActivating) wire:poll.3s="checkActivation" @endif>
            @if ($this->isActivating)
                <flux:callout icon="arrow-path" color="blue">
                    <flux:callout.heading>Pagamento recebido</flux:callout.heading>
                    <flux:callout.text>Estamos ativando sua assinatura. Isso leva alguns segundos.</flux:callout.text>
                </flux:callout>
            @elseif ($checkout === 'success' && $this->isSubscribed)
                <flux:callout icon="check-circle" color="green">
                    <flux:callout.heading>Assinatura ativa</flux:callout.heading>
                    <flux:callout.text>Tudo pronto. Pode levar as fotos ao estúdio.</flux:callout.text>
                </flux:callout>
            @endif

            @if (session('billing_error'))
                <flux:callout icon="exclamation-triangle" color="red">
                    <flux:callout.text>{{ session('billing_error') }}</flux:callout.text>
                </flux:callout>
            @endif

            @if ($this->usage['paymentProblem'])
                <flux:callout icon="exclamation-triangle" color="amber">
                    <flux:callout.heading>Pagamento não aprovado</flux:callout.heading>
                    <flux:callout.text>Atualize a forma de pagamento para continuar processando fotos.</flux:callout.text>
                </flux:callout>
            @endif

            <div class="flex flex-col gap-4 rounded-2xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:text class="text-sm">Plano atual</flux:text>
                        <flux:heading size="lg">
                            @if ($this->usage['unlimited'])
                                Sem limite (administração)
                            @elseif ($this->plan)
                                {{ $this->plan['name'] }}
                            @elseif ($this->usage['onTrial'])
                                Ambiente de teste
                            @else
                                Nenhum plano
                            @endif
                        </flux:heading>
                    </div>

                    @if ($this->company->hasStripeId())
                        @can('update', $this->company)
                            <flux:button :href="route('billing.portal')" icon="arrow-top-right-on-square" size="sm">Gerenciar assinatura</flux:button>
                        @endcan
                    @endif
                </div>

                @unless ($this->usage['unlimited'])
                    @if ($this->usage['allowance'] > 0)
                        <div class="flex flex-col gap-2">
                            <div class="flex justify-between text-sm">
                                <flux:text>{{ $this->isSubscribed ? 'Fotos neste mês' : 'Fotos do teste' }}</flux:text>
                                <flux:text class="tabular-nums">{{ min($this->usage['used'], $this->usage['allowance']) }} de {{ $this->usage['allowance'] }}</flux:text>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-accent" style="width: {{ min(100, round($this->usage['used'] / $this->usage['allowance'] * 100)) }}%"></div>
                            </div>
                        </div>
                    @endif
                @endunless
            </div>

            @if (! $this->isSubscribed && ! $this->usage['unlimited'])
                <div class="flex flex-col gap-4">
                    <div>
                        <flux:heading>Escolha um plano</flux:heading>
                        @if ($this->usage['onTrial'])
                            <flux:text class="mt-1 text-sm">Você pode assinar antes de usar todas as fotos do teste. O plano começa a valer na hora e as fotos de teste restantes não são somadas a ele.</flux:text>
                        @endif
                    </div>
                    <x-billing.plan-cards :plans="$this->plans" :can-subscribe="auth()->user()->can('update', $this->company)" />
                </div>
            @endif
        </div>
    </x-settings.layout>
</section>
