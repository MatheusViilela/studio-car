<?php

namespace App\Livewire\Settings;

use App\Models\Company;
use App\Models\User;
use App\Services\PlanLimitService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read Company $company
 * @property-read bool $isSubscribed
 */
#[Title('Assinatura')]
class Billing extends Component
{
    /** "success" when the dealer comes back from Stripe Checkout. */
    #[Url]
    public ?string $checkout = null;

    #[Computed]
    public function company(): Company
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->company;
    }

    #[Computed]
    public function isSubscribed(): bool
    {
        return $this->company->subscribed(PlanLimitService::SUBSCRIPTION);
    }

    /**
     * @return array{name: string, description: string, price_id: string|null, price_cents: int, photos_per_month: int, featured?: bool}|null
     */
    #[Computed]
    public function plan(): ?array
    {
        return app(PlanLimitService::class)->plan($this->company);
    }

    /**
     * @return array{used: int, allowance: int, unlimited: bool, onTrial: bool, paymentProblem: bool}
     */
    #[Computed]
    public function usage(): array
    {
        $limits = app(PlanLimitService::class);

        return [
            'used' => $limits->used($this->company),
            'allowance' => $limits->allowance($this->company),
            'unlimited' => $limits->isUnlimited($this->company),
            'onTrial' => $limits->isOnTrial($this->company),
            'paymentProblem' => $limits->hasPaymentProblem($this->company),
        ];
    }

    /**
     * Whether the dealer paid but Stripe's webhook has not arrived yet.
     */
    #[Computed]
    public function isActivating(): bool
    {
        return $this->checkout === 'success' && ! $this->isSubscribed;
    }

    /**
     * @return Collection<string, array{name: string, description: string, price_id: string|null, price_cents: int, photos_per_month: int, featured?: bool}>
     */
    #[Computed]
    public function plans(): Collection
    {
        return app(PlanLimitService::class)->plans();
    }

    /**
     * Polled while the subscription is being activated.
     */
    public function checkActivation(): void
    {
        unset($this->company, $this->isSubscribed, $this->isActivating, $this->plan, $this->usage);
    }
}
