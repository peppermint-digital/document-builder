<?php

use Peppermint\DocumentBuilder\Data\CardCode;
use Peppermint\DocumentBuilder\Renderers\BundledCodeRenderer;

/**
 * Der Code in der Markenfarbe (#1573, peppermint-connect).
 *
 * Eine Farbe ist erlaubt, ein unlesbarer Code nicht: Ist sie zu hell, um sich
 * vom weissen Grund abzuheben, druckt der Code schwarz. Die Grenze ist das
 * Kontrastverhaeltnis 4,5:1 — dieselbe Schwelle wie fuer lesbaren Text.
 */
it('nimmt eine dunkle Farbe als Vordergrund', function () {
    expect((new CardCode('x', color: '#1E3A8A'))->vordergrund())->toBe([30, 58, 138]);
});

it('druckt bei zu heller Farbe schwarz', function () {
    expect((new CardCode('x', color: '#FDE047'))->vordergrund())->toBe([0, 0, 0])
        ->and((new CardCode('x', color: '#FFFFFF'))->vordergrund())->toBe([0, 0, 0]);
});

it('bleibt ohne Farbe schwarz und liest die Kurzform', function () {
    expect((new CardCode('x'))->vordergrund())->toBe([0, 0, 0])
        ->and((new CardCode('x', color: '#000'))->vordergrund())->toBe([0, 0, 0])
        ->and(CardCode::fromArray(['value' => 'x', 'color' => '#1E3A8A'])->color)->toBe('#1E3A8A');
});

it('weist eine Farbe ab, die keine ist', function () {
    new CardCode('x', color: 'red; background: url(x)');
})->throws(InvalidArgumentException::class);

it('malt den QR-Code in der Farbe', function () {
    $uri = (new BundledCodeRenderer)->dataUri(new CardCode('https://example.test/check-in/abc', color: '#1E3A8A', size: 10));
    $bild = imagecreatefromstring(base64_decode(substr($uri, strlen('data:image/png;base64,'))));

    // Die dunkelste Farbe im Bild ist der Code. Die PNG-Palette rundet um
    // ein paar Stufen — verglichen wird deshalb auf Naehe, nicht auf Gleichheit.
    $dunkelste = null;
    for ($x = 0; $x < imagesx($bild); $x++) {
        for ($y = 0; $y < imagesy($bild); $y++) {
            $f = imagecolorsforindex($bild, imagecolorat($bild, $x, $y));
            $rgb = [$f['red'], $f['green'], $f['blue']];
            if ($dunkelste === null || array_sum($rgb) < array_sum($dunkelste)) {
                $dunkelste = $rgb;
            }
        }
    }

    foreach ([30, 58, 138] as $i => $soll) {
        expect(abs($dunkelste[$i] - $soll))->toBeLessThanOrEqual(4);
    }
});
