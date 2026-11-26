<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\CompanyService;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private CompanyService $companyService) {}

    /**
     * Validate and register a new company with its owner.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        /** @var array{company_name: string, name: string, email: string, password: string} $validated */
        $validated = Validator::make($input, [
            'company_name' => ['required', 'string', 'max:255'],
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], attributes: [
            'company_name' => 'nome da concessionária',
        ])->validate();

        return $this->companyService->register($validated);
    }
}
