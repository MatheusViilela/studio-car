<?php

use App\Models\Background;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyService;
use Illuminate\Database\QueryException;

test('company is not kept when its owner cannot be created', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    expect(fn () => app(CompanyService::class)->register([
        'company_name' => 'Auto Cruzeiro',
        'name' => 'John Doe',
        'email' => 'taken@example.com',
        'password' => 'password',
    ]))->toThrow(QueryException::class);

    $this->assertDatabaseMissing('companies', ['name' => 'Auto Cruzeiro']);
});

test('a scene of another company is refused as the store default', function () {
    $company = Company::factory()->create();
    $foreign = Background::factory()->forCompany()->create();

    expect(fn () => app(CompanyService::class)->updateBranding($company, [
        'name' => $company->name,
        'brand_color' => null,
        'default_background_id' => $foreign->id,
    ]))->toThrow(InvalidArgumentException::class);

    expect($company->refresh()->default_background_id)->toBeNull();
});
