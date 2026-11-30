<?php

namespace App\Services;

use App\Models\Company;
use InvalidArgumentException;

/**
 * Subscriptions are bought and managed on Stripe's own pages: Checkout to
 * subscribe and the billing portal to change the card, change plans or
 * cancel. Cashier keeps the local tables in sync through the webhooks.
 */
class BillingService
{
    public function __construct(private PlanLimitService $planLimitService) {}

    /**
     * The Stripe Checkout page that subscribes the company to the plan.
     *
     * @throws InvalidArgumentException When the plan does not exist or the company is already subscribed.
     */
    public function checkoutUrl(Company $company, string $plan): string
    {
        $priceId = $this->planLimitService->plans()->get($plan)['price_id'] ?? null;

        if (blank($priceId)) {
            throw new InvalidArgumentException("The plan [{$plan}] has no Stripe price.");
        }

        if ($company->subscribed(PlanLimitService::SUBSCRIPTION)) {
            throw new InvalidArgumentException('The company is already subscribed; plans are changed on the billing portal.');
        }

        return $company->newSubscription(PlanLimitService::SUBSCRIPTION, $priceId)
            ->checkout([
                'success_url' => route('billing.edit', ['checkout' => 'success']),
                'cancel_url' => route('billing.edit'),
                'locale' => 'pt-BR',
            ])
            ->asStripeCheckoutSession()
            ->url;
    }

    /**
     * Stripe's billing portal, for a company that is already a Stripe customer.
     *
     * @throws InvalidArgumentException When the company never went to Stripe.
     */
    public function portalUrl(Company $company): string
    {
        if (! $company->hasStripeId()) {
            throw new InvalidArgumentException('The company is not a Stripe customer yet.');
        }

        return $company->billingPortalUrl(route('billing.edit'));
    }
}
