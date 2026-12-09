<?php

namespace Peppermint\DocumentBuilder;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Peppermint\DocumentBuilder\Console\InstallCommand;
use Peppermint\DocumentBuilder\Contracts\CodeRenderer;
use Peppermint\DocumentBuilder\Contracts\DocumentPreset;
use Peppermint\DocumentBuilder\Contracts\DocumentRenderer;
use Peppermint\DocumentBuilder\Contracts\PageAnalyzer;
use Peppermint\DocumentBuilder\Data\PageSetup;
use Peppermint\DocumentBuilder\Presets\Din5008Preset;
use Peppermint\DocumentBuilder\Renderers\BundledCodeRenderer;
use Peppermint\DocumentBuilder\Renderers\DomPdfRenderer;
use Peppermint\DocumentBuilder\Services\LineItemsRenderer;
use Peppermint\DocumentBuilder\Services\PdftotextPageAnalyzer;
use Peppermint\DocumentBuilder\Services\PlaceholderRenderer;
use Peppermint\DocumentBuilder\Services\TotalsRenderer;
use Throwable;

class DocumentBuilderServiceProvider extends ServiceProvider
{
    /**
     * Where uploaded builder images live, keyed by the address the upload
     * route hands out — full and host-relative, because a template may carry
     * either.
     *
     * @return array<string, string>
     */
    public static function uploadQuellen(): array
    {
        $disk = Storage::disk((string) config('document-builder.uploads.disk', 'public'));

        try {
            $ordner = $disk->path('');
            $adresse = rtrim($disk->url(''), '/').'/';
        } catch (Throwable) {
            // A disk without local files or without URLs (S3 and the like):
            // nothing to map, DomPDF keeps its rules.
            return [];
        }

        $quellen = [$adresse => $ordner];
        $pfad = parse_url($adresse, PHP_URL_PATH);

        if (is_string($pfad) && $pfad !== '/' && $pfad !== $adresse) {
            $quellen[$pfad] = $ordner;
        }

        return $quellen;
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/document-builder.php', 'document-builder');

        $this->app->singleton(PlaceholderRenderer::class);
        $this->app->singleton(LineItemsRenderer::class);
        $this->app->singleton(TotalsRenderer::class);

        $this->app->singleton(DocumentRenderer::class, function ($app): DocumentRenderer {
            /** @var class-string<DocumentRenderer> $driver */
            $driver = config('document-builder.renderer', DomPdfRenderer::class);

            if ($driver === DomPdfRenderer::class) {
                return new DomPdfRenderer(
                    options: config('document-builder.dompdf.options', []),
                    chroot: $app->basePath(),
                    lokaleQuellen: self::uploadQuellen(),
                );
            }

            return $app->make($driver);
        });

        $this->app->singleton(DocumentPreset::class, function ($app): DocumentPreset {
            /** @var class-string<DocumentPreset> $preset */
            $preset = config('document-builder.preset', Din5008Preset::class);

            return $app->make($preset);
        });

        $this->app->singleton(PageSetup::class, fn (): PageSetup => PageSetup::fromArray(
            config('document-builder.page', []),
        ));

        // Der Übertrag braucht ein Werkzeug ausserhalb von PHP. Fehlt es,
        // meldet der Analyzer das selbst und der Beleg entsteht ohne Übertrag —
        // deshalb wird hier nichts geprüft, sondern nur verdrahtet.
        $this->app->singleton(PageAnalyzer::class, fn (): PageAnalyzer => new PdftotextPageAnalyzer(
            (string) config('document-builder.pdftotext', 'pdftotext'),
        ));

        $this->app->singleton(DocumentBuilder::class);

        // Der Code-Treiber ist optional: `endroid/qr-code` und
        // `picqer/php-barcode-generator` sind Vorschlaege, keine
        // Voraussetzungen. Wer keine Karten druckt, schleppt sie nicht mit.
        $this->app->singleton(CodeRenderer::class, fn (): CodeRenderer => new BundledCodeRenderer);

        $this->app->singleton(CardBuilder::class, fn ($app): CardBuilder => new CardBuilder(
            $app->make(DocumentRenderer::class),
            $app->make(PlaceholderRenderer::class),
            $app->make(CodeRenderer::class),
        ));
    }

    public function boot(): void
    {
        // No loadMigrationsFrom() on purpose: the host owns its template table.
        // Columns are added through DocumentBuilderSchema from the app's own
        // migration, so nothing runs against production unannounced.

        if (config('document-builder.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/document-builder.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/document-builder.php' => config_path('document-builder.php'),
            ], 'document-builder-config');

            $this->publishes([
                __DIR__.'/../stubs/react-shadcn/components/' => resource_path('js/components/'),
            ], 'document-builder-react');
        }
    }
}
