import type { Locale, PresetName, ZoneName } from './types';

/**
 * Die festen Texte des Editors, die nicht durch GrapesJS laufen — Zonen,
 * Leinwand, Vorschauinhalte, Einstellungen der eigenen Bausteine.
 *
 * Was GrapesJS selbst beschriftet (Panels, Bausteinleiste, Gestaltung), steht
 * in `i18n.ts`: dort muss es in der init-Konfiguration stehen.
 *
 * Englisch ist gegen Deutsch typisiert — ein fehlender Schluessel oder eine
 * Funktion mit anderen Parametern bricht die Typpruefung.
 */
const de = {
    zonen: {
        din5008: { header: 'Briefkopf', body: 'Inhalt', footer: 'Fußzeile' },
        card: { header: 'Kartenkopf', body: 'Karteninhalt', footer: 'Kartenfuß' },
    } satisfies Record<PresetName, Record<ZoneName, string>>,
    leinwand: {
        anschriftfeld: 'Anschriftfeld — vom Dokument gefüllt',
        informationsblock: 'Informationsblock',
        betreff: 'Betreff — vom Dokument gefüllt',
        briefkopfLeer: 'Briefkopf — hier Bausteine ablegen',
        fusszeileLeer: 'Fußzeile — hier Bausteine ablegen',
        kartenkopfLeer: 'Kartenkopf — hier Bausteine ablegen',
        kartenfussLeer: 'Kartenfuß — hier Bausteine ablegen',
    },
    spalten: {
        position: 'Pos.',
        description: 'Bezeichnung',
        quantity: 'Menge',
        unit: 'Einheit',
        unit_price: 'Einzelpreis',
        total: 'Gesamt',
    } as Record<string, string>,
    starter: {
        brief: {
            anrede: 'Sehr geehrte Damen und Herren,',
            einleitung: 'vielen Dank für Ihre Anfrage. Gern unterbreiten wir Ihnen folgendes Angebot.',
            schluss: 'Wir freuen uns auf Ihre Rückmeldung.',
        },
        text: 'Text bearbeiten …',
        ueberschrift: 'Überschrift',
        linkeSpalte: 'Linke Spalte',
        rechteSpalte: 'Rechte Spalte',
    },
    komponenten: {
        positionstabelle: 'Positionstabelle',
        summenblock: 'Summenblock',
        seitenumbruch: 'Seitenumbruch',
        abstand: 'Abstand',
        hoehe: 'Höhe',
        zeilengruppe: 'Zeilengruppe',
        gruppe: 'Gruppe',
        gruppePlatzhalter: 'z. B. workshops — leer: alle Zeilen',
        gruppenUeberschrift: (gruppe: string) => `Überschrift der Gruppe „${gruppe}"`,
        code: 'Code',
        codeDerKarte: 'Code der Karte',
        codeMitSchluessel: (schluessel: string) => `Code „${schluessel}"`,
        codePlatzhalter: 'leer: Hauptcode der Karte',
        bild: 'Bild',
        bildMitSchluessel: (schluessel: string) => `Bild „${schluessel}"`,
        bildPlatzhalter: 'z. B. logo',
        schluessel: 'Schlüssel',
    },
    beispiel: {
        positionen: [
            {
                position: '1',
                description: 'Digitaldruck, 4/4-farbig',
                note: '135 g/m² Bilderdruck matt',
                quantity: '2,00',
                unit: 'Stk',
                unit_price: '12,50 €',
                total: '25,00 €',
            },
            {
                position: '2',
                description: 'Weiterverarbeitung, Rückenheftung',
                note: '',
                quantity: '1,00',
                unit: 'Pau',
                unit_price: '48,00 €',
                total: '48,00 €',
            },
        ] as Array<Record<string, string>>,
        summen: {
            netto: ['Zwischensumme', '73,00 €'],
            steuer: ['zzgl. 19 % USt.', '13,87 €'],
            brutto: ['Gesamtbetrag', '86,87 €'],
        } as Record<'netto' | 'steuer' | 'brutto', [string, string]>,
        programm: [
            ['KI im Mittelstand', '10:30 Uhr'],
            ['Datenschutz in der Praxis', '14:00 Uhr'],
        ] as Array<[string, string]>,
    },
    platzhalter: {
        auswahl: 'Platzhalter',
        einfuegen: (label: string) => `${label} einfügen`,
    },
    meldungen: {
        einePositionstabelle: 'Eine Positionstabelle je Dokument.',
        einSummenblock: 'Einen Summenblock je Dokument.',
        uploadFehlgeschlagen: 'Bild konnte nicht hochgeladen werden.',
        keinUploadHandler: 'Kein Upload-Handler konfiguriert.',
    },
};

const en: typeof de = {
    zonen: {
        din5008: { header: 'Letterhead', body: 'Content', footer: 'Footer' },
        card: { header: 'Card header', body: 'Card content', footer: 'Card footer' },
    },
    leinwand: {
        // Ohne Apostroph: die Texte stehen in CSS-Strings mit einfachen
        // Anfuehrungszeichen.
        anschriftfeld: 'Address field — filled by the document',
        informationsblock: 'Information block',
        betreff: 'Subject — filled by the document',
        briefkopfLeer: 'Letterhead — drop blocks here',
        fusszeileLeer: 'Footer — drop blocks here',
        kartenkopfLeer: 'Card header — drop blocks here',
        kartenfussLeer: 'Card footer — drop blocks here',
    },
    // Dieselben Woerter wie `Support\Labels` auf der PHP-Seite.
    spalten: {
        position: 'Item',
        description: 'Description',
        quantity: 'Qty',
        unit: 'Unit',
        unit_price: 'Unit price',
        total: 'Total',
    },
    starter: {
        brief: {
            anrede: 'Dear Sir or Madam,',
            einleitung: 'Thank you for your inquiry. We are pleased to submit the following offer.',
            schluss: 'We look forward to hearing from you.',
        },
        text: 'Edit text …',
        ueberschrift: 'Heading',
        linkeSpalte: 'Left column',
        rechteSpalte: 'Right column',
    },
    komponenten: {
        positionstabelle: 'Line items',
        summenblock: 'Totals',
        seitenumbruch: 'Page break',
        abstand: 'Spacer',
        hoehe: 'Height',
        zeilengruppe: 'Row group',
        gruppe: 'Group',
        gruppePlatzhalter: 'e.g. workshops — empty: all rows',
        gruppenUeberschrift: (gruppe: string) => `Heading of group "${gruppe}"`,
        code: 'Code',
        codeDerKarte: 'Card code',
        codeMitSchluessel: (schluessel: string) => `Code "${schluessel}"`,
        codePlatzhalter: 'empty: main code of the card',
        bild: 'Image',
        bildMitSchluessel: (schluessel: string) => `Image "${schluessel}"`,
        bildPlatzhalter: 'e.g. logo',
        schluessel: 'Key',
    },
    beispiel: {
        positionen: [
            {
                position: '1',
                description: 'Digital printing, 4/4 color',
                note: '135 g/m² matte coated paper',
                quantity: '2.00',
                unit: 'pcs',
                unit_price: '€12.50',
                total: '€25.00',
            },
            {
                position: '2',
                description: 'Finishing, saddle stitching',
                note: '',
                quantity: '1.00',
                unit: 'flat',
                unit_price: '€48.00',
                total: '€48.00',
            },
        ],
        summen: {
            netto: ['Subtotal', '€73.00'],
            steuer: ['plus 19% VAT', '€13.87'],
            brutto: ['Total amount', '€86.87'],
        },
        programm: [
            ['AI for mid-sized companies', '10:30 AM'],
            ['Data protection in practice', '2:00 PM'],
        ],
    },
    platzhalter: {
        auswahl: 'Placeholder',
        einfuegen: (label: string) => `Insert ${label.toLowerCase()}`,
    },
    meldungen: {
        einePositionstabelle: 'Only one line item table per document.',
        einSummenblock: 'Only one totals block per document.',
        uploadFehlgeschlagen: 'The image could not be uploaded.',
        keinUploadHandler: 'No upload handler configured.',
    },
};

export type Texte = typeof de;

/** Die Texte einer Sprache. Alles ausser `en` ist Deutsch — wie vorher. */
export function texte(locale: Locale = 'de'): Texte {
    return locale === 'en' ? en : de;
}
