<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The segmentation found no vehicle, so retrying the same photo won't help.
 */
class VehicleNotFoundInPhoto extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Não encontramos o veículo nesta foto. Tente uma foto com o carro inteiro e mais próximo.');
    }
}
