<?php

namespace App\Services;

use RuntimeException;

class ImageAnalysisException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
