<?php

use App\Services\Listing\Contracts\ListingWriter;
use App\Services\Listing\Providers\FakeListingWriter;
use App\Services\Listing\Providers\OpenAiListingWriter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

/**
 * An OpenAI streamed answer, as server-sent events.
 */
function streamedAnswer(string ...$pieces): string
{
    $events = array_map(
        fn (string $piece): string => 'data: '.json_encode(['choices' => [['delta' => ['content' => $piece]]]])."\n\n",
        $pieces,
    );

    return implode('', $events)."data: [DONE]\n\n";
}

test('the description arrives piece by piece and the prompt forbids inventing', function () {
    Http::fake(['api.openai.com/*' => Http::response(streamedAnswer('Polo ', 'Highline ', '2024'))]);
    $chunks = [];

    $text = (new OpenAiListingWriter('key', 'gpt-5.4-mini'))
        ->write(['Marca' => 'Volkswagen', 'Modelo' => 'Polo'], 'Auto Cruzeiro', function (string $chunk) use (&$chunks): void {
            $chunks[] = $chunk;
        });

    expect($chunks)->toBe(['Polo ', 'Highline ', '2024'])
        ->and($text)->toBe('Polo Highline 2024');

    Http::assertSent(function (Request $request) {
        $instructions = $request['messages'][0]['content'];
        $facts = $request['messages'][1]['content'];

        return $request->url() === 'https://api.openai.com/v1/chat/completions'
            && $request['model'] === 'gpt-5.4-mini'
            && $request['stream'] === true
            && str_contains($instructions, 'use somente os dados fornecidos')
            && str_contains($facts, '- Marca: Volkswagen')
            && str_contains($facts, 'Loja: Auto Cruzeiro');
    });
});

test('an empty answer is an error', function () {
    Http::fake(['api.openai.com/*' => Http::response("data: [DONE]\n\n")]);

    expect(fn () => (new OpenAiListingWriter('key', 'gpt-5.4-mini'))->write(['Marca' => 'Fiat'], 'Loja', fn () => null))
        ->toThrow(RuntimeException::class);
});

test('without an openai key the fake writer is used', function () {
    config(['services.openai.key' => null]);
    expect(app(ListingWriter::class))->toBeInstanceOf(FakeListingWriter::class);

    config(['services.openai.key' => 'key']);
    expect(app(ListingWriter::class))->toBeInstanceOf(OpenAiListingWriter::class);
});
