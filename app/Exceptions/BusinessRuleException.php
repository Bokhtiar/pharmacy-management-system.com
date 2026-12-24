<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * A business rule that can only be checked while the workflow runs, such as
 * available stock. It is shown to the user like any other validation error.
 */
class BusinessRuleException extends ValidationException
{
    public static function because(string $message, string $field = 'rule'): self
    {
        return self::withMessages([$field => $message]);
    }
}
