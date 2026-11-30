<?php

namespace CharlesStOlive\FilamentStaticPages\Support;

use CharlesStOlive\FilamentFrontLocalization\Forms\Localized;
use CharlesStOlive\LivewireLocalization\LocaleRegistry;
use CharlesStOlive\LivewireLocalization\Routing\LocalizedRoutes;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Route;

/**
 * Le multilingue des pages, à activer : `filament-static-pages.localization.enabled`, avec
 * charlesstolive/livewire-localization (la langue des pages, les routes par langue) et
 * charlesstolive/filament-front-localization (les champs par langue du B.O.).
 *
 * Désactivé (les sites d'une seule langue), tout ce qui passe ici rend la valeur telle quelle : une chaîne reste une
 * chaîne, une route reste sa route.
 *
 * Activé :
 * - les textes d'une page (titre, SEO, champs des blocs) sont des tableaux par langue, `['fr' => …, 'en' => …]` ;
 *   une langue vide reprend la langue par défaut (LocaleRegistry::pick()) ;
 * - les routes du front existent dans chaque langue, la langue par défaut sans préfixe : `/pages/x` (`page`) et
 *   `/en/pages/x` (`en.page`) ;
 * - le slug est le même dans toutes les langues.
 */
class Localization
{
    public static function enabled(): bool
    {
        return (bool) config('filament-static-pages.localization.enabled', false)
            && class_exists(LocaleRegistry::class)
            && class_exists(Localized::class);
    }

    /**
     * Activé dans la config, mais un des deux paquets manque : on le dit plutôt que de servir des tableaux de langues.
     */
    public static function assertInstalled(): void
    {
        if (! config('filament-static-pages.localization.enabled', false) || static::enabled()) {
            return;
        }

        throw new \LogicException(
            'filament-static-pages.localization.enabled demande charlesstolive/livewire-localization et '
            .'charlesstolive/filament-front-localization.'
        );
    }

    /** @return array<int, string> les codes des langues, vide quand le multilingue est désactivé */
    public static function codes(): array
    {
        return static::enabled() ? app(LocaleRegistry::class)->codes() : [];
    }

    /** @return array<string, string> code => nom dans sa langue */
    public static function locales(): array
    {
        return static::enabled() ? app(LocaleRegistry::class)->locales() : [];
    }

    public static function defaultLocale(): string
    {
        return static::enabled() ? app(LocaleRegistry::class)->default() : app()->getLocale();
    }

    public static function currentLocale(): string
    {
        return static::enabled()
            ? (app(LocaleRegistry::class)->normalize(app()->getLocale()) ?? static::defaultLocale())
            : app()->getLocale();
    }

    /** Un tableau dont les clés sont des langues : `['fr' => …, 'en' => …]`. */
    public static function isLocalizedValue(mixed $value): bool
    {
        if (! is_array($value) || $value === []) {
            return false;
        }

        $codes = static::codes();

        return $codes !== [] && array_intersect(array_map('strval', array_keys($value)), $codes) !== [];
    }

    /**
     * La valeur d'une langue (la langue en cours par défaut) : remplie, sinon celle de la langue par défaut, sinon la
     * première remplie. Une valeur qui n'est pas un tableau par langue revient telle quelle.
     */
    public static function pick(mixed $value, ?string $locale = null): mixed
    {
        if (! static::isLocalizedValue($value)) {
            return $value;
        }

        return app(LocaleRegistry::class)->pick($value, $locale);
    }

    /** Comme pick(), en texte : un titre, une description. */
    public static function text(mixed $value, ?string $locale = null): string
    {
        $value = static::pick($value, $locale);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Un champ de formulaire par langue (pastilles [FR] [EN]) quand le multilingue est activé, le champ tel quel sinon.
     *
     * $requiredDefault : seule la langue par défaut est obligatoire, les autres la reprennent quand elles sont vides.
     * Sans lui, le `required()` du champ vaut pour toutes les langues.
     */
    public static function field(Field $field, bool $requiredDefault = false): Field|Component
    {
        if (! static::enabled()) {
            return $requiredDefault ? $field->required() : $field;
        }

        $localized = Localized::make($field);

        return $requiredDefault ? $localized->requiredDefault() : $localized;
    }

    /**
     * Les routes du front : dans chaque langue quand le multilingue est activé (livewire-localization,
     * Route::localized()), telles quelles sinon.
     */
    public static function routes(Closure $routes): void
    {
        if (static::enabled()) {
            LocalizedRoutes::register($routes);

            return;
        }

        $routes();
    }

    /** Le nom d'une route du front dans une langue (la langue en cours par défaut) : `page` → `en.page`. */
    public static function routeName(string $name, ?string $locale = null): string
    {
        if (! static::enabled()) {
            return $name;
        }

        $localized = LocalizedRoutes::name($name, $locale ?? static::currentLocale());

        // Une route qui n'existe pas dans chaque langue (le B.O., une page de l'application) garde son nom.
        return Route::has($localized) ? $localized : $name;
    }

    public static function route(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        return route(static::routeName($name, $locale), $parameters, $absolute);
    }

    /** Une route qui existe dans chaque langue (Route::localized) : son adresse dit déjà la langue. */
    public static function isLocalizedRoute(string $name): bool
    {
        if (! static::enabled()) {
            return false;
        }

        foreach (static::codes() as $code) {
            if ($code !== static::defaultLocale() && Route::has(LocalizedRoutes::name($name, $code))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Une page de l'application sans version par langue (la connexion au B.O., un espace client) reçoit la langue de la
     * page qui y mène en paramètre : `/admin/login?lang=en`. Le paramètre est celui de livewire-localization
     * (`query_parameter`), que son middleware `localized.visitor` lit et garde en session.
     */
    public static function routeWithLocaleQuery(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $url = static::route($name, $parameters, locale: $locale);
        $query = config('livewire-localization.query_parameter', 'lang');

        if (! static::enabled() || blank($query) || static::isLocalizedRoute($name)) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query([$query => $locale ?? static::currentLocale()]);
    }

    /** L'accueil du site dans la langue en cours (la page d'accueil du plugin, sinon la racine). */
    public static function homeUrl(?string $locale = null): string
    {
        return Route::has('home') ? static::route('home', locale: $locale) : url('/');
    }

    /**
     * Une adresse interne écrite dans un contenu (`/pages/contact#acces`), dans la langue de la page affichée :
     * `/en/pages/contact#acces` sur une page anglaise. Seules les adresses des routes par langue changent ; une adresse
     * externe, une ancre seule ou une route sans langue (le B.O.) restent telles quelles.
     */
    public static function url(string $url, ?string $locale = null): string
    {
        if (! static::enabled() || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $url;
        }

        $locale ??= static::currentLocale();
        $fragment = '';

        if (($hash = strpos($url, '#')) !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        if ($url === '') {
            return $fragment;
        }

        $absolute = url($url);

        if (LocalizedRoutes::localeOfUrl($absolute) === null) {
            return $url.$fragment;
        }

        $localized = LocalizedRoutes::url($locale, $absolute);

        if ($localized === null) {
            return $url.$fragment;
        }

        $path = parse_url($localized, PHP_URL_PATH) ?: '/';
        $query = parse_url($localized, PHP_URL_QUERY);

        return $path.($query ? '?'.$query : '').$fragment;
    }

    /**
     * La même page dans chaque langue, pour le sélecteur de langue et les liens `hreflang` : code => adresse. Vide quand
     * le multilingue est désactivé ou que la page n'a pas de route par langue.
     *
     * @return array<string, string>
     */
    public static function alternates(): array
    {
        if (! static::enabled()) {
            return [];
        }

        $urls = [];

        foreach (static::codes() as $code) {
            $url = LocalizedRoutes::url($code);

            if ($url === null) {
                return [];
            }

            $urls[$code] = $url;
        }

        return $urls;
    }
}
