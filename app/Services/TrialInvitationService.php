<?php

namespace App\Services;

use App\Models\Company;
use App\Models\TrialInvitation;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Links that let a dealership sign up to the test environment. The token is
 * shown once, when the link is created; only its hash is stored.
 */
class TrialInvitationService
{
    /**
     * @return array{invitation: TrialInvitation, url: string}
     */
    public function create(User $admin, ?string $note, int $days): array
    {
        $token = Str::random(40);

        $invitation = new TrialInvitation([
            'token_hash' => TrialInvitation::hashToken($token),
            'note' => $note,
            'expires_at' => now()->addDays($days),
        ]);
        $invitation->created_by = $admin->id;
        $invitation->save();

        return ['invitation' => $invitation, 'url' => route('invitations.show', $token)];
    }

    /**
     * The invitation of the token, when it can still be used.
     */
    public function findUsable(string $token): ?TrialInvitation
    {
        $invitation = TrialInvitation::firstWhere('token_hash', TrialInvitation::hashToken($token));

        return $invitation?->isUsable() ? $invitation : null;
    }

    /**
     * Mark the invitation as used by the new company. Call it inside the
     * transaction that creates the company: the row is locked so the same
     * link cannot create two companies.
     *
     * @throws InvalidArgumentException When the invitation can no longer be used.
     */
    public function redeem(TrialInvitation $invitation, Company $company): void
    {
        $invitation = TrialInvitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

        if (! $invitation->isUsable()) {
            throw new InvalidArgumentException('The invitation can no longer be used.');
        }

        $invitation->forceFill(['used_at' => now(), 'company_id' => $company->id])->save();
    }

    public function revoke(TrialInvitation $invitation): void
    {
        if (! $invitation->isUsable()) {
            throw new InvalidArgumentException('Only pending invitations can be revoked.');
        }

        $invitation->forceFill(['revoked_at' => now()])->save();
    }
}
