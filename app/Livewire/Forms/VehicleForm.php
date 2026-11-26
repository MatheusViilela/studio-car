<?php

namespace App\Livewire\Forms;

use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Models\Vehicle;
use Illuminate\Validation\Rule;
use Livewire\Form;

class VehicleForm extends Form
{
    /** Old format (ABC-1234) or Mercosul (ABC1D23), with or without the dash. */
    public const PLATE_PATTERN = '/^[A-Za-z]{3}-?[0-9][A-Za-z0-9][0-9]{2}$/';

    public string $plate = '';

    public string $brand = '';

    public string $model = '';

    public string $version = '';

    public string $manufacture_year = '';

    public string $model_year = '';

    public string $color = '';

    /** Masked as "45.000". */
    public string $mileage = '';

    public string $transmission = '';

    public string $fuel = '';

    public string $doors = '';

    /** Masked as "85.900,00". */
    public string $price = '';

    public string $notes = '';

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $maxYear = now()->year + 1;

        return [
            'plate' => ['nullable', 'required_without_all:brand,model', 'string', 'regex:'.self::PLATE_PATTERN],
            'brand' => ['nullable', Rule::requiredIf(fn (): bool => $this->isBlank($this->plate) && ! $this->isBlank($this->model)), 'string', 'max:60'],
            'model' => ['nullable', Rule::requiredIf(fn (): bool => $this->isBlank($this->plate) && ! $this->isBlank($this->brand)), 'string', 'max:60'],
            'version' => ['nullable', 'string', 'max:100'],
            'manufacture_year' => ['nullable', 'integer', 'between:1950,'.$maxYear],
            'model_year' => ['nullable', 'integer', 'between:1950,'.$maxYear],
            'color' => ['nullable', 'string', 'max:40'],
            'mileage' => ['nullable', 'regex:/^\d{1,3}(\.\d{3})*$/'],
            'transmission' => ['nullable', Rule::enum(Transmission::class)],
            'fuel' => ['nullable', Rule::enum(Fuel::class)],
            'doors' => ['nullable', 'integer', 'between:2,5'],
            'price' => ['nullable', 'regex:/^\d{1,3}(\.\d{3})*(,\d{1,2})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'plate.required_without_all' => 'Informe a placa ou a marca e o modelo.',
            'brand.required' => 'Informe também a marca, ou só a placa.',
            'model.required' => 'Informe também o modelo, ou só a placa.',
            'plate.regex' => 'Informe uma placa válida, como ABC-1234 ou ABC1D23.',
            'mileage.regex' => 'Informe a quilometragem só com números.',
            'price.regex' => 'Informe um preço válido, como 85.900,00.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'plate' => 'placa',
            'brand' => 'marca',
            'model' => 'modelo',
            'version' => 'versão',
            'manufacture_year' => 'ano de fabricação',
            'model_year' => 'ano do modelo',
            'color' => 'cor',
            'mileage' => 'quilometragem',
            'transmission' => 'câmbio',
            'fuel' => 'combustível',
            'doors' => 'portas',
            'price' => 'preço',
            'notes' => 'observações',
        ];
    }

    public function setVehicle(Vehicle $vehicle): void
    {
        $this->plate = $vehicle->formattedPlate() ?? '';
        $this->brand = $vehicle->brand ?? '';
        $this->model = $vehicle->model ?? '';
        $this->version = $vehicle->version ?? '';
        $this->manufacture_year = (string) $vehicle->manufacture_year;
        $this->model_year = (string) $vehicle->model_year;
        $this->color = $vehicle->color ?? '';
        $this->mileage = $vehicle->mileage === null ? '' : number_format($vehicle->mileage, 0, '', '.');
        $this->transmission = $vehicle->transmission->value ?? '';
        $this->fuel = $vehicle->fuel->value ?? '';
        $this->doors = (string) $vehicle->doors;
        $this->price = $vehicle->price_cents === null ? '' : number_format($vehicle->price_cents / 100, 2, ',', '.');
        $this->notes = $vehicle->notes ?? '';
    }

    /**
     * Validated form data converted to the vehicle's attributes.
     *
     * @return array<string, mixed>
     */
    public function toVehicleData(): array
    {
        $this->validate();

        return [
            'plate' => $this->blankToNull(strtoupper(str_replace('-', '', $this->plate))),
            'brand' => $this->blankToNull($this->brand),
            'model' => $this->blankToNull($this->model),
            'version' => $this->blankToNull($this->version),
            'manufacture_year' => $this->toInteger($this->manufacture_year),
            'model_year' => $this->toInteger($this->model_year),
            'color' => $this->blankToNull($this->color),
            'mileage' => $this->toInteger(str_replace('.', '', $this->mileage)),
            'transmission' => $this->blankToNull($this->transmission),
            'fuel' => $this->blankToNull($this->fuel),
            'doors' => $this->toInteger($this->doors),
            'price_cents' => $this->priceToCents($this->price),
            'notes' => $this->blankToNull($this->notes),
        ];
    }

    private function isBlank(string $value): bool
    {
        return trim($value) === '';
    }

    private function blankToNull(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function toInteger(string $value): ?int
    {
        return trim($value) === '' ? null : (int) $value;
    }

    private function priceToCents(string $price): ?int
    {
        if (trim($price) === '') {
            return null;
        }

        $decimal = str_replace(['.', ','], ['', '.'], $price);

        return (int) round((float) $decimal * 100);
    }
}
