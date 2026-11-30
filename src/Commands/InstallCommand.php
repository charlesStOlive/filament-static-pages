<?php

namespace CharlesStOlive\FilamentStaticPages\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\multiselect;

/**
 * Installe le plugin par morceaux : le socle (config, migrations) toujours, puis ce que le site veut parmi
 * - reglages   : les réglages du site (contact, logo, pied de page, mode construction) et leur page ;
 * - essentiel  : les blocs Texte et Cartes, sans autre dépendance que Tailwind (pages légales, accueil) ;
 * - vitrine    : le site vitrine complet (Hero, Contenu multiple et ses sous-blocs, layout, en-tête, pied, CSS, JS,
 *                images, page de construction) ;
 * - contact    : le formulaire de contact (composant Livewire, vue, courriel).
 *
 * Rien n'est écrasé sans --force : la commande se relance pour ajouter un morceau.
 */
class InstallCommand extends Command
{
    protected $signature = 'filament-static-pages:install
                            {--parts=* : Morceaux à installer : reglages, essentiel, vitrine, contact (tous par défaut)}
                            {--localized : Active le multilingue (livewire-localization + filament-front-localization)}
                            {--force : Écrase les fichiers existants}
                            {--skip-migrations : Ne pas exécuter les migrations}';

    protected $description = 'Installe filament-static-pages par morceaux : socle, réglages, blocs essentiels, site vitrine, formulaire de contact';

    /** @var array<string, string> */
    protected const PARTS = [
        'reglages' => 'Réglages du site (contact, logo, pied de page, mode construction) et leur page',
        'essentiel' => 'Blocs Texte et Cartes (pages légales, accueil), Tailwind seul',
        'vitrine' => 'Site vitrine : Hero, Contenu multiple et sous-blocs, layout, en-tête, pied, CSS, JS, images',
        'contact' => 'Formulaire de contact (Livewire, vue, courriel)',
    ];

    /** @var array<int, string> fichiers publiés, pour le récapitulatif */
    protected array $published = [];

    /** @var array<int, string> fichiers déjà là, laissés tels quels */
    protected array $skipped = [];

    protected int $migrationOffset = 0;

    public function handle(): int
    {
        $parts = $this->parts();

        if ($parts === null) {
            return self::FAILURE;
        }

        $localized = (bool) $this->option('localized');

        $this->components->info('Installation de filament-static-pages : socle'.($parts ? ', '.implode(', ', $parts) : '').($localized ? ' (multilingue)' : ''));

        $this->installSocle($parts, $localized);

        foreach ($parts as $part) {
            $this->{'install'.ucfirst($part)}();
        }

        $this->summary($parts, $localized);

        if (! $this->option('skip-migrations') && $this->components->confirm('Exécuter les migrations maintenant ?', true)) {
            $this->call('migrate');
        }

        return self::SUCCESS;
    }

    /** @return array<int, string>|null les morceaux choisis, dans l'ordre de PARTS ; null si l'un est inconnu */
    protected function parts(): ?array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', implode(',', (array) $this->option('parts'))))));

        if ($parts === []) {
            $parts = $this->input->isInteractive()
                ? multiselect(
                    label: 'Que faut-il installer en plus du socle (config, migrations) ?',
                    options: self::PARTS,
                    default: array_keys(self::PARTS),
                    hint: 'Les fichiers déjà présents ne sont pas écrasés (sauf --force).',
                )
                : array_keys(self::PARTS);
        }

        $unknown = array_diff($parts, array_keys(self::PARTS));

        if ($unknown !== []) {
            $this->components->error('Morceau inconnu : '.implode(', ', $unknown).'. Possibles : '.implode(', ', array_keys(self::PARTS)).'.');

            return null;
        }

        return array_values(array_intersect(array_keys(self::PARTS), $parts));
    }

    // ── Socle ────────────────────────────────────────────────────────────────

    protected function installSocle(array $parts, bool $localized): void
    {
        $this->components->task('Migration de spatie/laravel-settings', function () {
            if ($this->migrationExists('create_settings_table') || Schema::hasTable('settings')) {
                return;
            }

            $this->callSilently('vendor:publish', [
                '--provider' => 'Spatie\LaravelSettings\LaravelSettingsServiceProvider',
                '--tag' => 'migrations',
            ]);
        });

        $this->components->task('Migration de la table des pages', function () {
            if ($this->migrationExists('create_cms_pages_table')) {
                return;
            }

            $this->copyMigration('create_cms_pages_table');
        });

        // Un site existant qui passe au multilingue : titre et mots-clés en colonnes texte.
        if ($localized && Schema::hasTable(config('filament-static-pages.table_name', 'cms_pages'))) {
            $this->components->task('Migration de passage au multilingue', function () {
                if (! $this->migrationExists('localize_cms_pages_table')) {
                    $this->copyMigration('localize_cms_pages_table');
                }
            });
        }

        $this->components->task('Configuration', fn () => $this->publishConfig($parts, $localized));
    }

    protected function publishConfig(array $parts, bool $localized): void
    {
        $target = config_path('filament-static-pages.php');

        if (File::exists($target) && ! $this->option('force')) {
            $this->skipped[] = 'config/filament-static-pages.php';

            return;
        }

        $blocks = [];
        $subBlocks = [];

        if (in_array('essentiel', $parts, true)) {
            $blocks[] = 'App\Filament\StaticPages\Blocks\TexteBlock';
            $blocks[] = 'App\Filament\StaticPages\Blocks\CartesBlock';
        }

        if (in_array('vitrine', $parts, true)) {
            $blocks[] = 'App\Filament\StaticPages\Blocks\HeroBlock';
            $blocks[] = 'App\Filament\StaticPages\Blocks\NewContentBlock';
            $subBlocks = [
                'App\Filament\StaticPages\SubBlocks\TextePhotoSubBlock',
                'App\Filament\StaticPages\SubBlocks\PhotoTexteSubBlock',
                'App\Filament\StaticPages\SubBlocks\TexteTexteSubBlock',
            ];
        }

        $settings = in_array('reglages', $parts, true);
        $short = fn (string $class): string => '        '.class_basename($class).'::class,';

        $config = strtr(File::get($this->stub('config/filament-static-pages.php.stub')), [
            "{{ uses }}\n" => implode('', array_map(fn ($class) => "use {$class};\n", [...$blocks, ...$subBlocks])),
            "{{ blocks }}\n" => implode('', array_map(fn ($class) => $short($class)."\n", $blocks)),
            "{{ sub_blocks }}\n" => implode('', array_map(fn ($class) => $short($class)."\n", $subBlocks)),
            '{{ settings_class }}' => $settings ? '\App\Settings\AdminSettings::class' : 'null',
            '{{ settings_page }}' => $settings ? '\App\Filament\Pages\AdminSettingsPage::class' : 'null',
            '{{ localized }}' => $localized ? 'true' : 'false',
            '{{ alpine_root }}' => in_array('vitrine', $parts, true) ? "'frontApp()'" : 'null',
        ]);

        File::put($target, $config);
        $this->published[] = 'config/filament-static-pages.php';
    }

    // ── Morceaux ─────────────────────────────────────────────────────────────

    protected function installReglages(): void
    {
        $this->components->task('Réglages du site', function () {
            $this->publishFile('Settings/AdminSettings.php', app_path('Settings/AdminSettings.php'));
            $this->publishFile('Filament/Pages/AdminSettingsPage.php', app_path('Filament/Pages/AdminSettingsPage.php'));

            if ($this->option('force') || ! File::glob(database_path('settings/*admin_settings*'))) {
                $this->publishFile(
                    'database/settings/create_admin_settings.php',
                    database_path('settings/'.date('Y_m_d_His').'_create_admin_settings.php'),
                );
            }
        });
    }

    protected function installEssentiel(): void
    {
        $this->components->task('Blocs Texte et Cartes', function () {
            foreach (['TexteBlock', 'CartesBlock'] as $block) {
                $this->publishFile("Blocks/{$block}.php", app_path("Filament/StaticPages/Blocks/{$block}.php"));
            }

            foreach (['texte', 'cartes'] as $view) {
                $this->publishFile(
                    "views/components/filament-static-pages/blocks/{$view}.blade.php",
                    resource_path("views/components/filament-static-pages/blocks/{$view}.blade.php"),
                );
            }
        });
    }

    protected function installVitrine(): void
    {
        $this->components->task('Site vitrine', function () {
            foreach (['HeroBlock', 'NewContentBlock'] as $block) {
                $this->publishFile("Blocks/{$block}.php", app_path("Filament/StaticPages/Blocks/{$block}.php"));
            }

            $this->publishDirectory('SubBlocks', app_path('Filament/StaticPages/SubBlocks'));

            foreach (['hero', 'new-content'] as $view) {
                $this->publishFile(
                    "views/components/filament-static-pages/blocks/{$view}.blade.php",
                    resource_path("views/components/filament-static-pages/blocks/{$view}.blade.php"),
                );
            }

            $this->publishDirectory('views/components/filament-static-pages/blocks/shared', resource_path('views/components/filament-static-pages/blocks/shared'));
            $this->publishDirectory('views/components/filament-static-pages/blocks/sub', resource_path('views/components/filament-static-pages/blocks/sub'));
            $this->publishDirectory('views/layouts', resource_path('views/layouts'));
            $this->publishFile('views/partials/header.blade.php', resource_path('views/partials/header.blade.php'));
            $this->publishFile('views/partials/footer.blade.php', resource_path('views/partials/footer.blade.php'));
            $this->publishFile('views/livewire/front/construction-page.blade.php', resource_path('views/livewire/front/construction-page.blade.php'));
            $this->publishDirectory('views/filament', resource_path('views/filament'));
            $this->publishDirectory(__DIR__.'/../../resources/images/front', resource_path('images/front'));
            $this->publishFile('css/front/filament-static-pages.css', resource_path('css/front/sp/filament-static-pages.css'));
            $this->publishDirectory('js/front', resource_path('js/front'));
        });
    }

    protected function installContact(): void
    {
        $this->components->task('Formulaire de contact', function () {
            $this->publishFile('Livewire/ContactForm.php', app_path('Livewire/ContactForm.php'));
            $this->publishDirectory('views/emails', resource_path('views/emails'));
            $this->publishFile('views/partials/blockform.blade.php', resource_path('views/partials/blockform.blade.php'));
            $this->publishFile('views/livewire/front/form.blade.php', resource_path('views/livewire/front/form.blade.php'));
        });
    }

    // ── Récapitulatif ────────────────────────────────────────────────────────

    protected function summary(array $parts, bool $localized): void
    {
        $this->newLine();

        if ($this->published !== []) {
            $this->components->twoColumnDetail('<fg=green>Publiés</>', (string) count($this->published));
            $this->components->bulletList($this->published);
        }

        if ($this->skipped !== []) {
            $this->components->twoColumnDetail('<fg=yellow>Déjà présents, laissés tels quels</>', (string) count($this->skipped));
            $this->components->bulletList($this->skipped);
        }

        $steps = ['Enregistrer le plugin dans le PanelProvider : <info>FilamentStaticPagesPlugin::make()</info>'
            .(in_array('vitrine', $parts, true) ? '<info>->constructionWidget()</info>' : '')];

        if (in_array('vitrine', $parts, true)) {
            $steps[] = 'CSS d\'entrée Vite : <info>@source "…/vendor/charlesstolive/filament-static-pages/resources/views/**/*.blade.php";</info> et <info>@import "./sp/filament-static-pages.css";</info>';
            $steps[] = 'vite.config.js : <info>resources/js/front/index.js</info>';
        } else {
            $steps[] = 'Un layout du front (<info>front.layout</info> de la config) qui affiche <info>$slot</info> et <info>$title</info>, avec <info><x-filament-static-pages::alternate-links /></info> et <info><x-filament-static-pages::locale-switcher /></info> en multilingue';
        }

        if (! in_array('reglages', $parts, true)) {
            $steps[] = 'Sans réglages : <info>settings.class</info> à null (ni mode construction ni logo), ou une classe spatie/laravel-settings de l\'application avec <info>logo</info> et <info>construction</info>';
        }

        if ($localized) {
            $steps[] = 'Multilingue : langues dans <info>config/livewire-localization.php</info> ; <info>php artisan filament:assets</info> (pastilles de langue du B.O.)';
        }

        $steps[] = 'Permissions (filament-permission-manager) : <info>php artisan permissions:sync --force</info>';

        $this->newLine();
        $this->line('  <comment>Ensuite :</comment>');
        $this->components->bulletList($steps);
    }

    // ── Fichiers ─────────────────────────────────────────────────────────────

    protected function stub(string $path): string
    {
        return __DIR__.'/../../stubs/'.$path;
    }

    protected function publishFile(string $source, string $target): void
    {
        $source = str_starts_with($source, '/') ? $source : $this->stub($source);
        $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $target);

        if (! $this->option('force') && File::exists($target)) {
            $this->skipped[] = $relative;

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($source, $target);
        $this->published[] = $relative;
    }

    protected function publishDirectory(string $source, string $target): void
    {
        $source = str_starts_with($source, '/') ? $source : $this->stub($source);

        foreach (File::allFiles($source) as $file) {
            $this->publishFile($file->getPathname(), $target.DIRECTORY_SEPARATOR.$file->getRelativePathname());
        }
    }

    protected function migrationExists(string $name): bool
    {
        return File::glob(database_path("migrations/*_{$name}.php")) !== [];
    }

    protected function copyMigration(string $name): void
    {
        // Une seconde d'écart par migration copiée : l'ordre des noms reste celui d'exécution.
        $target = database_path('migrations/'.date('Y_m_d_His', time() + $this->migrationOffset++)."_{$name}.php");

        File::ensureDirectoryExists(dirname($target));
        File::copy(__DIR__."/../../database/migrations/{$name}.php.stub", $target);
        $this->published[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $target);
    }
}
