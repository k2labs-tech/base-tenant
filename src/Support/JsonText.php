<?php

declare(strict_types=1);

namespace Base\Tenant\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/**
 * Reads a key of a JSON document kept in a text column.
 */
class JsonText
{
    /**
     * `notifications.data` is a text column, as Laravel's own migration makes
     * it. MySQL and SQLite read JSON out of text, but PostgreSQL has no `->>`
     * operator for it and refuses the query, so there the column is cast. The
     * cast is harmless when the application made the column `json` or `jsonb`.
     *
     * Both names are written into the SQL: never pass user input.
     */
    public static function key(string $column, string $key, ?string $connection = null): Expression|string
    {
        $database = DB::connection($connection);

        if ($database->getDriverName() !== 'pgsql') {
            return $column.'->'.$key;
        }

        return $database->raw(sprintf(
            '(%s::jsonb)->>%s',
            $database->getQueryGrammar()->wrap($column),
            "'".str_replace("'", "''", $key)."'",
        ));
    }
}
