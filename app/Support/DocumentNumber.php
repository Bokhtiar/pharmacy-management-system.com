<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Document numbers come from the row id, so two users can never get the same one.
 */
final class DocumentNumber
{
    /**
     * A unique value to insert the row with, before its id is known.
     */
    public static function placeholder(): string
    {
        return 'TMP-'.Str::ulid();
    }

    public static function assign(Model $document, string $column, string $prefix): void
    {
        $document->forceFill([$column => $prefix.str_pad((string) $document->getKey(), 6, '0', STR_PAD_LEFT)])->save();
    }
}
