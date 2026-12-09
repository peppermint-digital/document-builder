<?php

use Peppermint\DocumentBuilder\Data\PageSetup;
use Peppermint\DocumentBuilder\Renderers\DomPdfRenderer;

/**
 * Ein Bild aus dem Baukasten muss aufs Papier.
 *
 * Die Upload-Route legt es auf der Platte ab und gibt eine Adresse zurueck,
 * etwa `https://app.example/storage/document-templates/logo.png`. DomPDF laedt
 * aber nichts aus dem Netz (`isRemoteEnabled` aus, mit Absicht) — das Bild
 * stand im Editor und fehlte im PDF. Der Renderer setzt deshalb fuer
 * bekannte Adressen die Datei ein, aus der sie stammen (#1572, peppermint-connect).
 */
function bildOrdner(): string
{
    $ordner = sys_get_temp_dir().'/db-quellen-'.bin2hex(random_bytes(4));
    mkdir($ordner.'/document-templates', 0777, true);

    // Ein 1x1-PNG, rot.
    file_put_contents(
        $ordner.'/document-templates/logo.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg=='),
    );

    return $ordner;
}

it('setzt fuer eine Adresse des Upload-Speichers die Datei ein', function () {
    $ordner = bildOrdner();
    $renderer = new DomPdfRenderer(lokaleQuellen: ['https://app.example/storage/' => $ordner]);

    $html = $renderer->mitLokalenQuellen('<img src="https://app.example/storage/document-templates/logo.png" alt="">');

    expect($html)->toBe('<img src="'.realpath($ordner.'/document-templates/logo.png').'" alt="">');
});

it('nimmt auch die hostrelative Fassung derselben Adresse', function () {
    $ordner = bildOrdner();
    $renderer = new DomPdfRenderer(lokaleQuellen: ['/storage/' => $ordner]);

    expect($renderer->mitLokalenQuellen("<img src='/storage/document-templates/logo.png'>"))
        ->toContain(realpath($ordner.'/document-templates/logo.png'));
});

it('laesst fremde Adressen, fehlende Dateien und Ausbrueche aus dem Ordner stehen', function () {
    $ordner = bildOrdner();
    $renderer = new DomPdfRenderer(lokaleQuellen: ['/storage/' => $ordner]);

    foreach ([
        '<img src="https://fremd.example/logo.png">',
        '<img src="/storage/document-templates/gibt-es-nicht.png">',
        '<img src="/storage/../../../etc/passwd">',
    ] as $html) {
        expect($renderer->mitLokalenQuellen($html))->toBe($html);
    }
});

it('bringt das Bild wirklich ins PDF', function () {
    $ordner = bildOrdner();
    $html = '<html><body><img src="https://app.example/storage/document-templates/logo.png" style="width:20mm"></body></html>';

    $ohne = (new DomPdfRenderer(chroot: $ordner))->render($html, new PageSetup);
    $mit = (new DomPdfRenderer(chroot: $ordner, lokaleQuellen: ['https://app.example/storage/' => $ordner]))
        ->render($html, new PageSetup);

    expect($ohne)->not->toContain('/Subtype /Image')
        ->and($mit)->toContain('/Subtype /Image');
});

it('liest das Bild auch, wenn der Upload-Ordner ausserhalb des chroot liegt', function () {
    // Forge: `storage` ist ein Symlink aus dem Release heraus.
    $ordner = bildOrdner();
    $html = '<html><body><img src="/storage/document-templates/logo.png" style="width:20mm"></body></html>';

    $pdf = (new DomPdfRenderer(chroot: sys_get_temp_dir().'/anderswo', lokaleQuellen: ['/storage/' => $ordner]))
        ->render($html, new PageSetup);

    expect($pdf)->toContain('/Subtype /Image');
});
