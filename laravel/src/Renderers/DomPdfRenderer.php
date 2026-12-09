<?php

namespace Peppermint\DocumentBuilder\Renderers;

use Dompdf\Dompdf;
use Dompdf\Options;
use Peppermint\DocumentBuilder\Contracts\DocumentRenderer;
use Peppermint\DocumentBuilder\Data\PageSetup;
use RuntimeException;

/**
 * The default driver.
 *
 * DomPDF carries the full DIN 5008 skeleton — millimetre geometry, repeating
 * table headers across page breaks, `page-break-inside: avoid`, a fixed footer
 * on every page and page numbers. A five page offer with 42 line items renders
 * in well under a second.
 *
 * `enable_php` must stay on: page numbers are drawn from a `page_script`,
 * which is the only way DomPDF can know the total page count.
 */
class DomPdfRenderer implements DocumentRenderer
{
    /**
     * @param  array<string, mixed>  $options  Extra DomPDF options, merged last.
     * @param  array<string, string>  $lokaleQuellen  Address prefix => local folder. An `<img>`
     *                                                whose source starts with a prefix gets the file
     *                                                from that folder instead — DomPDF loads nothing
     *                                                from the network, so an uploaded image would
     *                                                otherwise print as nothing.
     */
    public function __construct(
        private readonly array $options = [],
        private readonly ?string $chroot = null,
        private readonly array $lokaleQuellen = [],
    ) {}

    /**
     * Replaces image sources that point at a known upload address with the file
     * they came from. Anything else stays as it is: foreign addresses, missing
     * files, and paths that would leave the folder (`../`).
     */
    public function mitLokalenQuellen(string $html): string
    {
        if ($this->lokaleQuellen === []) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/(<img\b[^>]*?\bsrc\s*=\s*)(["\'])(.*?)\2/i',
            function (array $treffer): string {
                $datei = $this->lokaleDatei(html_entity_decode($treffer[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                return $datei === null
                    ? $treffer[0]
                    : $treffer[1].$treffer[2].htmlspecialchars($datei, ENT_QUOTES, 'UTF-8').$treffer[2];
            },
            $html,
        );
    }

    private function lokaleDatei(string $quelle): ?string
    {
        foreach ($this->lokaleQuellen as $praefix => $ordner) {
            if ($praefix === '' || ! str_starts_with($quelle, $praefix)) {
                continue;
            }

            $wurzel = realpath($ordner);
            $rest = rawurldecode((string) strtok(substr($quelle, strlen($praefix)), '?#'));
            $datei = realpath($ordner.DIRECTORY_SEPARATOR.$rest);

            if ($wurzel !== false && $datei !== false && is_file($datei)
                && str_starts_with($datei, $wurzel.DIRECTORY_SEPARATOR)) {
                return $datei;
            }
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(string $html, PageSetup $page): string
    {
        if (! $this->isAvailable()) {
            throw new RuntimeException(
                'The DomPdfRenderer needs dompdf/dompdf. Install it with "composer require dompdf/dompdf" '
                .'or bind a different '.DocumentRenderer::class.' implementation.'
            );
        }

        $options = new Options;
        $options->set('enable_php', true);
        $options->set('enable_html5_parser', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('dpi', 96);
        // The upload folders join the chroot: on a zero-downtime deploy the
        // storage folder is a symlink out of the release, and DomPDF checks
        // the resolved path.
        $options->set('chroot', array_values(array_unique(array_filter([
            $this->chroot ?? sys_get_temp_dir(),
            ...array_map(fn (string $ordner): string|false => realpath($ordner), array_values($this->lokaleQuellen)),
        ]))));

        foreach ($this->options as $key => $value) {
            $options->set($key, $value);
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->mitLokalenQuellen($html), 'UTF-8');
        $dompdf->setPaper($page->paper, $page->orientation);
        $dompdf->render();

        $output = $dompdf->output();

        if ($output === null) {
            throw new RuntimeException('DomPDF produced no output.');
        }

        return $output;
    }
}
