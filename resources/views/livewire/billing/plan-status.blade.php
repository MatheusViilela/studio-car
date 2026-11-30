<div
    x-data
    x-on:open-plans.window="$flux.modal('choose-plan').show()"
    x-on:trial-finished.window="setTimeout(() => $flux.modal('choose-plan').show(), 4000)"
>
    @if ($this->state)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-2.5 dark:border-zinc-700 dark:bg-zinc-900" data-test="plan-status">
            <div class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                @if ($this->state === 'trial')
                    <flux:icon.sparkles variant="mini" class="text-accent-content" />
                    <span>
                        <span class="font-medium text-zinc-900 dark:text-white">Ambiente de teste.</span>
                        Você ainda pode processar {{ $this->remaining }} de {{ $this->company->trial_photos }} fotos.
                    </span>
                @elseif ($this->state === 'trial-finished')
                    <flux:icon.check-badge variant="mini" class="text-accent-content" />
                    <span><span class="font-medium text-zinc-900 dark:text-white">Seu teste terminou.</span> Assine para continuar criando fotos de estúdio.</span>
                @elseif ($this->state === 'payment-problem')
                    <flux:icon.exclamation-triangle variant="mini" class="text-amber-500" />
                    <span><span class="font-medium text-zinc-900 dark:text-white">Pagamento não aprovado.</span> Atualize o cartão para continuar processando.</span>
                @else
                    <flux:icon.credit-card variant="mini" class="text-zinc-400" />
                    <span>Assine um plano para levar as fotos ao estúdio.</span>
                @endif
            </div>

            @if ($this->state === 'payment-problem')
                @can('update', $this->company)
                    <flux:button size="xs" variant="primary" :href="route('billing.portal')">Atualizar pagamento</flux:button>
                @endcan
            @else
                <flux:modal.trigger name="choose-plan">
                    <flux:button size="xs" :variant="$this->state === 'trial' ? 'ghost' : 'primary'">Ver planos</flux:button>
                </flux:modal.trigger>
            @endif
        </div>
    @endif

    <flux:modal name="choose-plan" class="w-full md:max-w-4xl">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">
                    @if ($this->state === 'trial-finished')
                        Gostou do resultado? Continue com um plano
                    @else
                        Escolha seu plano
                    @endif
                </flux:heading>
                <flux:text class="mt-2">
                    Assinatura mensal no cartão, pelo Stripe. Cancele quando quiser.
                    @if ($this->state === 'trial')
                        O plano começa a valer na hora e as fotos de teste restantes não são somadas a ele.
                    @endif
                </flux:text>
            </div>

            @if ($this->company->subscribed(\App\Services\PlanLimitService::SUBSCRIPTION))
                <flux:text>Você usou as fotos do seu plano neste mês. Mude para um plano maior no portal de assinatura.</flux:text>
                @can('update', $this->company)
                    <flux:button variant="primary" :href="route('billing.portal')" class="self-start">Mudar de plano</flux:button>
                @endcan
            @else
                <x-billing.plan-cards :plans="$this->plans" :can-subscribe="auth()->user()->can('update', $this->company)" />
            @endif
        </div>
    </flux:modal>
</div>
