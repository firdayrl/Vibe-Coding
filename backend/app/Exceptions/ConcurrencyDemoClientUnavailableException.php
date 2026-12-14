<?php

namespace App\Exceptions;

use RuntimeException;

class ConcurrencyDemoClientUnavailableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(
            'PHP cURL extension is not active. The demo requires Guzzle cURL support to dispatch requests in parallel.'
        );
    }
}
