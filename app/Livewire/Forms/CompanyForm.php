<?php

namespace App\Livewire\Forms;

use App\Models\Company;
use App\Services\BrandColor;
use Closure;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class CompanyForm extends Form
{
    public string $name = '';

    /** Hex like "#1e40af", or empty for the default accent. */
    public string $brand_color = '';

    public ?TemporaryUploadedFile $logo = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'brand_color' => [
                'nullable',
                'regex:/^#[0-9a-fA-F]{6}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && BrandColor::isValidHex($value) && ! BrandColor::fromHex($value)->isVisibleOnLightBackground()) {
                        $fail('Essa cor é clara demais e os botões sumiriam no fundo branco. Escolha um tom mais forte.');
                    }
                },
            ],
            'logo' => ['nullable', 'image', 'mimes:png,webp', 'max:2048', 'dimensions:min_width=200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'brand_color.regex' => 'Informe a cor no formato hexadecimal, como #1E40AF.',
            'logo.mimes' => 'Envie o logo em PNG ou WEBP, de preferência com fundo transparente.',
            'logo.max' => 'O logo pode ter até 2 MB.',
            'logo.dimensions' => 'O logo precisa ter pelo menos 200 pixels de largura para ficar nítido nas fotos.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nome da concessionária',
            'brand_color' => 'cor da marca',
            'logo' => 'logo',
        ];
    }

    public function setCompany(Company $company): void
    {
        $this->name = $company->name;
        $this->brand_color = $company->brand_color ?? '';
    }

    /**
     * @return array{name: string, brand_color: string|null}
     */
    public function toBrandingData(): array
    {
        $this->validate();

        return [
            'name' => trim($this->name),
            'brand_color' => $this->brand_color === '' ? null : strtolower($this->brand_color),
        ];
    }
}
