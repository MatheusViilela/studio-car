<?php

namespace App\Providers;

use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Providers\FakeSceneIntegrator;
use App\Services\ImageProcessing\Providers\FakeSegmenter;
use App\Services\ImageProcessing\Providers\FakeStudioComposer;
use App\Services\ImageProcessing\Providers\ImagickShadowGenerator;
use App\Services\ImageProcessing\Providers\OpenAiSceneIntegrator;
use App\Services\ImageProcessing\Providers\OpenAiStudioComposer;
use App\Services\ImageProcessing\Providers\PhotoroomSegmenter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Segmenter::class, fn (): Segmenter => filled(config('services.photoroom.key'))
            ? new PhotoroomSegmenter(
                apiKey: config('services.photoroom.key'),
                size: config('services.photoroom.size'),
                costCents: config('services.photoroom.cost_cents'),
            )
            : new FakeSegmenter);

        // Calculated with Imagick, so it costs nothing and runs everywhere.
        $this->app->bind(ShadowGenerator::class, ImagickShadowGenerator::class);

        $this->app->bind(SceneIntegrator::class, fn (): SceneIntegrator => filled(config('services.openai.key')) && config('services.openai.studio_integration')
            ? new OpenAiSceneIntegrator(
                apiKey: config('services.openai.key'),
                model: config('services.openai.image_model'),
                quality: config('services.openai.image_quality'),
                costCents: config('services.openai.image_cost_cents'),
            )
            : new FakeSceneIntegrator);

        $this->app->bind(StudioComposer::class, fn (): StudioComposer => filled(config('services.openai.key'))
            ? new OpenAiStudioComposer(
                apiKey: config('services.openai.key'),
                model: config('services.openai.image_model'),
                quality: config('services.openai.image_quality'),
                costCents: config('services.openai.image_cost_cents'),
            )
            : new FakeStudioComposer);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
