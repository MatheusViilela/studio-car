<?php

namespace App\Models;

use Database\Factories\BackgroundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * A studio scene the vehicle is placed on. A null company_id means a global
 * scene offered to every company; otherwise only its company can use it.
 *
 * @property int $id
 * @property int|null $company_id
 * @property string $name
 * @property string $image_path
 * @property string $thumbnail_path
 * @property float $floor_line Height of the line where the tires touch the floor, from 0 (top) to 1 (bottom).
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Company|null $company
 */
#[Fillable(['name', 'image_path', 'thumbnail_path', 'floor_line', 'position'])]
class Background extends Model
{
    /** @use HasFactory<BackgroundFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $query): void {
            $user = Auth::user();

            if ($user instanceof User) {
                $query->where(fn (Builder $query) => $query
                    ->whereNull($query->qualifyColumn('company_id'))
                    ->orWhere($query->qualifyColumn('company_id'), $user->company_id));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floor_line' => 'float',
            'position' => 'integer',
        ];
    }

    /**
     * Global scenes and the company's own, in display order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableTo(Builder $query, Company $company): void
    {
        $query->withoutGlobalScope('company')
            ->where(fn (Builder $query) => $query->whereNull('company_id')->orWhere('company_id', $company->id))
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isAvailableTo(Company $company): bool
    {
        return $this->company_id === null || $this->company_id === $company->id;
    }

    public function thumbnailUrl(): string
    {
        return Storage::disk(config('media.disk'))
            ->temporaryUrl($this->thumbnail_path, now()->addMinutes(config('media.url_ttl_minutes')));
    }
}
