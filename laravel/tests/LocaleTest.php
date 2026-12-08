<?php

use Peppermint\DocumentBuilder\Data\Totals;
use Peppermint\DocumentBuilder\Services\LineItemsRenderer;
use Peppermint\DocumentBuilder\Services\TotalsRenderer;

/**
 * Die Option `locale`: Englisch nur auf Wunsch, ohne Angabe alles wie vorher.
 *
 * Die Gegenproben ohne Option sind der eigentliche Zweck: Jede Anwendung, die
 * das Paket schon benutzt, gibt keine Sprache an und darf nichts merken.
 */
function summen(): Totals
{
    return Totals::fromArray([
        'net' => 100.0,
        'taxes' => [['label' => 'VAT 19 %', 'amount' => 19.0]],
        'gross' => 119.0,
        'currency' => 'EUR',
    ]);
}

describe('Übertrag', function (): void {
    it('heißt auf Englisch am Seitenende carried forward und oben brought forward', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(6), ['page_breaks' => [3], 'locale' => 'en']);

        expect($html)->toMatch('/db-carry-end[^>]*>.*?Carried forward/s')
            ->and($html)->toMatch('/db-carry-start[^>]*>.*?Brought forward/s')
            ->and($html)->not->toContain('Übertrag');
    });

    it('bleibt ohne Angabe deutsch', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(6), ['page_breaks' => [3]]);

        expect(substr_count($html, 'Übertrag'))->toBe(2)
            ->and($html)->not->toContain('forward');
    });

    it('bleibt bei einer unbekannten Sprache deutsch', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(6), ['page_breaks' => [3], 'locale' => 'fr']);

        expect(substr_count($html, 'Übertrag'))->toBe(2);
    });
});

describe('Spaltenköpfe', function (): void {
    it('stehen auf Englisch, wenn keine Spalten übergeben werden', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(1), ['locale' => 'en']);

        foreach (['Item', 'Description', 'Qty', 'Unit', 'Unit price', 'Total'] as $kopf) {
            expect($html)->toContain('>'.$kopf.'</th>');
        }

        expect($html)->not->toContain('Bezeichnung');
    });

    it('bleiben ohne Angabe deutsch', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(1));

        foreach (['Pos.', 'Bezeichnung', 'Menge', 'Einheit', 'Einzelpreis', 'Gesamt'] as $kopf) {
            expect($html)->toContain('>'.$kopf.'</th>');
        }
    });

    it('übergebene Spalten gehen der Sprache vor', function (): void {
        $html = (new LineItemsRenderer)->render(zeilen(1), [
            'locale' => 'en',
            'columns' => [['key' => 'description', 'label' => 'Leistung', 'width' => '100%']],
        ]);

        expect($html)->toContain('>Leistung</th>')
            ->and($html)->not->toContain('Description');
    });

    it('defaultColumns() ohne Angabe ist genau DEFAULT_COLUMNS', function (): void {
        expect(LineItemsRenderer::defaultColumns())->toBe(LineItemsRenderer::DEFAULT_COLUMNS)
            ->and(array_column(LineItemsRenderer::defaultColumns(['locale' => 'en']), 'width'))
            ->toBe(array_column(LineItemsRenderer::DEFAULT_COLUMNS, 'width'));
    });
});

describe('Summenblock', function (): void {
    it('beschriftet auf Englisch Zwischen- und Gesamtsumme', function (): void {
        $labels = array_column((new TotalsRenderer)->rows(summen(), ['locale' => 'en']), 'label');

        expect($labels)->toBe(['Subtotal', 'VAT 19 %', 'Total amount']);
    });

    it('bleibt ohne Angabe deutsch', function (): void {
        $labels = array_column((new TotalsRenderer)->rows(summen()), 'label');

        expect($labels)->toBe(['Zwischensumme', 'VAT 19 %', 'Gesamtbetrag']);
    });

    it('übergebene Beschriftungen gehen der Sprache vor', function (): void {
        $labels = array_column((new TotalsRenderer)->rows(summen(), [
            'locale' => 'en',
            'net_label' => 'Net',
        ]), 'label');

        expect($labels[0])->toBe('Net');
    });
});

describe('Brief (DIN 5008)', function (): void {
    it('setzt Seitenzahl und Dokumentsprache auf Englisch', function (): void {
        $html = builder()->html(offer(), '<p>x</p>', null, ['locale' => 'en']);

        expect($html)->toContain('<html lang="en">')
            ->and($html)->toContain('Page {page} of {total}')
            ->and($html)->not->toContain('Seite {page}');
    });

    it('bleibt ohne Angabe deutsch', function (): void {
        $html = builder()->html(offer(), '<p>x</p>');

        expect($html)->toContain('<html lang="de">')
            ->and($html)->toContain('Seite {page} von {total}');
    });

    it('eine ausdrückliche lang-Angabe geht vor', function (): void {
        $html = builder()->html(offer(), '<p>x</p>', null, ['locale' => 'en', 'lang' => 'en-US']);

        expect($html)->toContain('<html lang="en-US">');
    });
});
