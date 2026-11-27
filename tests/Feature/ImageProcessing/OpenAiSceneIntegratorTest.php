<?php

use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Providers\FakeSceneIntegrator;
use App\Services\ImageProcessing\Providers\OpenAiSceneIntegrator;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

test('openai is asked to edit the composed photo with the configured model and quality', function () {
    $edited = solidImage(40, 30, 'blue', 'png');
    Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode($edited)]]])]);

    $integration = (new OpenAiSceneIntegrator('key', 'gpt-image-2', 'medium', 6))->integrate(solidImage(40, 30));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/images/edits'
        && $request->hasHeader('Authorization', 'Bearer key')
        && collect($request->data())->contains(fn (array $part) => $part['name'] === 'model' && $part['contents'] === 'gpt-image-2')
        && collect($request->data())->contains(fn (array $part) => $part['name'] === 'quality' && $part['contents'] === 'medium'));

    expect($integration->image)->toBe($edited)
        ->and($integration->provider)->toBe('openai')
        ->and($integration->costCents)->toBe(6);
});

test('a failed openai call is reported instead of returning the photo untouched', function () {
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Billing hard limit reached']], 400)]);

    (new OpenAiSceneIntegrator('key', 'gpt-image-2', 'medium', 6))->integrate(solidImage(40, 30));
})->throws(RequestException::class);

test('the ai integration is used only with a key and while it is switched on', function () {
    config(['services.openai.key' => null, 'services.openai.studio_integration' => true]);
    expect(app(SceneIntegrator::class))->toBeInstanceOf(FakeSceneIntegrator::class);

    config(['services.openai.key' => 'key', 'services.openai.studio_integration' => false]);
    expect(app(SceneIntegrator::class))->toBeInstanceOf(FakeSceneIntegrator::class);

    config(['services.openai.studio_integration' => true]);
    expect(app(SceneIntegrator::class))->toBeInstanceOf(OpenAiSceneIntegrator::class);
});
