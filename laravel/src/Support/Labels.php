<?php

namespace Peppermint\DocumentBuilder\Support;

/**
 * The fixed wording the package prints on its own, in German and English.
 *
 * Chosen by the `locale` option (`de` or `en`). Anything else — and no option
 * at all — means German, so a host that never passes a locale prints exactly
 * what it printed before the option existed.
 *
 * Only the package's own defaults live here. A label the host passes
 * explicitly (`net_label`, `columns`, `page_number_format` …) still wins.
 */
final class Labels
{
    public const LOCALES = ['de', 'en'];

    /**
     * @var array<string, array<string, string>>
     */
    private const TEXTE = [
        'de' => [
            // Deutsch nennt beide Zeilen gleich; Englisch unterscheidet das
            // Seitenende (carried forward) vom Seitenanfang (brought forward).
            'carried_forward' => 'Übertrag',
            'brought_forward' => 'Übertrag',
            'net' => 'Zwischensumme',
            'gross' => 'Gesamtbetrag',
            'page_number_format' => 'Seite {page} von {total}',
            'column.position' => 'Pos.',
            'column.description' => 'Bezeichnung',
            'column.quantity' => 'Menge',
            'column.unit' => 'Einheit',
            'column.unit_price' => 'Einzelpreis',
            'column.total' => 'Gesamt',
        ],
        'en' => [
            'carried_forward' => 'Carried forward',
            'brought_forward' => 'Brought forward',
            'net' => 'Subtotal',
            'gross' => 'Total amount',
            'page_number_format' => 'Page {page} of {total}',
            'column.position' => 'Item',
            'column.description' => 'Description',
            'column.quantity' => 'Qty',
            'column.unit' => 'Unit',
            'column.unit_price' => 'Unit price',
            'column.total' => 'Total',
        ],
    ];

    /**
     * The locale the options ask for, falling back to German.
     *
     * @param  array<string, mixed>  $options
     */
    public static function locale(array $options): string
    {
        $locale = $options['locale'] ?? null;

        return is_string($locale) && in_array($locale, self::LOCALES, true) ? $locale : 'de';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public static function get(string $key, array $options): string
    {
        return self::TEXTE[self::locale($options)][$key];
    }
}
