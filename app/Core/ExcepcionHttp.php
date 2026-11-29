<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class ExcepcionHttp extends RuntimeException
{
    public function __construct(private int $codigoHttp, string $mensaje = '')
    {
        parent::__construct($mensaje, $codigoHttp);
    }

    public function codigoHttp(): int
    {
        return $this->codigoHttp;
    }
}
