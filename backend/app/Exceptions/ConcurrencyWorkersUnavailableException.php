<?php

namespace App\Exceptions;

use RuntimeException;

class ConcurrencyWorkersUnavailableException extends RuntimeException
{
    /**
     * @param array<int> $ports
     */
    public function __construct(public readonly array $ports)
    {
        parent::__construct('Concurrency demo worker servers are unavailable.');
    }
}
