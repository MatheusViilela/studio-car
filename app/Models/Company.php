<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property string|null $brand_color
 * @property int|null $default_background_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Background|null $defaultBackground
 */
#[Fillable(['name', 'brand_color', 'default_background_id'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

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

    public function logoUrl(): ?string
    {
        if ($this->logo_path === null) {
            return null;
        }

        return Storage::disk(config('media.disk'))
            ->temporaryUrl($this->logo_path, now()->addMinutes(config('media.url_ttl_minutes')));
    }
}
