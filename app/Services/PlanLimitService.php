<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PhotoProcessing;
use App\Models\VehiclePhoto;
use Illuminate\Support\Collection;

/**
 * How many photos a company may still send to the studio:
 * - with an active subscription, the photos of its plan in the current month;
 * - invited to the test environment, its test photos in total, without a
 *   deadline; it may subscribe at any time, and the test photos left are lost;
 * - otherwise none: it must subscribe first.
 * The company of a platform admin has no limit. Every photo sent to the
 * studio counts, also when it is processed again.
 */
class PlanLimitService
{
    public const SUBSCRIPTION = 'default';

    /**
     * Every plan of config/plans.php, keyed by its slug.
     *
     * @return Collection<string, array{name: string, description: string, price_id: string|null, price_cents: int, photos_per_month: int, featured?: bool}>
     */
    public function plans(): Collection
    {
        return collect(config()->array('plans.plans'));
    }

    /**
     * The plan of the active subscription, or null without one.
     *
     * @return array{name: string, description: string, price_id: string|null, price_cents: int, photos_per_month: int, featured?: bool}|null
     */
    public function plan(Company $company): ?array
    {
        if (! $company->subscribed(self::SUBSCRIPTION)) {
            return null;
        }

        $price = $company->subscription(self::SUBSCRIPTION)?->stripe_price;

        return $this->plans()->first(fn (array $plan): bool => $price !== null && $plan['price_id'] === $price);
    }

    public function isUnlimited(Company $company): bool
    {
        return $company->users()->where('is_platform_admin', true)->exists();
    }

    /**
     * Invited to the test environment and not subscribed yet.
     */
    public function isOnTrial(Company $company): bool
    {
        return $company->trial_photos > 0
            && ! $company->subscribed(self::SUBSCRIPTION)
            && ! $this->isUnlimited($company);
    }

    /**
     * Used every test photo and not subscribed yet.
     */
    public function hasFinishedTrial(Company $company): bool
    {
        return $this->isOnTrial($company) && $this->remaining($company) === 0;
    }

    /**
     * Whether a subscription exists but its last payment failed.
     */
    public function hasPaymentProblem(Company $company): bool
    {
        return $company->hasIncompletePayment(self::SUBSCRIPTION)
            || $company->subscription(self::SUBSCRIPTION)?->pastDue() === true;
    }

    /**
     * The photo allowance of the current period: the plan's monthly photos,
     * the test photos, or zero.
     */
    public function allowance(Company $company): int
    {
        if ($company->subscribed(self::SUBSCRIPTION)) {
            return $this->plan($company)['photos_per_month'] ?? 0;
        }

        return $company->trial_photos;
    }

    /**
     * Photos sent to the studio in the current period: with a subscription,
     * this month since it started (the test photos never count against the
     * plan, and the ones left are not carried over); without one, ever.
     */
    public function used(Company $company): int
    {
        $subscription = $company->subscribed(self::SUBSCRIPTION) ? $company->subscription(self::SUBSCRIPTION) : null;

        return PhotoProcessing::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when(
                $subscription !== null,
                fn ($query) => $query->where('created_at', '>=', max(now()->startOfMonth(), $subscription->created_at ?? now()->startOfMonth())),
            )
            ->count();
    }

    /**
     * Photos the company may still send to the studio, or null without limit.
     */
    public function remaining(Company $company): ?int
    {
        if ($this->isUnlimited($company)) {
            return null;
        }

        return max(0, $this->allowance($company) - $this->used($company));
    }

    public function canProcess(Company $company, int $photoCount): bool
    {
        $remaining = $this->remaining($company);

        return $remaining === null || $photoCount <= $remaining;
    }

    /**
     * Why the photos cannot go to the studio, in words for the dealer.
     */
    public function refusalMessage(Company $company, int $photoCount): string
    {
        $remaining = (int) $this->remaining($company);

        if ($company->subscribed(self::SUBSCRIPTION)) {
            return $remaining === 0
                ? 'Você usou todas as fotos do seu plano neste mês. Mude de plano para continuar.'
                : "Seu plano ainda tem {$remaining} fotos neste mês, e este veículo tem {$photoCount}.";
        }

        if ($this->hasPaymentProblem($company)) {
            return 'O último pagamento da assinatura não foi aprovado. Atualize a forma de pagamento para continuar.';
        }

        if ($company->trial_photos > 0) {
            return $remaining === 0
                ? 'Seu teste terminou. Assine um plano para continuar criando fotos de estúdio.'
                : "No teste você ainda pode processar {$remaining} ".($remaining === 1 ? 'foto' : 'fotos').", e este veículo tem {$photoCount}.";
        }

        return 'Assine um plano para levar as fotos ao estúdio.';
    }

    /**
     * Photos a test company may still upload: the test allowance minus every
     * photo it already has, so it never uploads more than it can process.
     * Null when the company is not on trial.
     */
    public function trialUploadsLeft(Company $company): ?int
    {
        if (! $this->isOnTrial($company)) {
            return null;
        }

        $photos = VehiclePhoto::withoutGlobalScopes()->where('company_id', $company->id)->count();

        return max(0, $company->trial_photos - $photos);
    }

    /**
     * Count the photos sent to the studio.
     *
     * @param  iterable<VehiclePhoto>  $photos
     */
    public function record(Company $company, iterable $photos): void
    {
        foreach ($photos as $photo) {
            PhotoProcessing::create([
                'company_id' => $company->id,
                'vehicle_photo_id' => $photo->id,
            ]);
        }
    }
}
