<?php

namespace App\Livewire\Admin;

use App\Livewire\Forms\TrialInvitationForm;
use App\Models\TrialInvitation;
use App\Models\User;
use App\Services\TrialInvitationService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read Collection<int, TrialInvitation> $invitations
 */
#[Title('Convites de teste')]
class TrialInvitations extends Component
{
    public TrialInvitationForm $form;

    /** The link just created; the token is never shown again. */
    public ?string $createdUrl = null;

    public function mount(): void
    {
        Gate::authorize('access-platform-admin');

        $this->form->days = config('plans.invitation_days');
    }

    /**
     * @return Collection<int, TrialInvitation>
     */
    #[Computed]
    public function invitations(): Collection
    {
        return TrialInvitation::with('company')->latest()->limit(100)->get();
    }

    public function create(TrialInvitationService $invitations): void
    {
        Gate::authorize('access-platform-admin');

        /** @var User $admin */
        $admin = Auth::user();
        ['note' => $note, 'days' => $days] = $this->form->toData();

        $this->createdUrl = $invitations->create($admin, $note, $days)['url'];

        $this->form->reset('note');
        unset($this->invitations);

        Flux::modal('create-invitation')->close();
        Flux::modal('invitation-link')->show();
    }

    public function revoke(TrialInvitationService $invitations, int $invitationId): void
    {
        Gate::authorize('access-platform-admin');

        try {
            $invitations->revoke(TrialInvitation::findOrFail($invitationId));
        } catch (InvalidArgumentException) {
            Flux::toast(variant: 'danger', text: 'Só convites aguardando cadastro podem ser revogados.');

            return;
        }

        unset($this->invitations);

        Flux::toast(text: 'Convite revogado. O link deixou de funcionar.');
    }
}
