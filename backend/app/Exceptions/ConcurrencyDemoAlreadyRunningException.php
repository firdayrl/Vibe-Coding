<?php

namespace App\Exceptions;

use RuntimeException;

class ConcurrencyDemoAlreadyRunningException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Simulasi concurrency lain sedang berjalan.');
    }
}
