<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Background;
use App\Models\Company;
use App\Models\TrialInvitation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CompanyService
{
    public function __construct(private TrialInvitationService $invitations) {}

    /**
     * Create a new company together with the user who owns it. A company
     * that comes from a test invitation gets the test photos; any other must
     * subscribe before processing.
     *
     * @param  array{company_name: string, name: string, email: string, password: string}  $data
     *
     * @throws InvalidArgumentException When the invitation can no longer be used.
     */
    public function register(array $data, ?TrialInvitation $invitation = null): User
    {
        return DB::transaction(function () use ($data, $invitation): User {
            $company = Company::create([
                'name' => $data['company_name'],
            ]);

            if ($invitation !== null) {
                $this->invitations->redeem($invitation, $company);
                $company->forceFill(['trial_photos' => config('plans.trial_photos')])->save();
            }

            $user = $company->users()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $user->assignRole(UserRole::Owner);
        });
    }

    /**
     * Update the company's name, brand color and default scene, and replace its
     * logo when a new one is given.
     *
     * @param  array{name: string, brand_color: string|null, default_background_id: int|null}  $data
     */
    public function updateBranding(Company $company, array $data, ?UploadedFile $logo = null): Company
    {
        if ($data['default_background_id'] !== null
            && ! Background::availableTo($company)->whereKey($data['default_background_id'])->exists()) {
            throw new InvalidArgumentException('The scene is not available to this company.');
        }

        $previousLogo = $company->logo_path;

        $company->fill($data);

        if ($logo !== null) {
            $path = $logo->storeAs(
                "companies/{$company->id}/branding",
                'logo-'.Str::uuid().'.'.strtolower($logo->getClientOriginalExtension()),
                config('media.disk'),
            );

            if ($path === false) {
                throw new RuntimeException('The company logo could not be stored.');
            }

            $company->logo_path = $path;
        }

        $company->save();

        if ($logo !== null && $previousLogo !== null) {
            Storage::disk(config('media.disk'))->delete($previousLogo);
        }

        return $company;
    }
}
