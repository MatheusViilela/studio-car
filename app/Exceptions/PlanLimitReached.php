<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The company may not send more photos to the studio; the message says why,
 * in words for the dealer.
 */
class PlanLimitReached extends RuntimeException
{
    public function __construct(string $message = 'Você atingiu o limite de fotos do seu plano.')
    {
        parent::__construct($message);
    }
}
