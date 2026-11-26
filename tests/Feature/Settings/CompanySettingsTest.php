<?php

use App\Livewire\Settings\Company;
use App\Models\Background;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(config('media.disk'));
});

test('owner can update the company name and brand color', function () {
    $owner = User::factory()->owner()->create();

    Livewire::actingAs($owner)
        ->test(Company::class)
        ->set('form.name', 'Auto Cruzeiro')
        ->set('form.brand_color', '#1E40AF')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('brand-theme-updated');

    expect($owner->company->refresh())
        ->name->toBe('Auto Cruzeiro')
        ->brand_color->toBe('#1e40af');
});

test('clearing the brand color goes back to the default accent', function () {
    $owner = User::factory()->owner()->create();
    $owner->company->update(['brand_color' => '#1e40af']);

    Livewire::actingAs($owner)
        ->test(Company::class)
        ->call('useDefaultColor')
        ->call('save')
        ->assertHasNoErrors();

    expect($owner->company->refresh()->brand_color)->toBeNull();
});

test('admin can open the company settings', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('company.edit'))
        ->assertOk();
});

test('members cannot open the company settings nor see the link', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('company.edit'))->assertForbidden();
    $this->actingAs($member)->get(route('profile.edit'))->assertDontSee(route('company.edit'));
});

test('a new logo is stored under the company prefix and replaces the old one', function () {
    $owner = User::factory()->owner()->create();
    $disk = Storage::disk(config('media.disk'));
    $disk->put('companies/old-logo.png', 'old');
    $owner->company->forceFill(['logo_path' => 'companies/old-logo.png'])->save();

    Livewire::actingAs($owner)
        ->test(Company::class)
        ->set('form.logo', UploadedFile::fake()->image('logo.png', 400, 200))
        ->call('save')
        ->assertHasNoErrors();

    $logoPath = $owner->company->refresh()->logo_path;

    expect($logoPath)->toStartWith("companies/{$owner->company_id}/branding/logo-");
    $disk->assertExists($logoPath);
    $disk->assertMissing('companies/old-logo.png');
});

test('logo must be a transparent-friendly image', function () {
    Livewire::actingAs(User::factory()->owner()->create())
        ->test(Company::class)
        ->set('form.logo', UploadedFile::fake()->image('logo.jpg', 400, 200))
        ->call('save')
        ->assertHasErrors(['form.logo' => 'Envie o logo em PNG ou WEBP, de preferência com fundo transparente.']);
});

test('brand color must be a hex color', function () {
    Livewire::actingAs(User::factory()->owner()->create())
        ->test(Company::class)
        ->set('form.brand_color', 'azul')
        ->call('save')
        ->assertHasErrors(['form.brand_color' => 'Informe a cor no formato hexadecimal, como #1E40AF.']);
});

test('brand colors too light for buttons are rejected', function () {
    Livewire::actingAs(User::factory()->owner()->create())
        ->test(Company::class)
        ->set('form.brand_color', '#fafafa')
        ->call('save')
        ->assertHasErrors(['form.brand_color' => 'Essa cor é clara demais e os botões sumiriam no fundo branco. Escolha um tom mais forte.']);
});

test('pages use the company brand color', function () {
    $user = User::factory()->create();
    $user->company->update(['brand_color' => '#1e40af']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSee(':root{--color-accent:#1e40af;', escape: false);
});

test('pages keep the default accent when the company has no brand color', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertSee('<style id="brand-theme"></style>', escape: false);
});

test('the store default scene comes preselected and can be changed', function () {
    $owner = User::factory()->owner()->create();
    $first = Background::factory()->create(['position' => 0]);
    $dark = Background::factory()->create(['position' => 1]);

    Livewire::actingAs($owner)
        ->test(Company::class)
        ->assertSet('form.default_background_id', $first->id)
        ->set('form.default_background_id', $dark->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($owner->company->refresh()->default_background_id)->toBe($dark->id);
});

test('a scene of another company cannot be the store default', function () {
    $owner = User::factory()->owner()->create();
    $foreign = Background::factory()->forCompany()->create();

    Livewire::actingAs($owner)
        ->test(Company::class)
        ->set('form.default_background_id', $foreign->id)
        ->call('save')
        ->assertHasErrors(['form.default_background_id' => 'exists']);

    expect($owner->company->refresh()->default_background_id)->toBeNull();
});
