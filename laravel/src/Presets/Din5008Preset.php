<?php

namespace Peppermint\DocumentBuilder\Presets;

use InvalidArgumentException;
use Peppermint\DocumentBuilder\Contracts\DocumentPayload;
use Peppermint\DocumentBuilder\Contracts\DocumentPreset;
use Peppermint\DocumentBuilder\Data\DocumentData;
use Peppermint\DocumentBuilder\Data\PageSetup;
use Peppermint\DocumentBuilder\Support\Labels;

/**
 * German business letter skeleton, DIN 5008 form B.
 *
 * All offsets below are the ones the standard specifies, measured from the
 * paper edge, and are converted to content-box offsets through
 * {@see PageSetup::fromPaperTop()}. That conversion is the whole reason this
 * skeleton is package-owned: absolutely positioned elements sit outside the
 * flow, so an offset applied against the wrong origin prints the subject line
 * straight through the address field.
 *
 * The CSS is deliberately flat — no `@media print`, no flexbox, no grid, and
 * explicit column widths — because that is what DomPDF actually renders.
 */
class Din5008Preset implements DocumentPreset
{
    /**
     * The two letter forms of DIN 5008, each as a closed set.
     *
     * They must be picked as a whole. Form A puts the address field at 27mm,
     * for a sheet without a printed letterhead; form B at 45mm, leaving room
     * for one. Everything else follows from that — including, and this is the
     * point, where the sheet may be folded.
     *
     * Before this table the two halves came from different forms: the address
     * field was form B (45mm) while the fold marks were form A (87/192mm). The
     * first fold then ran 3mm above the bottom edge of the address field, so
     * the crease went straight through the line carrying postcode and town —
     * exactly the line that has to be readable through the envelope window.
     * Nothing failed, nothing was logged; it only shows on folded paper.
     *
     * @var array<string, array{address_top: float, subject_top: float, fold_one: float, fold_two: float}>
     */
    private const FORMS = [
        'a' => ['address_top' => 27.0, 'subject_top' => 80.4, 'fold_one' => 87.0, 'fold_two' => 192.0],
        'b' => ['address_top' => 45.0, 'subject_top' => 98.4, 'fold_one' => 105.0, 'fold_two' => 210.0],
    ];

    /** Form B is the default: it is what a letterhead needs, and what was here before. */
    private const DEFAULT_FORM = 'b';

    /** Left edge of the address field, from the paper edge. */
    private const ADDRESS_LEFT = 20.0;

    private const ADDRESS_WIDTH = 85.0;

    /** Supplementary zone (postal endorsements) above the address itself. */
    private const ADDRESS_ZUSATZ_HEIGHT = 17.7;

    private const ADDRESS_ZONE_HEIGHT = 27.3;

    /**
     * Wie tief die Ruecksendeangabe unter der Feldkante beginnt.
     *
     * Nicht aus der Norm, sondern aus dem Umschlag: DIN 5008 stellt die
     * Ruecksendeangabe in die Zusatz- und Vermerkzone (die oberen 17,7 mm),
     * legt aber keinen Millimeter fest. An der Feldoberkante verschwand sie
     * hinter der Oberkante des Sichtfensters — das Blatt sitzt im Umschlag
     * einige Millimeter tiefer als seine eigene Oberkante.
     *
     * Am gefalteten Brief geprueft: 4,5 mm setzen sie auf rund 50,5 mm und
     * damit zwischen die erste und die zweite Zeile des Informationsblocks
     * rechts — sichtbar, und immer noch klar ueber der Anschrift.
     */
    private const ADDRESS_SUPPLEMENT_TOP = 4.5;

    /**
     * Was das Band ueber der Anschrift mindestens braucht.
     *
     * 4,5 mm Vorlauf bis zur Ruecksendeangabe, ihre eigene Zeile bei 6 pt
     * (rund 2,1 mm) und 2,5 mm Abstand zum Empfaenger darunter. Weniger, und
     * die Zeile selbst geriete unter die Kante.
     */
    private const ADDRESS_SUPPLEMENT_MIN = 9.2;

    /** Vorlauf und Abstand des Bandes zusammen — siehe `.db-address-supplement`. */
    private const ADDRESS_SUPPLEMENT_PADDING = 7.0;

    /** Left edge of the information block on the right-hand side. */
    private const INFO_LEFT = 125.0;

    private const INFO_WIDTH = 75.0;

    private const HOLE_MARK = 148.5;

    /**
     * The measurements of one form. Unknown names fall back to the default
     * rather than throwing: a typo in a template setting must not stop an
     * invoice from being printed.
     *
     * @param  array<string, mixed>  $options
     * @return array{address_top: float, subject_top: float, fold_one: float, fold_two: float}
     */
    public static function form(array $options = []): array
    {
        $name = strtolower(trim((string) ($options['form'] ?? self::DEFAULT_FORM)));

        return self::FORMS[$name] ?? self::FORMS[self::DEFAULT_FORM];
    }

    /**
     * Height of the address field — supplementary zone plus address zone.
     * Identical in both forms; only its top edge moves.
     */
    public static function addressHeight(): float
    {
        return self::ADDRESS_ZUSATZ_HEIGHT + self::ADDRESS_ZONE_HEIGHT;
    }

    public function name(): string
    {
        return 'din5008';
    }

    public function css(PageSetup $page, array $options = []): string
    {
        $form = self::form($options);

        $font = $this->escape((string) ($options['font_family'] ?? 'DejaVu Sans'));
        $size = (float) ($options['font_size'] ?? 10);
        $lineHeight = (float) ($options['line_height'] ?? 1.35);
        $color = $this->escape((string) ($options['text_color'] ?? '#1a1a1a'));
        $accent = $this->escape((string) ($options['accent_color'] ?? '#1a1a1a'));
        $muted = $this->escape((string) ($options['muted_color'] ?? '#666666'));

        $addressTop = $page->fromPaperTop($form['address_top']);
        $addressLeft = $page->fromPaperLeft(self::ADDRESS_LEFT);
        $infoLeft = $page->fromPaperLeft(self::INFO_LEFT);
        $subjectTop = $page->fromPaperTop($form['subject_top']);

        $markLeft = $page->fromPaperLeft(3.0);
        $foldOne = $page->fromPaperTop($form['fold_one']);
        $foldTwo = $page->fromPaperTop($form['fold_two']);
        $hole = $page->fromPaperTop(self::HOLE_MARK);

        $footerHeight = (float) ($options['footer_height'] ?? 18);
        $footerBottom = (float) ($options['footer_bottom'] ?? 8) - $page->marginBottom;

        $addressBorder = ! empty($options['address_frame'])
            ? '0.2mm dashed #c8c8c8'
            : 'none';

        $addressWidth = self::ADDRESS_WIDTH;
        $addressHeight = self::addressHeight();
        // Die Zusatz- und Vermerkzone behaelt ihr DIN-Mass nur noch als
        // MINDESTHOEHE. Frueher war es eine feste Hoehe, und weil darunter
        // eine ebenso feste Anschriftzone sass, war das 45-mm-Feld starr
        // 17,7 / 27,3 geteilt — auch wenn oben nur eine Ruecksendezeile stand.
        $addressSize = min($size, 10);
        $zusatzOben = self::ADDRESS_SUPPLEMENT_TOP;

        // Der Zeilenabstand der Anschriftzone in Millimetern, damit genau
        // sechs Zeilen hineinpassen — unabhaengig davon, was die Vorlage fuer
        // den Brieftext vorgibt.
        $infoWidth = self::INFO_WIDTH;
        $subjectSize = $size + 1;

        return <<<CSS
        @page {
            margin-top: {$page->marginTop}mm;
            margin-right: {$page->marginRight}mm;
            margin-bottom: {$page->marginBottom}mm;
            margin-left: {$page->marginLeft}mm;
        }

        body {
            font-family: "{$font}", sans-serif;
            font-size: {$size}pt;
            line-height: {$lineHeight};
            color: {$color};
            margin: 0;
            padding: 0;
        }

        p { margin: 0 0 3mm 0; }

        /* Fold and hole marks, repeated on every sheet. */
        .db-mark {
            position: fixed;
            left: {$markLeft}mm;
            width: 5mm;
            border-top: 0.3mm solid #999999;
        }
        .db-mark-fold-1 { top: {$foldOne}mm; }
        .db-mark-fold-2 { top: {$foldTwo}mm; }
        .db-mark-hole { top: {$hole}mm; width: 8mm; }

        /* Briefkopf über dem Anschriftfeld. Absolut positioniert und damit nur
           auf der ersten Seite — genau wie beim gewachsenen Pfad. */
        .db-header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
        }

        /* Address field, form B. Out of flow — first page only. */
        .db-address {
            position: absolute;
            top: {$addressTop}mm;
            left: {$addressLeft}mm;
            width: {$addressWidth}mm;
            height: {$addressHeight}mm;
            border: {$addressBorder};
            overflow: hidden;
        }
        /* Die beiden Zonen teilen sich das Feld nach Bedarf, nicht nach
           festem Schlüssel: Ruecksendeangabe oben, Anschrift am unteren Rand
           verankert. Sie waechst damit nach OBEN in den Platz hinein, den die
           fast immer leere Zusatzzone nicht braucht. */
        /* Das Band zwischen Feldkante und Anschrift. Seine Hoehe steht NICHT
           hier, sondern wird je Beleg gerechnet und als Attribut gesetzt —
           siehe `bandHoehe()`. Im Regelfall ergibt sie die 17,7 mm der Zusatz-
           und Vermerkzone, womit die Anschrift auf ihrer DIN-Zeile beginnt;
           braucht eine lange Anschrift mehr als sechs Zeilen, gibt das Band
           Platz ab, statt sie unten herauslaufen zu lassen.
           Die gesetzte Hoehe ist die INHALTShoehe: `box-sizing: border-box`
           beachtet DomPDF nicht — gemessen, die Anschrift landete damit bei
           70,0 mm statt 62,7. Die Polsterungen rechnet `bandHoehe()` deshalb
           selbst heraus. */
        .db-address-supplement {
            padding-top: {$zusatzOben}mm;
            padding-bottom: 2.5mm;
            font-size: 6pt;
            color: {$muted};
        }
        /* Die Anschrift traegt ihr eigenes Zeilenmass: DIN bemisst sie mit
           4,55 mm je Zeile, der Brieftext laeuft mit 6,1 mm. Solange die Zone
           das erbte, verlor eine Anschrift mit umbrechendem Firmennamen ihre
           Ortszeile an das `overflow: hidden` des Feldes. Am dompdf-Pruefstand
           gemessen: 10 pt mit `line-height: 1` ergeben 4,52 mm. Der Grad wird
           bei 10 pt gedeckelt, darueber wird die Zeile zu hoch. */
        .db-address-zone {
            font-size: {$addressSize}pt;
            line-height: 1;
        }

        /* Information block, top edge flush with the address field. */
        .db-info {
            position: absolute;
            top: {$addressTop}mm;
            left: {$infoLeft}mm;
            width: {$infoWidth}mm;
            font-size: 9pt;
            border-collapse: collapse;
        }
        .db-info td { padding: 0.4mm 0; vertical-align: top; }
        .db-info .db-info-label { color: {$muted}; }

        /* First element in the flow — its margin is measured from the content
           box, not from the paper edge. */
        .db-subject {
            margin-top: {$subjectTop}mm;
            margin-bottom: 4mm;
            font-weight: bold;
            font-size: {$subjectSize}pt;
        }

        /* Line items. Widths come from the colgroup; DomPDF's automatic table
           layout wraps amounts without them. */
        table.db-line-items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6mm;
            /* Ohne `fixed` sind die Breiten aus dem <colgroup> fuer DomPDF nur
               ein Vorschlag: Es misst die Inhalte nach und verteilt neu. Bei
               genau EINER Position — dem Normalfall einer Ticketrechnung —
               steht im Rumpf nur noch eine Zelle ueber alle Spalten, weil die
               letzte Positionszeile in die Schlusstabelle wandert. Die aeussere
               Tabelle richtet sich dann nach den UEBERSCHRIFTEN, die innere nach
               ihrem Inhalt, und die Spalten stehen sichtbar versetzt. */
            table-layout: fixed;
        }
        table.db-line-items thead th {
            border-bottom: 0.4mm solid {$accent};
            padding: 1.5mm 1mm;
            font-size: 9pt;
        }
        table.db-line-items tbody td {
            border-bottom: 0.1mm solid #dddddd;
            padding: 1.5mm 1mm;
            vertical-align: top;
        }
        table.db-line-items tbody tr { page-break-inside: avoid; }
        /* Ein einzelnes Wort, das breiter ist als seine Spalte, bekommt
           kleineren Grad statt in die Nachbarspalte zu laufen (Bug #929).
           Gemeldet war `Pauschal7.450,00 €` — Einheit und Betrag ohne jeden
           Abstand. `Pauschal` belegt bei 10 pt 15,7 mm, die Spalte gibt ihm
           13,6; bei 85 % sind es 13,3 und es passt.
           Welche Zelle das trifft, entscheidet `LineItemsRenderer`: Nur
           einzelne Woerter, nie mehrwortiger Text — der bricht um. */
        table.db-line-items td.db-eng { font-size: 85%; }
        /* Eine lange Notiz steht in eigenen Zeilen, damit DomPDF zwischen den
           Absaetzen umbrechen kann (Bug #948, siehe LineItemsRenderer). Die
           Trennlinie gehoert unter die GANZE Position — nicht zwischen
           Bezeichnung und Notiz und nicht zwischen zwei Absaetzen. Deshalb
           tragen alle Zeilen bis auf die letzte der Position keine. */
        table.db-line-items tbody tr.db-row-open td {
            border-bottom: 0;
            padding-bottom: 0;
        }
        table.db-line-items tbody tr.db-note-row td { padding-top: 0; }
        table.db-line-items .db-note {
            display: block;
            color: {$muted};
            font-size: 8pt;
        }
        table.db-line-items .db-empty {
            padding: 4mm 1mm;
            text-align: center;
            color: {$muted};
        }
        /* Die Ausrichtung kommt aus der Spaltendefinition und gilt fuer Kopf
           UND Zellen. Bis dahin trug `thead th` ein pauschales
           `text-align: left`, das die Klasse hier wegen hoeherer Spezifitaet
           schlug: Ueber rechtsbuendigen Betraegen stand eine linksbuendige
           Ueberschrift, und die Spalte sah aus, als gehoere sie nicht dazu.
           Deshalb steht die Vorgabe jetzt an der Tabelle statt am Kopf. */
        table.db-line-items { text-align: left; }
        table.db-line-items .db-align-left { text-align: left; }
        table.db-line-items .db-align-right { text-align: right; }
        table.db-line-items .db-align-center { text-align: center; }
        .db-align-left { text-align: left; }
        .db-align-right { text-align: right; }
        .db-align-center { text-align: center; }

        /* Ein Betrag bricht nicht. Zwischen Zahl und Zeichen steht zwar ein
           geschuetztes Leerzeichen, aber DomPDF trennt eine Zelle notfalls
           trotzdem — und „11.375,00" mit einem „€" auf der Zeile darunter ist
           kein Schoenheitsfehler, sondern liest sich wie ein anderer Betrag. */
        table.db-line-items td.db-align-right,
        table.db-closing td.db-align-right,
        table.db-totals .db-total-amount {
            white-space: nowrap;
        }

        /* Summary rows living inside the item table — the default, because a
           standalone block lands alone on an empty last sheet whenever it does
           not fit in the remaining space. */
        /* Die Schlussgruppe: letzte Positionszeile plus Summen, unteilbar. */
        table.db-line-items td.db-closing-cell {
            padding: 0;
            border-bottom: none;
        }
        table.db-closing {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            table-layout: fixed;
        }
        table.db-closing td {
            padding: 1.5mm 1mm;
            vertical-align: top;
            border-bottom: 0.1mm solid #dddddd;
        }
        table.db-closing tr.db-total-row td {
            border-bottom: none;
            padding-top: 1.2mm;
            padding-bottom: 1.2mm;
        }
        table.db-closing .db-total-label { text-align: right; }
        table.db-closing tr.db-total-row:first-child td { padding-top: 4mm; }
        table.db-closing tr.db-total-gross td {
            border-top: 0.4mm solid {$accent};
            font-weight: bold;
        }

        /* The standalone block, for templates that place it away from the table.
           `page-break-before: avoid` is intentional even though DomPDF ignores
           it — a browser-based renderer driver does honour it. */
        table.db-totals {
            page-break-inside: avoid;
            page-break-before: avoid;
            margin-top: 6mm;
            margin-left: auto;
            width: 70mm;
            border-collapse: collapse;
        }
        table.db-totals td { padding: 1mm 0; }
        /* Abstand zwischen Beschriftung und Betrag. Die Zellen haben
           waagerecht keine Polsterung, und der Block ist auf 70 mm
           festgelegt — ohne diese Zeile stossen die beiden aneinander,
           sobald die Summe fuenfstellig wird (Bug #1135).

           Keine Beschriftung im Klartext in diesem Kommentar: Das CSS
           steht im ausgelieferten HTML, und ein Beleg ohne Betraege wird
           daran geprueft, dass die Woerter des Summenblocks NICHT
           vorkommen. Ein Kommentar, der sie nennt, laesst diese Pruefung
           fehlschlagen — einmal passiert, 28.10.2026. */
        table.db-totals .db-total-label { padding-right: 4mm; }
        table.db-totals .db-total-amount { text-align: right; }
        table.db-totals .db-total-gross td {
            border-top: 0.4mm solid {$accent};
            font-weight: bold;
        }

        /* Footer with the mandatory details, on every page. */
        .db-footer {
            position: fixed;
            bottom: {$footerBottom}mm;
            left: 0;
            right: 0;
            height: {$footerHeight}mm;
            border-top: 0.2mm solid #cccccc;
            padding-top: 1.5mm;
            font-size: 7pt;
            color: #555555;
            overflow: hidden;
        }
        .db-footer table { width: 100%; border-collapse: collapse; }
        .db-footer td { vertical-align: top; }

        .db-page-break { page-break-before: always; }

        /* Übertrag (#5039). Die Zeile traegt den Umbruch, nicht ein eigener
           Block: Sie steht innerhalb der Positionstabelle, damit der
           Tabellenkopf auf der Folgeseite weiterhin von <thead> kommt. */
        tr.db-page-break-row { page-break-after: always; }
        tr.db-page-break-row td { padding: 0; border: 0; height: 0; line-height: 0; }

        tr.db-carry td {
            border-top: 0.4pt solid #999;
            font-weight: bold;
            padding-top: 1.5mm;
            padding-bottom: 1.5mm;
        }
        CSS;
    }

    /**
     * Application-supplied CSS, appended after the skeleton's own.
     *
     * The escape hatch for everything the option tokens above cannot express —
     * a different table look, typography for the host application's own body
     * classes. It comes last so it wins on equal specificity, and it is the
     * only place where a host can reach the stylesheet at all: the free zones
     * carry markup, not rules.
     *
     * Deliberately not escaped. This is a stylesheet, not a value, and it
     * comes from the host application rather than from user input — escaping
     * it would only break selectors like `td > span`. A host that lets end
     * users type CSS must sanitise it before handing it over.
     *
     * @param  array<string, mixed>  $options
     */
    private function extraCss(array $options): string
    {
        $css = (string) ($options['extra_css'] ?? '');

        return trim($css) === '' ? '' : "\n".$css;
    }

    public function render(DocumentPayload $data, string $body, PageSetup $page, array $options = []): string
    {
        // Der Vertrag sichert nur den gemeinsamen Teil zu — Art und
        // Platzhalter. Dieses Skelett braucht mehr: Anschriftenfeld,
        // Infoblock und Fusszeile lesen Absender, Empfaenger und Meta.
        //
        // Die Pruefung steht hier und nicht als schmalerer Parameter, weil
        // PHP keine Generics hat: der Vertrag muss fuer alle Presets
        // dieselbe Signatur tragen. Wer ihn mit der falschen Form aufruft,
        // soll das sofort und benannt erfahren — nicht spaeter durch ein
        // leeres Anschriftenfeld im gedruckten Brief.
        if (! $data instanceof DocumentData) {
            throw new InvalidArgumentException(sprintf(
                '%s needs %s, got %s.',
                self::class,
                DocumentData::class,
                $data::class,
            ));
        }

        // Ohne eigene Angabe die Sprache, in der das Paket beschriftet.
        $lang = $this->escape((string) ($options['lang'] ?? Labels::locale($options)));

        $parts = [
            $this->marks($options),
            $this->watermark($options),
            $this->footer($data, $options),
            $this->header($options),
            $this->logo($options),
            $this->addressField($data),
            $this->infoBlock($data),
            '<div class="db-subject">'.$this->escape($data->subject).'</div>',
            $body,
            $this->pageNumbers($page, $options),
        ];

        return '<!DOCTYPE html>'
            .'<html lang="'.$lang.'">'
            .'<head><meta charset="UTF-8"><style>'.$this->css($page, $options).$this->extraCss($options).'</style></head>'
            .'<body>'.implode('', array_filter($parts)).'</body>'
            .'</html>';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function marks(array $options): string
    {
        if (array_key_exists('fold_marks', $options) && ! $options['fold_marks']) {
            return '';
        }

        return '<div class="db-mark db-mark-fold-1"></div>'
            .'<div class="db-mark db-mark-fold-2"></div>'
            .'<div class="db-mark db-mark-hole"></div>';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function watermark(array $options): string
    {
        $text = (string) ($options['watermark'] ?? '');

        if ($text === '') {
            return '';
        }

        $color = $this->escape((string) ($options['watermark_color'] ?? '#f0a0a0'));

        // DomPDF does support CSS transforms — the rotated watermark renders
        // correctly, it simply is not extractable as text afterwards.
        return '<div style="position: fixed; top: 110mm; left: 25mm; font-size: 60pt; color: '.$color.'; '
            .'transform: rotate(-45deg);">'.$this->escape($text).'</div>';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function logo(array $options): string
    {
        $source = (string) ($options['logo'] ?? '');

        if ($source === '') {
            return '';
        }

        $width = (float) ($options['logo_width'] ?? 45);
        $top = (float) ($options['logo_top'] ?? 0);
        $height = isset($options['logo_height']) ? (float) $options['logo_height'] : null;

        $placement = match ((string) ($options['logo_align'] ?? 'right')) {
            'left' => 'left: 0;',
            // Zentriert wird über die volle Inhaltsbreite, nicht über `margin:
            // auto` — das greift bei absoluter Positionierung nicht.
            'center' => 'left: 0; right: 0; text-align: center;',
            default => 'right: 0;',
        };

        $size = 'width: '.$width.'mm;'.($height !== null ? ' height: '.$height.'mm;' : '');

        return '<div style="position: absolute; top: '.$top.'mm; '.$placement.'">'
            .'<img src="'.$this->escape($source).'" style="'.$size.'">'
            .'</div>';
    }

    /**
     * Der Kopfbereich über dem Anschriftfeld.
     *
     * Nur auf der ersten Seite, wie beim gewachsenen Pfad — ein Briefkopf, der
     * sich auf Seite vier wiederholt, ist keiner.
     *
     * @param  array<string, mixed>  $options
     */
    private function header(array $options): string
    {
        $html = (string) ($options['header_html'] ?? '');

        if (trim($html) === '') {
            return '';
        }

        $height = (float) ($options['header_height'] ?? 25);

        return '<div class="db-header" style="height: '.$height.'mm; overflow: hidden;">'.$html.'</div>';
    }

    private function addressField(DocumentData $data): string
    {
        $lines = array_map(
            fn (string $line): string => $this->escape($line),
            $data->recipient->addressLines(),
        );

        $supplement = $data->recipient->note !== null && $data->recipient->note !== ''
            ? $this->escape($data->recipient->note)
            : '';

        // Die Ruecksendeangabe steht oben im Feld, die Anschrift darunter —
        // getrennt durch ein Band, dessen Hoehe GERECHNET wird. Siehe
        // {@see static::bandHoehe()}: Im Regelfall ergibt es die DIN-Lage,
        // bei einer langen Anschrift gibt es Platz ab.
        return '<div class="db-address">'
            .'<div class="db-address-supplement" style="height: '.$this->bandInhalt($lines).'mm">'
            .$supplement
            .'</div>'
            .'<div class="db-address-zone">'.implode('<br>', $lines).'</div>'
            .'</div>';
    }

    /**
     * Wie hoch das Band ueber der Anschrift ist — und damit, wo sie beginnt.
     *
     * ## Die Norm
     *
     * DIN 5008 teilt das Anschriftfeld in zwei Zonen: oben 17,7 mm Zusatz- und
     * Vermerkzone fuer Postvermerke, darunter 27,3 mm Anschriftzone fuer sechs
     * Zeilen. Die Anschrift beginnt also 17,7 mm unter der Feldkante — bei
     * Form B sind das 62,7 mm von der Blattoberkante.
     *
     * ## Was hier vorher stand, und warum es weg musste
     *
     * Zuerst hing die Anschrift am unteren Feldrand. Eine Anschrift mit
     * umbrechendem Firmennamen wuchs nach oben aus dem Feld heraus und verlor
     * ihre Ortszeile an dessen `overflow: hidden` — waagerecht durchgeschnitten.
     *
     * Die Antwort darauf war, das feste Band ganz aufzugeben: Ruecksendeangabe
     * und Anschrift standen einfach hintereinander. Das behob den Beschnitt,
     * setzte die Anschrift aber rund 10 mm zu hoch — gemessen 52,3 mm statt
     * 62,7 mm. Im Druck fiel das als auffallend grosser Weissraum zwischen
     * Anschrift und Betreffzeile auf; gemeldet am 22.10.2026.
     *
     * ## Was jetzt gilt
     *
     * Beides zugleich, weil die Hoehe gerechnet statt gesetzt wird:
     *
     *     bis 6 Zeilen → Band 17,7 mm → Anschrift bei 62,7 mm (Norm)
     *     darueber     → Band schrumpft, die Anschrift waechst nach OBEN
     *
     * Der Regelfall trifft damit die Norm, und der Beschnitt bleibt behoben:
     * Was ueber sechs Zeilen hinausgeht, holt sich den Platz aus der fast
     * immer leeren Vermerkzone, statt unten herauszulaufen.
     *
     * Das Band faellt nie unter {@see self::ADDRESS_SUPPLEMENT_MIN} — darunter
     * haette die Ruecksendeangabe selbst keinen Platz mehr, und sie zu
     * verlieren waere kein besserer Tausch als eine fehlende Ortszeile.
     */
    private function bandHoehe(array $zeilen): float
    {
        $zeilenmass = self::ADDRESS_ZONE_HEIGHT / 6;
        $benoetigt = max($this->gedruckteZeilen($zeilen), 1) * $zeilenmass;

        $hoehe = min(
            self::ADDRESS_ZUSATZ_HEIGHT,
            self::addressHeight() - $benoetigt,
        );

        return round(max($hoehe, self::ADDRESS_SUPPLEMENT_MIN), 2);
    }

    /**
     * Die Inhaltshoehe des Bandes — die Hoehe minus ihrer eigenen Polsterung.
     *
     * DomPDF beachtet `box-sizing: border-box` nicht. Gemessen: Mit `height`
     * als Inhaltsmass kamen die 4,5 mm Vorlauf und 2,5 mm Abstand obendrauf,
     * und die Anschrift stand bei 70,0 mm statt bei 62,7.
     *
     * @param  list<string>  $zeilen
     */
    private function bandInhalt(array $zeilen): float
    {
        return round(max($this->bandHoehe($zeilen) - self::ADDRESS_SUPPLEMENT_PADDING, 0.5), 2);
    }

    /**
     * Wie viele Zeilen die Anschrift auf dem Papier belegt — nicht wie viele
     * im Datensatz stehen.
     *
     * Der Unterschied ist genau der Fall, um den es geht: Ein langer
     * Firmenname passt nicht in die 85 mm des Feldes und bricht um. Gemessen
     * an einer achtzeiligen Anschrift wurden daraus ELF gedruckte Zeilen —
     * und die liefen bis 106 mm, quer ueber die Betreffzeile.
     *
     * Die Zeichenzahl je Zeile ist geschaetzt: Bei 10 pt ist ein Zeichen im
     * Mittel rund 1,9 mm breit, auf 85 mm also etwa 45. Eine Schaetzung
     * genuegt hier, weil sie nur den SELTENEN Fall steuert — bis sechs Zeilen
     * steht die Anschrift ohnehin auf ihrer DIN-Zeile, und daneben zu liegen
     * heisst bloss, dass das Band ein paar Millimeter zu frueh oder zu spaet
     * nachgibt.
     *
     * @param  list<string>  $zeilen
     */
    private function gedruckteZeilen(array $zeilen): int
    {
        $jeZeile = 45;
        $summe = 0;

        foreach ($zeilen as $zeile) {
            // Der Text ist hier bereits maskiert; `&amp;` zaehlt sonst als
            // fuenf Zeichen statt als eines.
            $laenge = mb_strlen(html_entity_decode($zeile, ENT_QUOTES, 'UTF-8'));
            $summe += max(1, (int) ceil($laenge / $jeZeile));
        }

        return $summe;
    }

    private function infoBlock(DocumentData $data): string
    {
        if ($data->meta === []) {
            return '';
        }

        $rows = '';

        foreach ($data->meta as $label => $value) {
            $rows .= '<tr>'
                .'<td class="db-info-label">'.$this->escape((string) $label).'</td>'
                .'<td>'.$this->escape((string) ($value ?? '')).'</td>'
                .'</tr>';
        }

        return '<table class="db-info">'.$rows.'</table>';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function footer(DocumentData $data, array $options): string
    {
        // Eigene Fußzeile der Vorlage hat Vorrang. Ohne sie bleibt der Aufbau
        // aus den Absenderdaten — ein Dokument soll nie ohne Pflichtangaben
        // gedruckt werden, nur weil niemand eine Fußzeile gepflegt hat.
        $html = (string) ($options['footer_html'] ?? '');

        if (trim($html) !== '') {
            $height = (float) ($options['footer_height'] ?? 18);

            return '<div class="db-footer" style="height: '.$height.'mm;">'.$html.'</div>';
        }

        /** @var list<list<string>> $columns */
        $columns = $options['footer_columns'] ?? [];

        if ($columns === []) {
            // Fall back to the sender block so a document is never printed
            // without its mandatory details.
            $lines = $data->sender->addressLines();

            if ($lines === []) {
                return '';
            }

            $columns = [$lines];
        }

        $cells = '';
        $width = (int) round(100 / max(count($columns), 1));

        foreach ($columns as $column) {
            $lines = array_map(fn (string $line): string => $this->escape($line), $column);
            $cells .= '<td style="width: '.$width.'%">'.implode('<br>', $lines).'</td>';
        }

        return '<div class="db-footer"><table><tr>'.$cells.'</tr></table></div>';
    }

    /**
     * Page numbers are drawn through DomPDF's `page_script`, which is the only
     * place the total page count is known. Requires `enable_php`.
     *
     * @param  array<string, mixed>  $options
     */
    private function pageNumbers(PageSetup $page, array $options): string
    {
        if (array_key_exists('page_numbers', $options) && ! $options['page_numbers']) {
            return '';
        }

        $format = addslashes((string) ($options['page_number_format'] ?? Labels::get('page_number_format', $options)));
        $fromBottom = (float) ($options['page_number_bottom'] ?? 10);

        $y = ($page->paperHeight() - $fromBottom) * 2.83465;
        $right = $page->marginRight * 2.83465;
        $left = $page->marginLeft * 2.83465;

        $x = match ((string) ($options['page_number_align'] ?? 'right')) {
            'left' => '$x = '.$left.';',
            'center' => '$x = $pdf->get_width() / 2 - $width / 2;',
            default => '$x = $pdf->get_width() - '.$right.' - $width;',
        };

        return <<<PHPSCRIPT
        <script type="text/php">
            if (isset(\$pdf)) {
                \$pdf->page_script('
                    \$font = \$fontMetrics->get_font("helvetica", "normal");
                    \$size = 8;
                    \$text = str_replace(
                        ["{page}", "{total}"],
                        [\$PAGE_NUM, \$PAGE_COUNT],
                        "{$format}"
                    );
                    \$width = \$fontMetrics->get_text_width(\$text, \$font, \$size);
                    {$x}
                    \$pdf->text(\$x, {$y}, \$text, \$font, \$size);
                ');
            }
        </script>
        PHPSCRIPT;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
