<?php

declare(strict_types=1);

namespace Base\Tenant\Support;

use NumberFormatter;

/**
 * The decimal and thousands separators to write a number with.
 *
 * A user who picked separators keeps them. One who did not (both columns
 * null) gets the ones of their language: 1,234.56 in English, 1.234,56 in
 * Spanish.
 */
final class NumberSeparators
{
    /**
     * Separators of the languages whose decimal mark is not a point, for when
     * the intl extension is missing. Anything else falls back to English.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const FALLBACK = [
        'es' => [',', '.'],
        'ca' => [',', '.'],
        'de' => [',', '.'],
        'it' => [',', '.'],
        'pt' => [',', '.'],
        'nl' => [',', '.'],
        'da' => [',', '.'],
        'id' => [',', '.'],
        'tr' => [',', '.'],
        'fr' => [',', ' '],
        'ru' => [',', ' '],
        'pl' => [',', ' '],
        'cs' => [',', ' '],
        'sv' => [',', ' '],
        'nb' => [',', ' '],
        'fi' => [',', ' '],
        'uk' => [',', ' '],
    ];

    /**
     * The separators to use for someone with these preferences.
     *
     * A preference that is set wins; a missing one comes from the locale. When
     * only one is set and the locale's other one would be the same character,
     * the other one is flipped so a number never reads ambiguously.
     *
     * @return array{0: string, 1: string} [decimal, thousands]
     */
    public static function resolve(?string $decimal, ?string $thousands, ?string $locale): array
    {
        $decimal = self::filled($decimal);
        $thousands = self::filled($thousands);

        if ($decimal !== null && $thousands !== null) {
            return [$decimal, $thousands];
        }

        [$localeDecimal, $localeThousands] = self::forLocale($locale ?: app()->getLocale());

        if ($decimal !== null) {
            return [$decimal, $decimal === $localeThousands ? $localeDecimal : $localeThousands];
        }

        if ($thousands !== null) {
            return [$thousands === $localeDecimal ? $localeThousands : $localeDecimal, $thousands];
        }

        return [$localeDecimal, $localeThousands];
    }

    /**
     * The separators a locale writes numbers with.
     *
     * Only the symbols are taken from intl, not its formatting: Spanish does
     * not group four-digit numbers there (1234,56), and amounts in a column
     * read better grouped the same way at every size.
     *
     * @return array{0: string, 1: string} [decimal, thousands]
     */
    public static function forLocale(string $locale): array
    {
        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);

            $decimal = $formatter->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);
            $thousands = $formatter->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL);

            if ($decimal !== false && $decimal !== '' && $thousands !== false && $thousands !== '') {
                return [$decimal, $thousands];
            }
        }

        return self::fallbackFor($locale);
    }

    /**
     * The separators of a locale without intl: by its language, English when
     * the language is not listed.
     *
     * @return array{0: string, 1: string} [decimal, thousands]
     */
    public static function fallbackFor(string $locale): array
    {
        $language = strtolower(strtok(str_replace('-', '_', $locale), '_') ?: '');

        return self::FALLBACK[$language] ?? ['.', ','];
    }

    /**
     * Null for "no preference". A space is a real choice, so only the empty
     * string counts as none.
     */
    private static function filled(?string $separator): ?string
    {
        return $separator === null || $separator === '' ? null : $separator;
    }
}
