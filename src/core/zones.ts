import type { Component, Editor } from 'grapesjs';

import { texte } from './texte';
import type { Locale, PresetName, ZoneName } from './types';

export const ZONE_TYPE = 'db-zone';

/** Reihenfolge im Canvas — sie bestimmt auch die Reihenfolge im Ebenenbaum. */
export const ZONES: ZoneName[] = ['header', 'body', 'footer'];

/**
 * Die drei Bereiche des Blattes als feste, nicht löschbare Behälter.
 *
 * Ihre Position und Höhe gehören dem Preset — verschieben lässt sich hier
 * nichts. Was hineinkommt, bestimmt die Vorlage. Genau diese Trennung ist der
 * Grund, warum der Baukasten auf einer Rechnung verantwortbar ist.
 */
export function registerZones(editor: Editor): void {
    editor.Components.addType(ZONE_TYPE, {
        isComponent: (el: HTMLElement) => {
            const zone = el?.getAttribute?.('data-db-zone');

            return zone ? { type: ZONE_TYPE, zone } : undefined;
        },
        model: {
            defaults: {
                tagName: 'div',
                droppable: true,
                draggable: false,
                removable: false,
                copyable: false,
                selectable: false,
                hoverable: false,
                // Im Ebenenbaum sichtbar zu lassen ist der einzige Weg, eine
                // leere Zone gezielt anzusteuern.
                layerable: true,
            },
        },
    });
}

/**
 * Baut die drei Zonen mit dem übergebenen Inhalt auf.
 *
 * @param contents HTML je Zone; fehlende Zonen bleiben leer.
 * @param preset Bestimmt die Beschriftung im Ebenenbaum. Der Aufbau ist
 *               derselbe, die Begriffe sind es nicht: „Briefkopf" auf einem
 *               Namensschild waere schlicht falsch.
 * @param locale Sprache dieser Beschriftung.
 */
export function buildZones(
    contents: Partial<Record<ZoneName, string>>,
    preset: PresetName = 'din5008',
    locale: Locale = 'de',
): string {
    const labels = zonenNamen(preset, locale);

    return ZONES.map((zone) => {
        const inner = contents[zone] ?? '';

        return (
            `<div data-db-zone="${zone}" class="db-zone db-zone-${zone}" data-gjs-name="${labels[zone]}">` +
            inner +
            '</div>'
        );
    }).join('');
}

function zonenNamen(preset: PresetName, locale: Locale): Record<ZoneName, string> {
    const zonen = texte(locale).zonen;

    return zonen[preset] ?? zonen.din5008;
}

/**
 * Benennt die Zonen eines geladenen Projekts in der Sprache des Editors.
 *
 * Der Name steht in den gespeicherten Projektdaten — eine Vorlage, die im
 * deutschen Editor gespeichert wurde, hiesse im englischen sonst weiter
 * „Briefkopf". Gesetzt wird nur, was abweicht: Bei gleicher Sprache bleibt
 * das Laden, was es war.
 */
export function zonenBenennen(editor: Editor, preset: PresetName = 'din5008', locale: Locale = 'de'): void {
    const labels = zonenNamen(preset, locale);

    for (const zone of ZONES) {
        const container = findZone(editor, zone);

        if (container && container.getName() !== labels[zone]) {
            container.set('name', labels[zone]);
        }
    }
}

/**
 * Das HTML, das der Server druckt.
 *
 * Beim Blatt nur der Rumpf: Briefkopf und Fusszeile setzt das DIN-Preset
 * selbst an feste Stellen. Die Karte dagegen kennt in PHP nur EINEN Rumpf —
 * dort gehoeren Kartenkopf, -inhalt und -fuss hintereinander hinein, sonst
 * zeigt der Editor zwei Zonen, deren Inhalt nie aufs Papier kommt (#1572).
 *
 * Eigene Stilregeln stehen genau einmal vorn; alle Zonen landen im selben
 * Dokument.
 */
export function druckHtml(preset: PresetName, zonen: Record<ZoneName, string>, css: string): string {
    const html = preset === 'card' ? ZONES.map((zone) => zonen[zone]).join('') : zonen.body;
    const regeln = css.trim();

    return regeln === '' ? html : `<style>${regeln}</style>${html}`;
}

/** Der Behälter einer Zone, oder `undefined` wenn er noch nicht steht. */
export function findZone(editor: Editor, zone: ZoneName): Component | undefined {
    return editor.Components.getWrapper()
        ?.findType(ZONE_TYPE)
        ?.find((component) => component.getAttributes()['data-db-zone'] === zone);
}

/**
 * Der Inhalt einer Zone als HTML — ohne den Behälter selbst, denn der gehört
 * dem Preset und nicht dem gespeicherten Design.
 */
export function zoneHtml(editor: Editor, zone: ZoneName): string {
    const container = findZone(editor, zone);

    if (!container) {
        return '';
    }

    return container
        .components()
        .map((child: Component) => child.toHTML())
        .join('')
        .trim();
}
