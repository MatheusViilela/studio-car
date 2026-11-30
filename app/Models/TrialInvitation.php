<?php

namespace App\Models;

use App\Enums\TrialInvitationStatus;
use Database\Factories\TrialInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A link that lets a dealership sign up to the test environment. Platform
 * level, so it has no company scope; only the hash of the token is stored.
 *
 * @property int $id
 * @property string $token_hash
 * @property string|null $note
 * @property int|null $created_by
 * @property int|null $company_id
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Company|null $company
 * @property-read User|null $creator
 */
#[Fillable(['token_hash', 'note', 'expires_at'])]
class TrialInvitation extends Model
{
    /** @use HasFactory<TrialInvitationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): TrialInvitationStatus
    {
        return match (true) {
            $this->used_at !== null => TrialInvitationStatus::Used,
            $this->revoked_at !== null => TrialInvitationStatus::Revoked,
            $this->expires_at->isPast() => TrialInvitationStatus::Expired,
            default => TrialInvitationStatus::Pending,
        };
    }

    public function isUsable(): bool
    {
        return $this->status() === TrialInvitationStatus::Pending;
    }
}
