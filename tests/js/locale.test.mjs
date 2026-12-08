/**
 * Die Option `locale` im Editor: Englisch nur auf Wunsch, ohne Angabe Deutsch.
 *
 * Die Gegenproben ohne Angabe sind der eigentliche Zweck — jede Anwendung, die
 * den Editor schon benutzt, gibt keine Sprache an und darf nichts merken.
 */
import { strict as assert } from 'node:assert';
import { describe, it } from 'node:test';

import {
    buildZones,
    canvasCss,
    CARD_DEFAULT,
    cardCanvasCss,
    cardPreset,
    DEFAULT_COLUMNS,
    defaultColumns,
    DIN_5008,
    din5008Preset,
    locales,
    registerBlocks,
    registerCardBlocks,
    registerCardComponents,
    registerComponents,
    skeletonHtml,
    zonenBenennen,
} from './.bundle/kern.mjs';

/** Ein Editor-Doppel, das nur mitschreibt, was registriert wird. */
function doppel() {
    const typen = {};
    const bausteine = {};
    const editor = {
        Components: { addType: (name, def) => (typen[name] = def.model.defaults) },
        BlockManager: { add: (id, def) => (bausteine[id] = def) },
    };

    return { editor, typen, bausteine };
}

/** Alle Texte eines Komponentenbaums, flach. */
function texteVon(knoten) {
    if (Array.isArray(knoten)) {
        return knoten.flatMap(texteVon);
    }

    if (!knoten || typeof knoten !== 'object') {
        return [];
    }

    return [
        ...(knoten.type === 'textnode' ? [knoten.content] : []),
        ...(typeof knoten.components === 'string' ? [knoten.components] : texteVon(knoten.components)),
    ];
}

describe('Zonen', () => {
    it('heissen auf Englisch englisch', () => {
        assert.match(buildZones({}, 'din5008', 'en'), /data-gjs-name="Letterhead"/);
        assert.match(buildZones({}, 'card', 'en'), /data-gjs-name="Card footer"/);
    });

    it('bleiben ohne Angabe deutsch', () => {
        assert.match(buildZones({}), /data-gjs-name="Briefkopf"/);
        assert.match(buildZones({}, 'card'), /data-gjs-name="Kartenfuß"/);
    });

    it('geben in beiden Sprachen dieselben Behaelter aus', () => {
        const ohneNamen = (html) => html.replace(/ data-gjs-name="[^"]*"/g, '');

        assert.equal(ohneNamen(buildZones({ body: '<p>x</p>' }, 'din5008', 'en')), ohneNamen(buildZones({ body: '<p>x</p>' })));
    });
});

describe('Leinwand', () => {
    it('beschriftet Brief und Karte auf Englisch', () => {
        const brief = canvasCss(DIN_5008, {}, 'en');
        const karte = cardCanvasCss(CARD_DEFAULT, {}, 'en');

        for (const text of ['Address field — filled by the document', 'Information block', 'Letterhead — drop blocks here', 'Footer — drop blocks here']) {
            assert.ok(brief.includes(text), `${text} fehlt`);
        }
        assert.ok(karte.includes('Card header — drop blocks here'));
        assert.ok(!/ablegen|gefüllt|Informationsblock/.test(brief + karte), 'deutscher Rest auf der englischen Leinwand');
        assert.match(skeletonHtml({}, 'en'), /Subject — filled by the document/);
    });

    it('bleibt ohne Angabe deutsch', () => {
        assert.ok(canvasCss(DIN_5008).includes('Briefkopf — hier Bausteine ablegen'));
        assert.ok(canvasCss(DIN_5008).includes('Anschriftfeld — vom Dokument gefüllt'));
        assert.ok(cardCanvasCss(CARD_DEFAULT).includes('Kartenfuß — hier Bausteine ablegen'));
        assert.match(skeletonHtml(), /Betreff — vom Dokument gefüllt/);
    });

    it('nimmt einen echten Betreff in jeder Sprache unveraendert', () => {
        assert.match(skeletonHtml({ subject: 'Rechnung 42' }, 'en'), /Rechnung 42/);
    });
});

describe('Startinhalt einer frischen Vorlage', () => {
    it('ist auf Englisch englisch und behaelt Tabelle und Summenblock', () => {
        const body = din5008Preset(DIN_5008, 'en').starterBody();

        assert.match(body, /Dear Sir or Madam,/);
        assert.match(body, /data-db-block="line-items"/);
        assert.match(body, /data-db-block="totals"/);
    });

    it('bleibt ohne Angabe deutsch', () => {
        assert.match(din5008Preset().starterBody(), /Sehr geehrte Damen und Herren,/);
    });

    it('auf der Karte ist er sprachfrei — nur Platzhalter', () => {
        assert.equal(cardPreset(CARD_DEFAULT, 'en').starterBody(), cardPreset().starterBody());
    });
});

describe('Spaltenkoepfe', () => {
    it('stehen auf Englisch wie im PDF', () => {
        assert.deepEqual(
            defaultColumns('en').map((c) => c.label),
            ['Item', 'Description', 'Qty', 'Unit', 'Unit price', 'Total'],
        );
    });

    it('sind ohne Angabe genau DEFAULT_COLUMNS', () => {
        assert.deepEqual(defaultColumns(), DEFAULT_COLUMNS);
        assert.equal(DEFAULT_COLUMNS[1].label, 'Bezeichnung');
    });
});

describe('Komponenten des Briefs', () => {
    it('heissen, beschriften und fuellen die Vorschau auf Englisch', () => {
        const { editor, typen } = doppel();
        registerComponents(editor, defaultColumns('en'), 'en');

        assert.equal(typen['db-line-items'].name, 'Line items');
        assert.equal(typen['db-totals'].name, 'Totals');
        assert.equal(typen['db-page-break'].name, 'Page break');
        assert.equal(typen['db-spacer'].traits[0].label, 'Height');
        assert.deepEqual(
            typen['db-line-items'].traits.map((t) => t.label),
            ['Item', 'Description', 'Qty', 'Unit', 'Unit price', 'Total'],
        );
        assert.deepEqual(texteVon(typen['db-totals'].components).filter((t) => /[a-z]/i.test(t)), ['Subtotal', 'plus 19% VAT', 'Total amount']);
    });

    it('bleiben ohne Angabe deutsch', () => {
        const { editor, typen } = doppel();
        registerComponents(editor, DEFAULT_COLUMNS);

        assert.equal(typen['db-line-items'].name, 'Positionstabelle');
        assert.equal(typen['db-spacer'].traits[0].label, 'Höhe');
        assert.deepEqual(texteVon(typen['db-totals'].components).filter((t) => /[a-z]/i.test(t)), ['Zwischensumme', 'zzgl. 19 % USt.', 'Gesamtbetrag']);
    });

    it('nehmen ohne Spalten die Vorgabe in der Sprache', () => {
        const { editor, typen } = doppel();
        registerComponents(editor, [], 'en');

        assert.equal(typen['db-line-items'].traits[1].label, 'Description');
    });
});

describe('Komponenten der Karte', () => {
    it('heissen und beschriften auf Englisch', () => {
        const { editor, typen } = doppel();
        registerCardComponents(editor, 'en');

        assert.equal(typen['db-card-rows'].name, 'Row group');
        assert.equal(typen['db-card-rows'].traits[0].label, 'Group');
        assert.equal(typen['db-card-rows'].traits[0].placeholder, 'e.g. workshops — empty: all rows');
        assert.equal(typen['db-card-code'].traits[0].label, 'Key');
        assert.equal(typen['db-card-image'].name, 'Image');
    });

    it('bleiben ohne Angabe deutsch', () => {
        const { editor, typen } = doppel();
        registerCardComponents(editor);

        assert.equal(typen['db-card-rows'].name, 'Zeilengruppe');
        assert.equal(typen['db-card-code'].traits[0].label, 'Schlüssel');
    });
});

describe('Bausteine', () => {
    it('beginnen auf Englisch mit englischem Text', () => {
        const { editor, bausteine } = doppel();
        registerBlocks(editor, 'en');

        assert.equal(bausteine['db-text'].content.content, 'Edit text …');
        assert.equal(bausteine['db-heading'].content.content, 'Heading');
        assert.match(bausteine['db-columns-2'].content, /Left column.*Right column/);
    });

    it('beginnen ohne Angabe deutsch', () => {
        const { editor, bausteine } = doppel();
        registerBlocks(editor);

        assert.equal(bausteine['db-text'].content.content, 'Text bearbeiten …');
        assert.match(bausteine['db-columns-2'].content, /Linke Spalte/);
    });

    it('haben in beiden Sprachen einen Namen in der Leiste', () => {
        const brief = doppel();
        const karte = doppel();
        registerBlocks(brief.editor);
        registerCardBlocks(karte.editor);

        for (const id of [...Object.keys(brief.bausteine), ...Object.keys(karte.bausteine)]) {
            for (const sprache of ['de', 'en']) {
                assert.ok(locales[sprache].blockManager.labels[id], `${id} ohne ${sprache}-Namen`);
            }
        }

        for (const kategorie of ['content', 'document', 'layout', 'card']) {
            assert.ok(locales.en.blockManager.categories[kategorie], `Kategorie ${kategorie} ohne Namen`);
        }
    });
});

describe('Zonen eines geladenen Projekts', () => {
    /** Drei Zonen, wie sie aus gespeicherten Projektdaten kommen — mit Namen. */
    function geladen(namen) {
        const gesetzt = [];
        const zonen = Object.entries(namen).map(([zone, name]) => ({
            getAttributes: () => ({ 'data-db-zone': zone }),
            getName: () => name,
            set: (feld, wert) => gesetzt.push([zone, feld, wert]),
        }));
        const editor = { Components: { getWrapper: () => ({ findType: () => zonen }) } };

        return { editor, gesetzt };
    }

    it('benennt deutsch gespeicherte Zonen im englischen Editor um', () => {
        const { editor, gesetzt } = geladen({ header: 'Briefkopf', body: 'Inhalt', footer: 'Fußzeile' });
        zonenBenennen(editor, 'din5008', 'en');

        assert.deepEqual(gesetzt, [
            ['header', 'name', 'Letterhead'],
            ['body', 'name', 'Content'],
            ['footer', 'name', 'Footer'],
        ]);
    });

    it('fasst ohne Angabe deutsch gespeicherte Zonen nicht an', () => {
        const { editor, gesetzt } = geladen({ header: 'Briefkopf', body: 'Inhalt', footer: 'Fußzeile' });
        zonenBenennen(editor);

        assert.deepEqual(gesetzt, []);
    });
});
