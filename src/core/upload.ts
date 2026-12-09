/**
 * Ein Bild hochladen — der eine Weg fuer Dateiauswahl und Ablegen auf der Leinwand.
 *
 * GrapesJS ruft `uploadFile` an zwei Stellen: aus dem Asset-Manager (dort
 * genuegt, das Bild der Liste hinzuzufuegen) und fuer ein Bild, das direkt auf
 * die Leinwand gezogen wurde. Im zweiten Fall wartet die Bild-Komponente auf
 * den Rueckruf mit `{ data: [url] }` und setzt erst daraus ihre `src`. Ohne
 * den Rueckruf blieb sie leer — das Bild war scheinbar eingefuegt und nach
 * dem Speichern verschwunden.
 *
 * Bewusst ohne GrapesJS-Import: so laesst sich der Weg in Node pruefen.
 */

/** Das, was GrapesJS als Ereignis hereinreicht — Ablegen oder Dateiauswahl. */
export interface UploadEreignis {
    dataTransfer?: { files?: ArrayLike<File> | null } | null;
    target?: unknown;
}

/** Der Teil des Editors, den der Upload braucht. */
export interface UploadEditor {
    AssetManager: { add: (urls: string[]) => unknown };
    log: (meldung: string, optionen: { level: string }) => unknown;
}

export async function bildHochladen(
    editor: UploadEditor,
    ereignis: UploadEreignis,
    onUploadImage: (file: File) => Promise<string>,
    fehlermeldung: string,
    rueckruf?: (antwort: { data: string[] }) => void,
): Promise<void> {
    const auswahl = ereignis.target as { files?: ArrayLike<File> | null } | null | undefined;
    const files = ereignis.dataTransfer?.files ?? auswahl?.files;

    if (!files?.length) {
        return;
    }

    try {
        const urls = await Promise.all(Array.from(files).map((file) => onUploadImage(file)));
        editor.AssetManager.add(urls);
        rueckruf?.({ data: urls });
    } catch (error: unknown) {
        editor.log(error instanceof Error ? error.message : fehlermeldung, { level: 'error' });
    }
}
