<?php

namespace App\Models;

use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * @property int $id
 * @property int|null $created_by
 * @property VehicleStatus $status
 * @property string|null $plate
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $version
 * @property int|null $manufacture_year
 * @property int|null $model_year
 * @property string|null $color
 * @property int|null $mileage
 * @property Transmission|null $transmission
 * @property Fuel|null $fuel
 * @property int|null $doors
 * @property int|null $price_cents
 * @property string|null $fipe_code
 * @property string|null $notes
 * @property string|null $listing_description Sales text written by the AI, ready to paste on listing sites.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 * @property-read Collection<int, VehiclePhoto> $photos
 * @property-read VehiclePhoto|null $coverPhoto
 */
#[Fillable([
    'plate', 'brand', 'model', 'version', 'manufacture_year', 'model_year', 'color',
    'mileage', 'transmission', 'fuel', 'doors', 'price_cents', 'fipe_code', 'notes',
])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'transmission' => Transmission::class,
            'fuel' => Fuel::class,
            'manufacture_year' => 'integer',
            'model_year' => 'integer',
            'mileage' => 'integer',
            'doors' => 'integer',
            'price_cents' => 'integer',
        ];
    }

    /**
     * Filter by plate, brand or model. Plate matches ignore the dash.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $plate = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $term));

        $query->where(function (Builder $query) use ($term, $plate): void {
            $query->where('brand', 'like', "%{$term}%")
                ->orWhere('model', 'like', "%{$term}%")
                ->when($plate !== '', fn (Builder $query) => $query->orWhere('plate', 'like', "%{$plate}%"));
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<VehiclePhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The first photo in the gallery order, shown on vehicle cards.
     *
     * @return HasOne<VehiclePhoto, $this>
     */
    public function coverPhoto(): HasOne
    {
        return $this->hasOne(VehiclePhoto::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    /**
     * Name shown in lists and headings, e.g. "Volkswagen Polo Highline 2023/2024".
     */
    public function displayName(): string
    {
        $name = trim(implode(' ', array_filter([$this->brand, $this->model, $this->version])));

        if ($name === '') {
            return $this->formattedPlate() ?? 'Veículo sem identificação';
        }

        $years = $this->formattedYears();

        return $years ? "{$name} {$years}" : $name;
    }

    /**
     * Plate in the format people read it: "ABC-1234" or "ABC1D23" (Mercosul).
     */
    public function formattedPlate(): ?string
    {
        if ($this->plate === null) {
            return null;
        }

        return ctype_digit($this->plate[4])
            ? substr($this->plate, 0, 3).'-'.substr($this->plate, 3)
            : $this->plate;
    }

    public function formattedYears(): ?string
    {
        if ($this->manufacture_year && $this->model_year && $this->manufacture_year !== $this->model_year) {
            return "{$this->manufacture_year}/{$this->model_year}";
        }

        $year = $this->model_year ?? $this->manufacture_year;

        return $year ? (string) $year : null;
    }

    public function formattedPrice(): ?string
    {
        if ($this->price_cents === null) {
            return null;
        }

        $formatted = Number::currency($this->price_cents / 100, in: 'BRL', locale: 'pt_BR');

        return $formatted === false ? null : $formatted;
    }

    public function formattedMileage(): ?string
    {
        return $this->mileage === null
            ? null
            : Number::format($this->mileage, locale: 'pt_BR').' km';
    }
}
