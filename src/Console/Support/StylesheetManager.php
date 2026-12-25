<?php

declare(strict_types=1);

namespace Base\Tenant\Console\Support;

/**
 * Wires the application's `app.css` to the package: imports the theme and
 * declares the paths Tailwind has to scan so it does not drop the classes
 * that only appear in the package's views.
 *
 * Both directions of the wiring live here: `apply()` sets it up on install and
 * `detach()` takes it down when the package is ejected. Kept together because
 * the import and the paths have to move at the same time; split across two
 * commands, one of the halves gets left behind.
 *
 * Idempotent both ways: the commands may run again over a file they already
 * touched.
 */
class StylesheetManager
{
    protected const IMPORT = "@import '../../vendor/k2labs/base-tenant/resources/css/base-tenant.css';";

    /**
     * Until 3.0 the package was called `base/tenant` and lived in
     * `vendor/base/tenant/`. An application installed back then keeps these
     * paths, which after the rename point to a directory that no longer
     * exists: they are recognised so they can be migrated and the package ejected.
     */
    protected const LEGACY_IMPORT = "@import '../../vendor/base/tenant/resources/css/base-tenant.css';";

    protected const LEGACY_SOURCE_PATTERN = '~^[^\S\r\n]*@source\s+(["\'])(?:[^"\']*/)?vendor/base/tenant/resources/views[^"\']*\1;[^\S\r\n]*\R?~m';

    /**
     * Flux does not inject its stylesheet with a directive: the application has
     * to import it, as its own README says. Without it there is no
     * `grid-template-areas` placing the sidebar, header and content, so
     * the three stack vertically and no component gets any styling.
     */
    protected const FLUX_IMPORT = "@import '../../vendor/livewire/flux/dist/flux.css';";

    /**
     * Tailwind v4 resolves `dark:` with `prefers-color-scheme` unless told
     * otherwise, so the utilities would follow the operating system while
     * Flux's switcher puts the `.dark` class on `<html>`. The result is the
     * worst possible one: Flux's components switch, because its stylesheet uses
     * `.dark` internally, and our own markup does not.
     */
    protected const DARK_VARIANT = '@custom-variant dark (&:where(.dark, .dark *));';

    /** Next to the application's `app.css`, once the package is gone. */
    protected const LOCAL_IMPORT = "@import './base-tenant.css';";

    /** Symlinked in development and in vendor in production: both are declared. */
    protected const SOURCES = [
        "@source '../../base-tenant/resources/views/**/*.blade.php';",
        "@source '../../vendor/k2labs/base-tenant/resources/views/**/*.blade.php';",
    ];

    /**
     * Also covers hand-written paths, which need not match the ones in
     * `SOURCES` character for character: double quotes and indentation
     * included.
     *
     * `base[\/-]tenant` is not decoration: when symlinked the directory is called
     * `base-tenant`, inside `vendor/` it is `k2labs/base-tenant` and before
     * 3.0 it was `base/tenant`. Looking for only one form leaves another in place, pointing
     * at a directory that no longer exists. The segment is anchored to a `/` or to the quote itself
     * so it does not sweep away a `packages/mybase/tenant/`, which belongs to someone else.
     */
    protected const SOURCE_PATTERN = '~^[^\S\r\n]*@source\s+(["\'])(?:[^"\']*/)?base[/-]tenant/resources/views[^"\']*\1;[^\S\r\n]*\R?~m';

    /** `source(none)` and `theme(...)` are documented Tailwind v4 variants. */
    protected const TAILWIND_PATTERN = '~^[^\S\r\n]*@import\s+["\']tailwindcss["\'][^;]*;~m';

    /** Any `@import`, to find where the header block ends. */
    protected const ANY_IMPORT_PATTERN = '~^[^\S\r\n]*@import\b[^;]*;~m';

    public function apply(string $contents): string
    {
        $contents = $this->migrateLegacyPaths($contents);
        $contents = $this->addImport($contents);

        // After the theme on purpose: both are inserted right after
        // Tailwind, so the last one in ends up first. The resulting order
        // is tailwind → flux → theme, which is what Flux documents and what
        // gives the package's theme the last word.
        $contents = $this->addFluxImport($contents);
        $contents = $this->addDarkVariant($contents);

        return $this->addSources($contents);
    }

    /**
     * Disconnects `app.css` from the package: the import is pointed at the copy
     * the eject command leaves next to it, and the scan paths are
     * removed, because the copied views fall inside the application's own
     * `@source`.
     *
     * The theme is not removed: the copied views still use the status
     * scales, and removing it would leave them colourless instead of breaking
     * the build, which is the harder failure to spot.
     */
    public function detach(string $contents): string
    {
        if (! $this->isWired($contents)) {
            return $contents;
        }

        $contents = $this->localiseImport($contents);

        return preg_replace(self::SOURCE_PATTERN, '', $contents) ?? $contents;
    }

    /**
     * If there is neither an import nor package paths, the installer never
     * touched the file and it is returned untouched.
     */
    protected function isWired(string $contents): bool
    {
        return str_contains($contents, self::IMPORT)
            || str_contains($contents, self::LEGACY_IMPORT)
            || preg_match(self::SOURCE_PATTERN, $contents) === 1;
    }

    /**
     * Moves an `app.css` written by a version before 3.0 to the paths
     * under `vendor/k2labs/base-tenant/`. The import is rewritten in place and
     * the old scan paths are removed; `addSources()` adds the new ones.
     */
    protected function migrateLegacyPaths(string $contents): string
    {
        $contents = str_replace(self::LEGACY_IMPORT, self::IMPORT, $contents);

        return preg_replace(self::LEGACY_SOURCE_PATTERN, '', $contents) ?? $contents;
    }

    protected function localiseImport(string $contents): string
    {
        foreach ([self::IMPORT, self::LEGACY_IMPORT] as $import) {
            if (str_contains($contents, $import)) {
                return str_replace($import, self::LOCAL_IMPORT, $contents);
            }
        }

        if (str_contains($contents, self::LOCAL_IMPORT)) {
            return $contents;
        }

        // Installs from before the theme file was published only got
        // the scan paths. Without the import they would be missing the
        // status scales the copied views use.
        return $this->insertAfterTailwind($contents, self::LOCAL_IMPORT);
    }

    /**
     * Goes right after the Tailwind import: before it, the theme's utilities
     * would never be generated.
     */
    protected function addImport(string $contents): string
    {
        if (str_contains($contents, self::IMPORT)) {
            return $contents;
        }

        // Reinstalling over an already ejected application: the import points
        // at the local copy and has to go back to vendor/, which is where the
        // theme comes from while the package is still installed.
        if (str_contains($contents, self::LOCAL_IMPORT)) {
            return str_replace(self::LOCAL_IMPORT, self::IMPORT, $contents);
        }

        return $this->insertAfterTailwind($contents, self::IMPORT);
    }

    /**
     * Goes after the imports, which is where CSS requires them, and only if the
     * application has not already declared it in any wording.
     */
    protected function addDarkVariant(string $contents): string
    {
        if (str_contains($contents, '@custom-variant dark')) {
            return $contents;
        }

        if (preg_match_all(self::ANY_IMPORT_PATTERN, $contents, $matches, PREG_OFFSET_CAPTURE)) {
            $ultimo = end($matches[0]);

            return $this->insertAt($contents, $ultimo[1] + strlen($ultimo[0]), self::DARK_VARIANT);
        }

        return self::DARK_VARIANT.$this->lineEnding($contents).$contents;
    }

    /**
     * The application may already have it on its own (Laravel's starter
     * kit ships it), so it is checked before writing anything.
     */
    protected function addFluxImport(string $contents): string
    {
        if (str_contains($contents, 'flux/dist/flux.css')) {
            return $contents;
        }

        return $this->insertAfterTailwind($contents, self::FLUX_IMPORT);
    }

    protected function insertAfterTailwind(string $contents, string $import): string
    {
        if (preg_match(self::TAILWIND_PATTERN, $contents, $match, PREG_OFFSET_CAPTURE)) {
            return $this->insertAt($contents, $match[0][1] + strlen($match[0][0]), $import);
        }

        // No Tailwind import: after the last `@import`. CSS requires all of
        // them at the top of the sheet, before any rule.
        if (preg_match_all(self::ANY_IMPORT_PATTERN, $contents, $matches, PREG_OFFSET_CAPTURE)) {
            $ultimo = end($matches[0]);

            return $this->insertAt($contents, $ultimo[1] + strlen($ultimo[0]), $import);
        }

        return $import.$this->lineEnding($contents).$contents;
    }

    protected function insertAt(string $contents, int $offset, string $import): string
    {
        $salto = $this->lineEnding($contents);

        return substr($contents, 0, $offset).$salto.$import.substr($contents, $offset);
    }

    protected function addSources(string $contents): string
    {
        $salto = $this->lineEnding($contents);

        foreach (self::SOURCES as $source) {
            if (! str_contains($contents, $source)) {
                $contents = rtrim($contents).$salto.$source.$salto;
            }
        }

        return $contents;
    }

    /**
     * An `app.css` with CRLF line endings stays CRLF: mixing them leaves the
     * file with two kinds of line breaks and dirties the whole diff.
     */
    protected function lineEnding(string $contents): string
    {
        return str_contains($contents, "\r\n") ? "\r\n" : "\n";
    }
}
