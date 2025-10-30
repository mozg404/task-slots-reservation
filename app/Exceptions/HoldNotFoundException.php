<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

class HoldNotFoundException extends ModelNotFoundException
{
    public const string MESSAGE = 'Hold not found';

    public function __construct(string $message = self::MESSAGE, int $code = 404, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}