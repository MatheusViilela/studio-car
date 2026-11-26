<?php

use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Providers\FakeSegmenter;
use App\Services\ImageProcessing\Providers\PhotoroomSegmenter;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

test('photoroom is asked for the alpha mask only and its cost is recorded', function () {
    Http::fake(['sdk.photoroom.com/*' => Http::response(solidImage(40, 30, 'white', 'png'))]);

    $segmentation = (new PhotoroomSegmenter('live-key', 'full', 2))->segment(solidImage(40, 30));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://sdk.photoroom.com/v1/segment'
        && $request->hasHeader('x-api-key', 'live-key')
        && collect($request->data())->contains(fn (array $part) => $part['name'] === 'channels' && $part['contents'] === 'alpha'));

    expect($segmentation->provider)->toBe('photoroom')
        ->and($segmentation->costCents)->toBe(2);
});

test('sandbox calls cost nothing and come back without the watermark', function () {
    // A 30% gray mask is what the sandbox watermark looks like over the background.
    Http::fake(['sdk.photoroom.com/*' => Http::response(solidImage(400, 300, 'gray30', 'png'))]);

    $segmentation = (new PhotoroomSegmenter('sandbox_key', 'full', 2))->segment(solidImage(400, 300));

    $mask = new Imagick;
    $mask->readImageBlob($segmentation->mask);

    expect($segmentation->costCents)->toBe(0)
        ->and($mask->getImagePixelColor(200, 150)->getColor()['r'])->toBe(0);
});

test('a failed photoroom call is reported instead of producing an empty mask', function () {
    Http::fake(['sdk.photoroom.com/*' => Http::response(['detail' => 'Payment Required'], 402)]);

    (new PhotoroomSegmenter('live-key', 'full', 2))->segment(solidImage(40, 30));
})->throws(RequestException::class);

test('without a photoroom key the fake segmenter is used', function () {
    config(['services.photoroom.key' => null]);

    expect(app(Segmenter::class))->toBeInstanceOf(FakeSegmenter::class);

    config(['services.photoroom.key' => 'sandbox_key']);

    expect(app(Segmenter::class))->toBeInstanceOf(PhotoroomSegmenter::class);
});
