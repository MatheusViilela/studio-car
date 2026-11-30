<?php

use App\Livewire\Admin\TrialInvitations;
use App\Models\TrialInvitation;
use App\Models\User;
use Livewire\Livewire;

test('only platform admins open the invitations page', function () {
    $this->actingAs(User::factory()->owner()->create())->get(route('admin.invitations'))->assertForbidden();
    $this->actingAs(User::factory()->platformAdmin()->create())->get(route('admin.invitations'))->assertOk();
});

test('guests are sent to the login page', function () {
    $this->get(route('admin.invitations'))->assertRedirect(route('login'));
});

test('an admin creates an invitation link that is shown once and expires', function () {
    $admin = User::factory()->platformAdmin()->create();

    $component = Livewire::actingAs($admin)
        ->test(TrialInvitations::class)
        ->set('form.note', 'Auto Cruzeiro')
        ->set('form.days', 3)
        ->call('create')
        ->assertHasNoErrors();

    $invitation = TrialInvitation::sole();
    $url = $component->get('createdUrl');
    $token = basename($url);

    expect($url)->toBe(route('invitations.show', $token))
        ->and($invitation->token_hash)->toBe(TrialInvitation::hashToken($token))
        ->and($invitation->note)->toBe('Auto Cruzeiro')
        ->and($invitation->created_by)->toBe($admin->id)
        ->and($invitation->expires_at->isSameDay(now()->addDays(3)))->toBeTrue();
});

test('an admin revokes a pending invitation', function () {
    $invitation = TrialInvitation::factory()->create();

    Livewire::actingAs(User::factory()->platformAdmin()->create())
        ->test(TrialInvitations::class)
        ->call('revoke', $invitation->id);

    expect($invitation->refresh()->revoked_at)->not->toBeNull();
});

test('users who are not platform admins cannot create invitations', function () {
    Livewire::actingAs(User::factory()->owner()->create())
        ->test(TrialInvitations::class)
        ->assertForbidden();

    expect(TrialInvitation::count())->toBe(0);
});
