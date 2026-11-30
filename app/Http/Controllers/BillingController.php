<?php

namespace App\Http\Controllers;

use App\Services\BillingService;
use App\Services\PlanLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class BillingController extends Controller
{
    /**
     * Send the owner to Stripe Checkout to subscribe to the plan.
     */
    public function checkout(Request $request, string $plan, BillingService $billing): RedirectResponse
    {
        $company = $request->user()->company;
        Gate::authorize('update', $company);

        try {
            return redirect()->away($billing->checkoutUrl($company, $plan));
        } catch (InvalidArgumentException) {
            return to_route('billing.edit')->with('billing_error', $company->subscribed(PlanLimitService::SUBSCRIPTION)
                ? 'Sua empresa já tem uma assinatura. Para mudar de plano, use "Gerenciar assinatura".'
                : 'Não foi possível abrir o pagamento deste plano agora. Tente de novo em instantes.');
        }
    }

    /**
     * Send the owner to Stripe's billing portal.
     */
    public function portal(Request $request, BillingService $billing): RedirectResponse
    {
        $company = $request->user()->company;
        Gate::authorize('update', $company);

        try {
            return redirect()->away($billing->portalUrl($company));
        } catch (InvalidArgumentException) {
            return to_route('billing.edit')->with('billing_error', 'Sua empresa ainda não tem uma assinatura para gerenciar.');
        }
    }
}
