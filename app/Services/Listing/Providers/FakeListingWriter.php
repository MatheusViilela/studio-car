<?php

namespace App\Services\Listing\Providers;

use App\Services\Listing\Contracts\ListingWriter;
use Closure;

/**
 * A plain description built from the facts, streamed word by word. Used in
 * tests and without an OpenAI key, so no credit is spent.
 */
class FakeListingWriter implements ListingWriter
{
    public function write(array $facts, string $store, Closure $onChunk): string
    {
        $lines = collect($facts)->map(fn (string $value, string $label): string => "• {$label}: {$value}")->implode("\n");
        $text = "Veículo disponível na {$store}.\n\n{$lines}\n\nAgende sua visita.";

        foreach (preg_split('/(?<=\s)/', $text) ?: [] as $chunk) {
            $onChunk($chunk);
        }

        return $text;
    }
}
