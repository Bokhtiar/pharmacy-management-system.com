<?php

namespace App\Support;

use App\Exceptions\BusinessRuleException;
use Closure;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Stops a repeated submit (double click, retry after a slow network) from
 * recording the same money twice.
 */
final class OncePerRequest
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function run(int $userId, string $requestId, Closure $callback): mixed
    {
        $key = "once:{$userId}:{$requestId}";

        if (! Cache::add($key, true, now()->addDay())) {
            throw BusinessRuleException::because('This was already submitted. Check the sales list before trying again.', 'request_id');
        }

        try {
            return $callback();
        } catch (Throwable $exception) {
            Cache::forget($key);

            throw $exception;
        }
    }
}
