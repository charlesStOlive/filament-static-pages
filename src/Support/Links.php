<?php

namespace CharlesStOlive\FilamentStaticPages\Support;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Route;

/**
 * Les liens des blocs (boutons, cartes) : vers une page du site, une page de l'application (une route nommée de
 * `filament-static-pages.links.routes`, par exemple la connexion au B.O.) ou une adresse externe.
 *
 * Données d'un lien : type_lien (page | route | externe), page_id (slug, ou same_page), ancre, route_name,
 * url_externe (par langue quand le multilingue est activé), nouvel_onglet.
 */
class Links
{
    /** @return array<string, string> slug => titre (dans la langue du B.O.) */
    public static function pageOptions(bool $publishedOnly = false): array
    {
        $model = config('filament-static-pages.model');

        if (! $model) {
            return [];
        }

        return $model::query()
            ->when($publishedOnly, fn ($query) => $query->where('status', 'published'))
            ->orderBy('order')
            ->get(['titre', 'slug'])
            ->mapWithKeys(fn ($page) => [$page->slug => Localization::text($page->titre) ?: $page->slug])
            ->all();
    }

    /**
     * Les routes de l'application proposées aux liens : nom de route => libellé. Un libellé peut être une clé de
     * traduction (un B.O. en plusieurs langues).
     *
     * @return array<string, string>
     */
    public static function routeOptions(): array
    {
        return collect(config('filament-static-pages.links.routes', []))
            ->filter(fn ($label, $name) => Route::has($name))
            ->map(fn ($label) => __($label))
            ->all();
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            'page' => 'Page du site',
            ...(static::routeOptions() !== [] ? ['route' => 'Page de l’application'] : []),
            'externe' => 'URL externe',
        ];
    }

    /**
     * Les champs d'un lien, à mettre dans un schéma (Repeater de boutons, carte…).
     *
     * @return array<int, Component>
     */
    public static function fields(bool $withSamePage = true): array
    {
        return [
            Select::make('type_lien')
                ->label('Type de lien')
                ->options(fn () => static::typeOptions())
                ->default('page')
                ->live()
                ->required(),

            Select::make('page_id')
                ->label('Page')
                ->options(fn () => [
                    ...($withSamePage ? ['same_page' => 'Rester sur la page'] : []),
                    ...static::pageOptions(),
                ])
                ->default($withSamePage ? 'same_page' : null)
                ->visible(fn ($get) => $get('type_lien') === 'page')
                ->live()
                ->required(fn ($get) => $get('type_lien') === 'page'),

            TextInput::make('ancre')
                ->label('Ancre')
                ->placeholder('ex: #ma-section')
                ->visible(fn ($get) => $get('type_lien') === 'page')
                ->helperText('Optionnel : section spécifique de la page'),

            Select::make('route_name')
                ->label('Page de l’application')
                ->options(fn () => static::routeOptions())
                ->visible(fn ($get) => $get('type_lien') === 'route')
                ->required(fn ($get) => $get('type_lien') === 'route'),

            Localization::field(
                TextInput::make('url_externe')
                    ->label('URL externe')
                    ->placeholder('https://exemple.com')
                    ->url()
            )->visible(fn ($get) => $get('type_lien') === 'externe'),

            Toggle::make('nouvel_onglet')
                ->label('Ouvrir dans un nouvel onglet')
                ->default(false),
        ];
    }

    /**
     * L'adresse d'un lien, dans la langue de la page affichée. Null si le lien ne mène nulle part (page supprimée,
     * route retirée de la config).
     */
    public static function href(array $link): ?string
    {
        $type = $link['type_lien'] ?? 'externe';

        if ($type === 'page') {
            $anchor = (string) ($link['ancre'] ?? '');
            $slug = $link['page_id'] ?? 'same_page';

            if ($slug === 'same_page' || blank($slug)) {
                return $anchor !== '' ? $anchor : '#';
            }

            return Localization::route(config('filament-static-pages.route.name', 'page'), ['slug' => $slug]).$anchor;
        }

        if ($type === 'route') {
            $name = $link['route_name'] ?? null;

            if (! is_string($name) || ! array_key_exists($name, static::routeOptions())) {
                return null;
            }

            // La langue de la page suit : dans l'adresse (route par langue) ou en paramètre (?lang=en).
            return Localization::routeWithLocaleQuery($name);
        }

        $url = Localization::pick($link['url_externe'] ?? null);

        return is_string($url) && $url !== '' ? $url : null;
    }

    public static function opensInNewTab(array $link): bool
    {
        return (bool) ($link['nouvel_onglet'] ?? false);
    }
}
