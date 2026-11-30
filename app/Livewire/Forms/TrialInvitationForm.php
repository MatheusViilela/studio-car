<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class TrialInvitationForm extends Form
{
    /** Who the link is for, so the admin can tell the invitations apart. */
    public string $note = '';

    /** How many days the link stays valid. */
    public int $days = 7;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:255'],
            'days' => ['required', 'integer', 'min:1', 'max:90'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'note' => 'anotação',
            'days' => 'validade',
        ];
    }

    /**
     * @return array{note: string|null, days: int}
     */
    public function toData(): array
    {
        $this->validate();

        return [
            'note' => trim($this->note) === '' ? null : trim($this->note),
            'days' => $this->days,
        ];
    }
}
