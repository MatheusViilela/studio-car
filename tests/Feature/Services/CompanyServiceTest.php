<?php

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
