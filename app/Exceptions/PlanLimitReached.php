<?php

namespace App\Exceptions;

use RuntimeException;

class PlanLimitReached extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Você atingiu o limite de fotos do seu plano neste mês.');
    }
}
