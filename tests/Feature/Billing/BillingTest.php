<?php

use App\Livewire\Billing\PlanStatus;
use App\Livewire\Settings\Billing;
use App\Models\Company;
use App\Models\PhotoProcessing;
use App\Models\User;
use Livewire\Livewire;

test('a company without a plan sees the plans to subscribe', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('billing.edit'))
        ->assertOk()
        ->assertSee('Nenhum plano')
        ->assertSee('data-test="subscribe-profissional"', false)
        ->assertSee(route('billing.checkout', 'profissional'));
});

test('members see the plans but cannot subscribe', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('billing.edit'))
        ->assertOk()
        ->assertDontSee('data-test="subscribe-profissional"', false)
        ->assertSee('Só o responsável pela conta pode assinar.');

    $this->actingAs($member)->post(route('billing.checkout', 'profissional'))->assertForbidden();
    $this->actingAs($member)->get(route('billing.portal'))->assertForbidden();
});

test('a subscribed company sees its plan and the photos used this month', function () {
    $owner = User::factory()->owner()->for(Company::factory()->subscribed('profissional'))->create();
    PhotoProcessing::factory()->for($owner->company)->count(12)->create();

    Livewire::actingAs($owner)
        ->test(Billing::class)
        ->assertSee('Profissional')
        ->assertSee('12 de 400')
        ->assertDontSee('Escolha um plano');
});

test('the dealer is told the subscription is being activated after paying', function () {
    $owner = User::factory()->owner()->create();

    Livewire::actingAs($owner)
        ->withQueryParams(['checkout' => 'success'])
        ->test(Billing::class)
        ->assertSee('Estamos ativando sua assinatura');
});

test('an unknown plan is not sent to stripe', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post(route('billing.checkout', 'gold'))->assertRedirect(route('billing.edit'))->assertSessionHas('billing_error');
});

test('a company that never went to stripe has no billing portal', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('billing.portal'))->assertRedirect(route('billing.edit'));
});

test('the bar shows the test photos left, then that the test is over', function () {
    $user = User::factory()->for(Company::factory()->onTrial(3))->create();
    PhotoProcessing::factory()->for($user->company)->count(2)->create();

    Livewire::actingAs($user)->test(PlanStatus::class)
        ->assertSee('Você ainda pode processar 1 de 3 fotos.');

    PhotoProcessing::factory()->for($user->company)->create();

    Livewire::actingAs($user)->test(PlanStatus::class)
        ->assertSee('Seu teste terminou.');
});

test('the bar is hidden for subscribed companies', function () {
    $user = User::factory()->for(Company::factory()->subscribed())->create();

    Livewire::actingAs($user)->test(PlanStatus::class)
        ->assertDontSee('data-test="plan-status"', false);
});

test('a test company sees the plans and is told the test photos left are not carried over', function () {
    $owner = User::factory()->owner()->for(Company::factory()->onTrial(3))->create();

    $this->actingAs($owner)->get(route('billing.edit'))
        ->assertSee('data-test="subscribe-essencial"', false)
        ->assertSee('as fotos de teste restantes não são somadas a ele');
});

test('the dealer is told when the payment page cannot be opened', function () {
    config(['plans.plans.essencial.price_id' => null]);
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->post(route('billing.checkout', 'essencial'))
        ->assertRedirect(route('billing.edit'))
        ->assertSessionHas('billing_error', 'Não foi possível abrir o pagamento deste plano agora. Tente de novo em instantes.');
});
