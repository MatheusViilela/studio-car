<?php

namespace App\Livewire\Settings;

use App\Livewire\Forms\CompanyForm;
use App\Models\Company as CompanyModel;
use App\Models\User;
use App\Services\BrandColor;
use App\Services\CompanyService;
use App\View\Components\BrandTheme;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Empresa')]
class Company extends Component
{
    use WithFileUploads;

    public CompanyForm $form;

    public function mount(): void
    {
        $this->authorize('update', $this->company());

        $this->form->setCompany($this->company());
    }

    public function save(CompanyService $companyService): void
    {
        $company = $this->company();

        $this->authorize('update', $company);

        $companyService->updateBranding($company, $this->form->toBrandingData(), $this->form->logo);

        $this->form->logo = null;

        $this->dispatch('brand-theme-updated', css: BrandTheme::cssFor($company->brand_color));

        Flux::toast(variant: 'success', text: 'Empresa atualizada.');
    }

    public function useDefaultColor(): void
    {
        $this->form->brand_color = '';
    }

    /**
     * Light and dark variants of the color being edited, for the live preview.
     *
     * @return array{light: array{accent: string, content: string, foreground: string}, dark: array{accent: string, content: string, foreground: string}}|null
     */
    #[Computed]
    public function preview(): ?array
    {
        if (! BrandColor::isValidHex($this->form->brand_color)) {
            return null;
        }

        $color = BrandColor::fromHex($this->form->brand_color);

        return ['light' => $color->lightVariables(), 'dark' => $color->darkVariables()];
    }

    #[Computed]
    public function logoUrl(): ?string
    {
        return $this->form->logo?->temporaryUrl() ?? $this->company()->logoUrl();
    }

    private function company(): CompanyModel
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->company;
    }
}
