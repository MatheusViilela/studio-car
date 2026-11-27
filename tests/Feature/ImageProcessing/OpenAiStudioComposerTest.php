<?php

use App\Enums\PhotoKind;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Providers\FakeStudioComposer;
use App\Services\ImageProcessing\Providers\OpenAiStudioComposer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

/**
 * @return Collection<int, array{name: string, contents: mixed}>
 */
function sentParts(Request $request): Collection
{
    return collect($request->data());
}

test('openai receives the yard photo and the studio together with the exterior prompt', function () {
    $finished = solidImage(40, 30, 'blue', 'png');
    Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode($finished)]]])]);

    $integration = (new OpenAiStudioComposer('key', 'gpt-image-2', 'medium', 7))
        ->compose(solidImage(2000, 1500), solidImage(240, 180, 'gray'), PhotoKind::Exterior);

    Http::assertSent(function (Request $request) {
        $parts = sentParts($request);
        $images = $parts->where('name', 'image[]');
        $prompt = (string) $parts->firstWhere('name', 'prompt')['contents'];

        return $request->url() === 'https://api.openai.com/v1/images/edits'
            && $images->count() === 2
            && str_contains($prompt, 'VEHICLE FIDELITY')
            && $parts->contains(fn (array $part) => $part['name'] === 'model' && $part['contents'] === 'gpt-image-2');
    });

    expect($integration->image)->toBe($finished)
        ->and($integration->provider)->toBe('openai')
        ->and($integration->costCents)->toBe(7);
});

test('interior photos are sent with the prompt that keeps the cabin and replaces the view through the glass', function () {
    Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode(solidImage(40, 30, 'blue', 'png'))]]])]);

    (new OpenAiStudioComposer('key', 'gpt-image-2', 'medium', 7))
        ->compose(solidImage(400, 300), solidImage(240, 180, 'gray'), PhotoKind::Interior);

    Http::assertSent(fn (Request $request) => str_contains((string) sentParts($request)->firstWhere('name', 'prompt')['contents'], 'THE VIEW THROUGH THE GLASS'));
});

test('without an openai key the generative pipeline uses the fake composer', function () {
    config(['services.openai.key' => null]);
    expect(app(StudioComposer::class))->toBeInstanceOf(FakeStudioComposer::class);

    config(['services.openai.key' => 'key']);
    expect(app(StudioComposer::class))->toBeInstanceOf(OpenAiStudioComposer::class);
});
