<?php

namespace App\Models;

use App\Enums\PhotoStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\VehiclePhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Paths, all on the media disk:
 * - source_path: the file exactly as uploaded (may be HEIC). Never changed or deleted.
 * - original_path: the source as an upright JPEG; input of the pipeline and the "before" image.
 * - thumbnail_path: small JPEG for grids.
 * - processed_path: the studio result.
 *
 * @property int $id
 * @property int $vehicle_id
 * @property int|null $background_id
 * @property string $source_path
 * @property string|null $original_path
 * @property string|null $thumbnail_path
 * @property string|null $processed_path
 * @property int|null $width
 * @property int|null $height
 * @property PhotoStatus $status
 * @property int $position
 * @property string|null $error_message
 * @property string|null $provider
 * @property int|null $cost_cents
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Vehicle $vehicle
 */
#[Fillable(['vehicle_id', 'source_path', 'position'])]
class VehiclePhoto extends Model
{
    /** @use HasFactory<VehiclePhotoFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PhotoStatus::class,
            'width' => 'integer',
            'height' => 'integer',
            'position' => 'integer',
            'cost_cents' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Whether the upright original and the thumbnail are ready to show.
     */
    public function isPrepared(): bool
    {
        return $this->thumbnail_path !== null;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->temporaryUrl($this->thumbnail_path);
    }

    public function originalUrl(): ?string
    {
        return $this->temporaryUrl($this->original_path);
    }

    private function temporaryUrl(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        return Storage::disk(config('media.disk'))
            ->temporaryUrl($path, now()->addMinutes(config('media.url_ttl_minutes')));
    }
}
