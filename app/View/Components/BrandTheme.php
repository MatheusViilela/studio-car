<?php

namespace App\View\Components;

use App\Models\User;
use App\Services\BrandColor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * Overrides the accent CSS variables with the logged-in user's company color.
 */
class BrandTheme extends Component
{
    public function render(): View
    {
        $user = Auth::user();

        return view('components.brand-theme', [
            'css' => self::cssFor($user instanceof User ? $user->company->brand_color : null),
        ]);
    }

    /**
     * CSS that applies the brand color, or an empty string to keep the default accent.
     */
    public static function cssFor(?string $brandColor): string
    {
        if ($brandColor === null || ! BrandColor::isValidHex($brandColor)) {
            return '';
        }

        $color = BrandColor::fromHex($brandColor);

        return self::block(':root', $color->lightVariables()).self::block('.dark', $color->darkVariables());
    }

    /**
     * @param  array{accent: string, content: string, foreground: string}  $variables
     */
    private static function block(string $selector, array $variables): string
    {
        return "{$selector}{--color-accent:{$variables['accent']};--color-accent-content:{$variables['content']};--color-accent-foreground:{$variables['foreground']};}";
    }
}
