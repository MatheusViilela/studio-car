<?php

namespace App\Models;

use App\Enums\PhotoKind;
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
 * - mask_path: grayscale PNG of the vehicle, reused when the photo is processed again.
 * - processed_path / processed_thumbnail_path: the studio result.
 *
 * transform says how the original was placed on the scene (scale, then offset
 * x/y on a width x height canvas), so the "before" image can be lined up with it.
 *
 * @property int $id
 * @property int $vehicle_id
 * @property int|null $background_id
 * @property string $source_path
 * @property string|null $original_path
 * @property string|null $thumbnail_path
 * @property string|null $mask_path
 * @property string|null $processed_path
 * @property string|null $processed_thumbnail_path
 * @property array{scale: float, x: int, y: int, width: int, height: int}|null $transform
 * @property int|null $width
 * @property int|null $height
 * @property PhotoStatus $status
 * @property PhotoKind $kind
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
        'kind' => 'exterior',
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
            'kind' => PhotoKind::class,
            'width' => 'integer',
            'height' => 'integer',
            'position' => 'integer',
            'cost_cents' => 'integer',
            'processed_at' => 'datetime',
            'transform' => 'array',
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

    public function isInterior(): bool
    {
        return $this->kind === PhotoKind::Interior;
    }

    public function isProcessed(): bool
    {
        return $this->status === PhotoStatus::Done && $this->processed_thumbnail_path !== null;
    }

    /**
     * Where the original sits on the studio image, in percent of the studio
     * image size, so the "before" lines up with the "after" in the slider.
     *
     * @return array{left: float, top: float, width: float}|null
     */
    public function beforePlacement(): ?array
    {
        if ($this->transform === null || $this->width === null) {
            return null;
        }

        ['scale' => $scale, 'x' => $x, 'y' => $y, 'width' => $width, 'height' => $height] = $this->transform;

        return [
            'left' => round($x / $width * 100, 4),
            'top' => round($y / $height * 100, 4),
            'width' => round($this->width * $scale / $width * 100, 4),
        ];
    }

    public function processedUrl(): ?string
    {
        return $this->temporaryUrl($this->processed_path);
    }

    public function processedThumbnailUrl(): ?string
    {
        return $this->temporaryUrl($this->processed_thumbnail_path);
    }

    /**
     * The studio thumbnail once the photo is processed, the original one before.
     */
    public function bestThumbnailUrl(): ?string
    {
        return $this->isProcessed() ? $this->processedThumbnailUrl() : $this->thumbnailUrl();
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
