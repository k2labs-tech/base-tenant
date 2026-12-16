<?php

declare(strict_types=1);

namespace Base\Tenant\Console\Support;

use Base\Tenant\Facades\Menu;
use Base\Tenant\Models\MenuItem;
use Illuminate\Support\Facades\DB;

/**
 * Rewrites the translation keys stored in the database.
 *
 * `CodeTransformer` covers files, but menu labels do not live in
 * the code: `Menu::sync()` writes them to `menu_items.label` with the package
 * prefix. Once the code is ejected, that namespace no longer exists and the
 * menu ends up showing `base-tenant::app.navigation.dashboard` raw.
 *
 * Only rows whose prefix matches are touched: a label the user typed
 * by hand is not a translation key and is left as it is.
 */
class StoredLabelRewriter
{
    public function __construct(
        protected string $sourceHandle = 'base-tenant',
        protected string $targetHandle = 'tenant',
    ) {}

    /**
     * @return int Filas reescritas.
     */
    public function rewrite(): int
    {
        $prefijo = "{$this->sourceHandle}::";

        $reescritas = MenuItem::query()
            ->where('label', 'like', $prefijo.'%')
            ->update([
                'label' => DB::raw($this->replaceExpression('label', $prefijo)),
            ]);

        if ($reescritas > 0) {
            // The tree is cached per account: without clearing it, the screen keeps
            // showing the old keys until something else invalidates it.
            Menu::flush();
        }

        return $reescritas;
    }

    /**
     * `REPLACE` exists with the same signature in SQLite, MySQL, MariaDB and Postgres,
     * which are the four engines the installer offers.
     */
    protected function replaceExpression(string $column, string $prefijo): string
    {
        $desde = DB::getPdo()->quote($prefijo);
        $hasta = DB::getPdo()->quote("{$this->targetHandle}::");

        return "REPLACE({$column}, {$desde}, {$hasta})";
    }
}
