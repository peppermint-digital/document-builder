/**
 * Bug #1572 (peppermint-connect): Ein Logo im Kartenkopf eines Tickets war nach
 * dem Speichern weg.
 *
 * Zwei Luecken im Paket trugen dazu bei:
 *
 * 1. Die Karte zeigt im Editor drei Zonen — Kartenkopf, Karteninhalt,
 *    Kartenfuss —, das Karten-Preset in PHP kennt aber nur EINEN Rumpf.
 *    `getHtml()` gab nur die mittlere Zone heraus; was in Kopf oder Fuss lag,
 *    kam nie aufs Papier und nach dem Neuladen nicht zurueck.
 * 2. Ein Bild, das auf die Leinwand gezogen wird, laedt GrapesJS ueber
 *    `uploadFile` hoch und wartet auf den Rueckruf mit der Adresse. Der kam
 *    nie — das Bild blieb ohne `src`.
 */
import { strict as assert } from 'node:assert';
import { describe, it } from 'node:test';

import { bildHochladen, druckHtml, leinwandCss, startInhalte } from './.bundle/kern.mjs';

describe('Druck-HTML je Preset', () => {
    const zonen = {
        header: '<img src="/storage/logo.png">',
        body: '<p>{{ title }}</p>',
        footer: '<p>Fuss</p>',
    };

    it('nimmt bei der Karte Kopf, Inhalt und Fuss in dieser Reihenfolge', () => {
        assert.equal(
            druckHtml('card', zonen, ''),
            '<img src="/storage/logo.png"><p>{{ title }}</p><p>Fuss</p>',
        );
    });

    it('setzt eigene Stilregeln genau einmal davor', () => {
        assert.equal(
            druckHtml('card', zonen, '.x{color:red}'),
            '<style>.x{color:red}</style><img src="/storage/logo.png"><p>{{ title }}</p><p>Fuss</p>',
        );
    });

    it('laesst beim Blatt Briefkopf und Fusszeile beim Preset', () => {
        // DIN 5008 setzt Kopf und Fuss selbst an feste Stellen — sie in den
        // Rumpf zu kippen druckte sie doppelt.
        assert.equal(druckHtml('din5008', zonen, ''), '<p>{{ title }}</p>');
    });
});

describe('Bild-Upload', () => {
    function editorDoppel() {
        const hinzugefuegt = [];
        const protokoll = [];

        return {
            editor: {
                AssetManager: { add: (urls) => hinzugefuegt.push(...urls) },
                log: (meldung, optionen) => protokoll.push([meldung, optionen]),
            },
            hinzugefuegt,
            protokoll,
        };
    }

    const datei = { name: 'logo.png', type: 'image/png' };

    it('gibt die Adresse an GrapesJS zurueck, damit das abgelegte Bild sie bekommt', async () => {
        const { editor, hinzugefuegt } = editorDoppel();
        let antwort = null;

        await bildHochladen(
            editor,
            { dataTransfer: { files: [datei] } },
            async () => '/storage/document-templates/logo.png',
            'Fehler',
            (res) => (antwort = res),
        );

        assert.deepEqual(antwort, { data: ['/storage/document-templates/logo.png'] });
        assert.deepEqual(hinzugefuegt, ['/storage/document-templates/logo.png']);
    });

    it('nimmt auch die Dateiauswahl des Asset-Managers', async () => {
        const { editor, hinzugefuegt } = editorDoppel();

        await bildHochladen(editor, { target: { files: [datei] } }, async () => '/a.png', 'Fehler');

        assert.deepEqual(hinzugefuegt, ['/a.png']);
    });

    it('meldet einen Fehlschlag, statt still nichts zu tun', async () => {
        const { editor, hinzugefuegt, protokoll } = editorDoppel();
        let antwort = 'unberuehrt';

        await bildHochladen(
            editor,
            { dataTransfer: { files: [datei] } },
            async () => {
                throw new Error('Das Bild ist zu gross.');
            },
            'Fehler',
            (res) => (antwort = res),
        );

        assert.equal(antwort, 'unberuehrt');
        assert.deepEqual(hinzugefuegt, []);
        assert.equal(protokoll[0][0], 'Das Bild ist zu gross.');
    });
});

describe('Startinhalt (#1573)', () => {
    const starter = '<p>{{ title }}</p>';

    it('nimmt die Vorbelegung des Gastgebers vor dem Paket-Starter', () => {
        // Das Produkt gab sein Standard-Ticket mit, der Editor zeigte trotzdem
        // nur Titel, Untertitel und Code.
        assert.deepEqual(
            startInhalte(null, { header: '<p>Kopf</p>', body: '<p>Standard</p>', footer: '<p>Fuss</p>' }, starter),
            { header: '<p>Kopf</p>', body: '<p>Standard</p>', footer: '<p>Fuss</p>' },
        );
    });

    it('laesst einen gespeicherten Stand vor jeder Vorbelegung', () => {
        assert.deepEqual(
            startInhalte({ header: '', body: '<p>Eigen</p>', footer: '' }, { header: '<p>Kopf</p>', body: '<p>Standard</p>' }, starter),
            { header: '', body: '<p>Eigen</p>', footer: '' },
        );
    });

    it('liest die alte Einfeld-Fassung als Rumpf', () => {
        assert.equal(startInhalte({ html: '<p>Alt</p>' }, {}, starter).body, '<p>Alt</p>');
    });

    it('faellt ohne alles auf den Starter zurueck', () => {
        assert.deepEqual(startInhalte(null, {}, starter), { header: '', body: starter, footer: '' });
    });
});

describe('Leinwand-Stile des Gastgebers', () => {
    it('haengt eigene Regeln hinter die des Geruests', () => {
        assert.equal(leinwandCss('.a{}', '.kopf{background:#123456}'), '.a{}\n.kopf{background:#123456}');
    });

    it('laesst das Geruest ohne Zusatz unveraendert', () => {
        assert.equal(leinwandCss('.a{}', undefined), '.a{}');
        assert.equal(leinwandCss('.a{}', '  '), '.a{}');
    });
});
