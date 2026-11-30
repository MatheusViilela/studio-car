<?php

namespace App\Services\Listing\Contracts;

use Closure;

/**
 * Writes the sales description of a vehicle from its facts, streaming the
 * text as it is generated.
 */
interface ListingWriter
{
    /**
     * @param  array<string, string>  $facts  Labeled facts in Portuguese, e.g. ['Marca' => 'Volkswagen'].
     * @param  string  $store  The dealership name, for the closing line.
     * @param  Closure(string): void  $onChunk  Called with each piece of text as it arrives.
     * @return string The whole description.
     */
    public function write(array $facts, string $store, Closure $onChunk): string;
}
