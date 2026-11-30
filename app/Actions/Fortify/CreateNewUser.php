<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\CompanyService;
use App\Services\TrialInvitationService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private CompanyService $companyService,
        private TrialInvitationService $invitations,
    ) {}

    /**
     * Validate and register a new company with its owner. The sign up from a
     * test invitation link carries the invitation token.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $invitation = null;

        if (filled($input['invitation'] ?? null)) {
            $invitation = $this->invitations->findUsable($input['invitation']);

            if ($invitation === null) {
                throw ValidationException::withMessages([
                    'invitation' => 'Este convite expirou ou já foi usado. Peça um novo link.',
                ]);
            }
        }

        /** @var array{company_name: string, name: string, email: string, password: string} $validated */
        $validated = Validator::make($input, [
            'company_name' => ['required', 'string', 'max:255'],
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], attributes: [
            'company_name' => 'nome da concessionária',
        ])->validate();

        try {
            return $this->companyService->register($validated, $invitation);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'invitation' => 'Este convite expirou ou já foi usado. Peça um novo link.',
            ]);
        }
    }
}
