<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;
use Throwable;

class OversailException extends DomainException
{
    public const string MESSAGE = 'Oversail';

    public function __construct(string $message = self::MESSAGE, int $code = 409, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}