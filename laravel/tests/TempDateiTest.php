<?php

use Peppermint\DocumentBuilder\DocumentBuilder;
use Peppermint\DocumentBuilder\Presets\Din5008Preset;
use Peppermint\DocumentBuilder\Renderers\DomPdfRenderer;
use Peppermint\DocumentBuilder\Services\LineItemsRenderer;
use Peppermint\DocumentBuilder\Services\PdftotextPageAnalyzer;
use Peppermint\DocumentBuilder\Services\PlaceholderRenderer;
use Peppermint\DocumentBuilder\Services\TotalsRenderer;

/**
 * Der Analyzer darf nichts in `sys_get_temp_dir()` liegen lassen.
 *
 * Am 01.11.2026 lagen auf dem Produktionshost 94.000 Dateien `db-carry-*` mit
 * null Byte, und die Inodes von `/tmp` waren zu 100 % belegt — bei 32 GB
 * freiem Platz. Jeder Schreibzugriff nach `/tmp` scheiterte mit ENOSPC,
 * während `df -h` unauffällig aussah.
 *
 * Ursache war ein `.pdf`, das an das Ergebnis von `tempnam()` angehängt wurde:
 * `tempnam()` LEGT die Datei an, der Code schrieb danach in eine zweite und
 * räumte am Ende nur diese weg. Der `finally`-Block sah dabei vollständig aus.
 *
 * Gezählt wird deshalb das Verzeichnis, nicht der Rückgabewert: Ein Test gegen
 * das Ergebnis der Methode hätte den Fehler nie gesehen — das Ergebnis war die
 * ganze Zeit richtig.
 */

/**
 * Ein echtes PDF zum Hineinsehen.
 *
 * Eigener Name und eigener Bauer, obwohl `builder()` nebenan dasselbe tut:
 * Pest laedt alle Testdateien in EINEN Prozess, und ein Helfer auf oberster
 * Ebene gehoert deshalb der Datei, die ihn braucht — sonst laeuft diese Datei
 * allein nicht.
 */
function tempDateiProbePdf(): string
{
    return (new DocumentBuilder(
        preset: new Din5008Preset,
        renderer: new DomPdfRenderer,
        placeholders: new PlaceholderRenderer,
        lineItems: new LineItemsRenderer,
        totals: new TotalsRenderer,
    ))->pdf(offer(), '{{ line_items }}');
}

/** Wie viele `db-carry-*` gerade im Temp-Verzeichnis liegen. */
function dbCarryDateien(): array
{
    return glob(rtrim(sys_get_temp_dir(), '/').'/db-carry-*') ?: [];
}

beforeEach(function (): void {
    if (trim((string) shell_exec('command -v pdftotext')) === '') {
        test()->markTestSkipped('pdftotext (poppler-utils) nicht verfügbar.');
    }
});

it('laesst nach einem Durchlauf keine Datei im Temp-Verzeichnis zurueck', function (): void {
    $vorher = dbCarryDateien();

    (new PdftotextPageAnalyzer)->pagesByPosition(tempDateiProbePdf(), ['1']);

    expect(array_diff(dbCarryDateien(), $vorher))->toBe([]);
});

it('raeumt auch dann auf, wenn pdftotext gar nicht erreichbar ist', function (): void {
    // Der Weg, auf dem das Leck am haeufigsten entstand: Die Datei wird
    // angelegt und beschrieben, der Aufruf scheitert, und der Rueckgabewert
    // ist `null` — ein Ergebnis, das wie „nichts passiert" aussieht.
    $vorher = dbCarryDateien();

    $ergebnis = (new PdftotextPageAnalyzer(binary: '/bin/true'))
        ->pagesByPosition('%PDF-1.4 kein echtes PDF', ['1']);

    expect($ergebnis)->toBeNull()
        ->and(array_diff(dbCarryDateien(), $vorher))->toBe([]);
});

it('uebergibt pdftotext eine Datei ohne Endung — die Endung braucht es nicht', function (): void {
    // Die Behebung besteht genau darin, kein `.pdf` anzuhaengen. Das traegt
    // nur, wenn `pdftotext` die Datei an ihrem Inhalt erkennt; sonst waere der
    // Uebertrag still verschwunden und die Belege haetten weiter gestimmt.
    $pdf = tempDateiProbePdf();

    $ohneEndung = tempnam(sys_get_temp_dir(), 'db-probe-');
    file_put_contents($ohneEndung, $pdf);

    try {
        $text = (string) shell_exec('pdftotext -layout '.escapeshellarg($ohneEndung).' - 2>/dev/null');
    } finally {
        @unlink($ohneEndung);
    }

    expect($text)->toContain('Digitaldruck');
});
