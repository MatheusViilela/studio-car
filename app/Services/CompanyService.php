<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    /**
     * Create a new company together with the user who owns it.
     *
     * @param  array{company_name: string, name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $company = Company::create([
                'name' => $data['company_name'],
            ]);

            $user = $company->users()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $user->assignRole(UserRole::Owner);
        });
    }
}
