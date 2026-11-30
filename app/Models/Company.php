<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Billable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property string|null $brand_color
 * @property int|null $default_background_id
 * @property int $trial_photos Photos the company may process in the test environment, in total.
 * @property string|null $stripe_id
 * @property string|null $pm_type
 * @property string|null $pm_last_four
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Background|null $defaultBackground
 */
#[Fillable(['name', 'brand_color', 'default_background_id'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use Billable, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'trial_photos' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_photos' => 'integer',
            'trial_ends_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The scene chosen as the store's default. Use BackgroundService::defaultFor()
     * to also fall back to the platform's first scene.
     *
     * @return BelongsTo<Background, $this>
     */
    public function defaultBackground(): BelongsTo
    {
        return $this->belongsTo(Background::class, 'default_background_id');
    }

    /**
     * The owner who receives the Stripe receipts.
     */
    public function owner(): ?User
    {
        return $this->users()->role(UserRole::Owner)->oldest('id')->first();
    }

    public function stripeName(): ?string
    {
        return $this->name;
    }

    public function stripeEmail(): ?string
    {
        return $this->owner()?->email;
    }

    public function logoUrl(): ?string
    {
        if ($this->logo_path === null) {
            return null;
        }

        return Storage::disk(config('media.disk'))
            ->temporaryUrl($this->logo_path, now()->addMinutes(config('media.url_ttl_minutes')));
    }
}
