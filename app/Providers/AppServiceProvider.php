<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\User;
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
use App\Services\Listing\Contracts\ListingWriter;
use App\Services\Listing\Providers\FakeListingWriter;
use App\Services\Listing\Providers\OpenAiListingWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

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

        $this->app->bind(ListingWriter::class, fn (): ListingWriter => filled(config('services.openai.key'))
            ? new OpenAiListingWriter(
                apiKey: config('services.openai.key'),
                model: config('services.openai.text_model'),
            )
            : new FakeListingWriter);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureLocalTunnels();

        Cashier::useCustomerModel(Company::class);

        Gate::define('access-platform-admin', fn (User $user): bool => $user->isPlatformAdmin());
    }

    /**
     * Opening the app on a phone through a tunnel (ngrok, Expose), outside
     * production only:
     * - the tunnel sends the public host and https in the X-Forwarded headers,
     *   so links and signed URLs use them;
     * - the Vite dev server only answers on this machine, so the phone gets
     *   the built assets and `npm run dev` can keep running (run
     *   `npm run build` to update them).
     */
    protected function configureLocalTunnels(): void
    {
        if ($this->app->isProduction()) {
            return;
        }

        TrustProxies::at('*');

        if ($this->app->runningInConsole()) {
            return;
        }

        $host = request()->getHost();

        if (! str_ends_with($host, '.test') && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
            Vite::useHotFile(storage_path('framework/vite-tunnel.hot'));
        }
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
