# filament-static-pages

Plugin [Filament 5](https://filamentphp.com) pour gérer des **pages statiques avec un éditeur de blocs** dans une application Laravel.

Le package fournit toute l'infrastructure (modèle, ressource Filament, Livewire, registres de blocs) tandis que les blocs, les vues et les classes applicatives sont **publiés dans votre application** via la commande d'installation.

---

## Prérequis

| Dépendance | Version |
|---|---|
| PHP | `^8.3` |
| Laravel | `^13.0` |
| Livewire | `^4.0` |
| Filament | `^5.0` |
| filament/spatie-laravel-settings-plugin | `^5.0` |

---

## Installation

```bash
composer require charlesstolive/filament-static-pages
php artisan filament-static-pages:install
```

La commande installe **par morceaux**. Le socle vient toujours ; les autres se choisissent (liste à cocher, ou
`--parts=`) :

| Morceau | Ce qu'il publie | Pour |
|---|---|---|
| socle (toujours) | `config/filament-static-pages.php` (blocs, réglages et langues selon les morceaux choisis), migration `cms_pages`, migration de spatie/laravel-settings si l'application ne l'a pas | tout site |
| `reglages` | `App\Settings\AdminSettings`, sa migration (`database/settings`), `App\Filament\Pages\AdminSettingsPage` (contact, logo, pied de page, mode construction) | un site vitrine |
| `essentiel` | blocs **Texte** (titre + texte mis en forme : mentions légales, RGPD) et **Cartes** (cartes avec titre, texte, bouton : accès d'une page d'accueil), leurs vues. Tailwind et sa typographie seulement | tout site |
| `vitrine` | blocs Hero et Contenu multiple, 3 sous-blocs, leurs vues et composants partagés, `layouts/front` et `construction`, en-tête et pied, CSS, JS (`frontApp`, animations), images (masques, pinceaux), vue du widget de construction | le site vitrine complet |
| `contact` | `App\Livewire\ContactForm`, sa vue, le courriel, le bloc de formulaire | un site avec formulaire de contact |

```bash
php artisan filament-static-pages:install                                    # liste à cocher (tout coché)
php artisan filament-static-pages:install --parts=essentiel --localized      # pages légales et accueil, multilingue
php artisan filament-static-pages:install --parts=reglages,essentiel,vitrine,contact --no-interaction
```

| Option | Description |
|---|---|
| `--parts=` | Les morceaux, séparés par des virgules (`--no-interaction` sans `--parts` : tous) |
| `--localized` | Multilingue (voir plus bas) ; sur un site qui a déjà la table, publie aussi la migration de passage |
| `--force` | Écrase les fichiers déjà présents (la config comprise) |
| `--skip-migrations` | Ne propose pas de lancer les migrations |

Rien n'est écrasé sans `--force` : la commande se relance pour ajouter un morceau. Un fichier déjà là est laissé tel
quel et listé à la fin ; la config existante n'est pas réécrite (ajouter à la main les blocs d'un nouveau morceau).

Classes et vues publiées : `app/Filament/StaticPages/Blocks`, `app/Filament/StaticPages/SubBlocks`,
`resources/views/components/filament-static-pages/blocks/…` (une vue par bloc : `{type}.blade.php`).

`AdminSettingsPage` est une sous-classe légère de la page fournie par le package. Pour une application déjà
installée, remplacer l'ancienne copie de la page par :

```php
namespace App\Filament\Pages;

class AdminSettingsPage extends \CharlesStOlive\FilamentStaticPages\Filament\Pages\AdminSettingsPage
{
}
```

La classe de settings vient de `filament-static-pages.settings.class`. La page est faite de sections
(`contactSection()`, `appearanceSection()`, `constructionSection()`, et `logoUpload()` pour un envoi de logo) : une
application garde les siennes en redéfinissant `getFormSections()`. Ne pas relancer l'installation avec `--force` sur un
site personnalisé.

---

## Multilingue

Désactivé par défaut : un site d'une seule langue ne voit aucun changement. Pour l'activer :

```php
// config/filament-static-pages.php
'localization' => ['enabled' => true],
```

avec [`charlesstolive/livewire-localization`](https://github.com/charlesStOlive/livewire-localization) (les langues :
`config/livewire-localization.php`) et
[`charlesstolive/filament-front-localization`](https://github.com/charlesStOlive/filament-front-localization) (les
champs par langue du B.O.). Sans eux, l'activation lève une erreur claire.

- **Routes par langue** : la langue par défaut sans préfixe, les autres avec : `/` et `/en` (`home`, `en.home`),
  `/pages/contact` et `/en/pages/contact` (`page`, `en.page`). Le middleware de livewire-localization pose la langue de
  la requête : `app()->getLocale()`, `__()` et `<html lang>` suivent.
- **Le slug est commun aux langues.**
- **Champs par langue dans le B.O.** (pastilles [FR] [EN]) : le titre et le SEO de la page, et dans les blocs ce qui
  passe par `titleEditor()`, `fullEditor()`, `actionsEditor()` (texte du bouton, URL externe) ou `static::localized()`.
  Seule la langue par défaut est obligatoire pour un champ requis.
- **Front** : une langue vide reprend la langue par défaut (`LocaleRegistry::pick()`). Les vues des blocs reçoivent
  les données déjà dans la langue de la page (`BlockDataParser`) : une vue de bloc n'a rien à changer. Les liens vers
  les pages du site écrits dans un texte (`/pages/x`) mènent à la page de la même langue (`/en/pages/x`).
- **Données** : titre, description et mots-clés SEO sont des tableaux par langue en JSON (`{"fr": "…", "en": "…"}`), les
  champs des blocs aussi dans `contents`. Une valeur enregistrée avant (une chaîne) reste lisible et devient la langue
  par défaut au prochain enregistrement. Un site existant qui passe au multilingue lance d'abord
  `filament-static-pages:install --localized` : la migration `localize_cms_pages_table` met `titre` et `meta_keywords` en
  colonnes texte.
- Les réglages : `Localization::field()` dans la page de réglages donne un logo et des textes de construction par
  langue ; le logo partagé aux vues (`$siteLogo`) est celui de la langue de la page.

Dans un bloc de l'application :

```php
use CharlesStOlive\FilamentStaticPages\Blocks\Concerns\HasPageBlockFields;

public static function schema(): array
{
    return [
        ...static::baseFields(),
        static::localized(TextInput::make('titre')->label('Titre'), requiredDefault: true),
        static::localized(Textarea::make('texte')->label('Texte')),
        static::fullEditor('contenu', 'Contenu'),          // par langue quand le multilingue est activé
    ];
}
```

Dans les vues, `CharlesStOlive\FilamentStaticPages\Support\Localization` :

| | |
|---|---|
| `Localization::enabled()` | le multilingue est-il activé (et ses deux paquets installés) |
| `Localization::pick($valeur)`, `::text($valeur)` | la valeur de la langue en cours d'un tableau par langue (une chaîne revient telle quelle) |
| `Localization::route('page', ['slug' => 'x'])`, `::homeUrl()` | une route du front dans la langue en cours (une route sans langue garde la sienne) |
| `Localization::url('/pages/x#a')` | une adresse interne dans la langue en cours |
| `Localization::alternates()` | la page courante dans chaque langue |
| `$page->localizedTitle()`, `->localizedMetaDescription()`, `->url()` | sur le modèle `Page` |

Composants du front :

```blade
<head>
    <x-filament-static-pages::alternate-links />      {{-- <link rel="alternate" hreflang="…"> --}}
</head>

<x-filament-static-pages::locale-switcher />           {{-- FR | EN, la même page dans l'autre langue --}}
<x-filament-static-pages::locale-switcher :short="false" class="text-white" active-class="font-bold" link-class="hover:underline" />
```

Ils n'affichent rien quand le multilingue est désactivé. Le layout, l'en-tête et le pied publiés par `vitrine` les
utilisent déjà.

## Liens des blocs

Les boutons (`actionsEditor()`) et les cartes mènent à une **page du site**, une **adresse externe** (par langue en
multilingue), ou une **page de l'application** : une route nommée déclarée dans la config.

```php
'links' => [
    'routes' => [
        'filament.admin.auth.login' => 'Connexion au B.O.',    // libellé, ou clé de traduction
        'espace-parrain.login' => 'site.links.sponsor_login',
    ],
],
```

Seules ces routes sont proposées et suivies ; une route qui existe dans chaque langue est donnée dans la langue de la
page. Une route qui n'a qu'une adresse (la connexion au B.O.) reçoit la langue de la page en paramètre :
`/admin/login?lang=en` (`livewire-localization.query_parameter`). Le middleware `localized.visitor` de
livewire-localization l'applique à la page visée et la garde en session. Dans une vue : `Links::href($lien)` (null si le lien ne mène plus nulle part) et `Links::opensInNewTab($lien)`.
Dans un bloc : `...Links::fields()` donne les champs d'un lien.

---

## Enregistrement du plugin

Dans votre `PanelProvider` :

```php
use CharlesStOlive\FilamentStaticPages\FilamentStaticPagesPlugin;
use CharlesStOlive\FilamentStaticPages\Filament\Widgets\ConstructionModeWidget;
use App\Filament\Pages\AdminSettingsPage;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(FilamentStaticPagesPlugin::make())
        ->pages([AdminSettingsPage::class])
        ->widgets([ConstructionModeWidget::class]);
}
```

Pour désactiver la ressource Filament intégrée :

```php
FilamentStaticPagesPlugin::make()->pageResource(false)
```

## Permissions

Le package reste utilisable sans `filament-permission-manager`. Avec ce socle installé et enregistré dans le
panel, conserver `authorization.fallback_policy` et `authorization.declared_permissions` activés.

| Permission | Accès |
|---|---|
| `panels.admin.access` | Entrée du panel `admin` (modèle utilisateur du socle de permissions) |
| `cms.page.viewany` | Liste des pages et aperçu signé des blocs |
| `cms.page.view` | Lecture d'une fiche |
| `cms.page.create` | Création |
| `cms.page.edit` | Modification, publication, page d'accueil, menus et ordre |
| `cms.page.delete` | Suppression, y compris en masse |
| `pages.adminsettings.viewany` | Paramètres CMS, y compris leur enregistrement |
| `widgets.constructionmode.viewany` | Widget et bascule du mode construction |

Le préfixe `cms.page` est épinglé : déplacer la ressource dans le menu ne renomme pas ses permissions.
Une permission de liste seule ne permet ni les bascules dans le tableau, ni le réordonnancement, ni les
modifications ou suppressions. Les paramètres et le widget revérifient leur permission côté serveur.
Le lien du widget vers les paramètres n'apparaît que si cette page est autorisée.

```bash
php artisan migrate
php artisan permissions:sync --force
```

Attribuer ensuite les permissions aux rôles voulus, sans `--cleanup`. Les pages publiées restent publiques,
sans permission CMS. En maintenance, seuls les utilisateurs connectés autorisés à lister les pages contournent
la page de construction. Une page d'accueil en brouillon n'est jamais servie au public.

---

## Configuration

```php
// config/filament-static-pages.php

return [
    'table_name' => 'cms_pages',

    'model' => Page::class,

    'route' => [
        'enabled' => true,
        'prefix'  => 'pages',
        'name'    => 'page',
        'middleware' => ['web'],
    ],

    'front' => [
        'layout' => 'layouts.front',
        'alpine_root' => 'frontApp()',   // composant Alpine racine de l'aperçu des blocs (null : aucun)
    ],

    'localization' => ['enabled' => false],   // voir « Multilingue »

    'links' => ['routes' => []],               // voir « Liens des blocs »

    'settings' => [
        'class' => \App\Settings\AdminSettings::class,   // null : ni logo ni mode construction
        'logo_key' => 'logo',
    ],

    'filament' => [
        'register_resource'  => true,
        'navigation_group'   => 'CMS',
        'navigation_label'   => 'Pages',
        'navigation_icon'    => 'heroicon-o-rectangle-stack',
    ],

    // Blocs disponibles dans l'éditeur
    'blocks' => [
        HeroBlock::class,
        NewContentBlock::class,
    ],

    // Sous-blocs pour NewContentBlock
    'sub_blocks' => [
        TextePhotoSubBlock::class,
        PhotoTexteSubBlock::class,
        TexteTexteSubBlock::class,
    ],

    // Plugins RichEditor actifs
    'rich_editor' => [
        'plugins' => [
            PageLinkPlugin::class,
            OrderedListPlugin::class,
        ],
    ],
];
```

---

## Créer un bloc personnalisé

Créez une classe dans `app/Filament/StaticPages/Blocks/` qui étend `PageBlock` :

```php
namespace App\Filament\StaticPages\Blocks;

use CharlesStOlive\FilamentStaticPages\Blocks\PageBlock;
use CharlesStOlive\FilamentStaticPages\Blocks\Concerns\HasPageBlockFields;
use Filament\Forms\Components\TextInput;

class MonBlock extends PageBlock
{
    use HasPageBlockFields;

    public static function type(): string
    {
        return 'mon-block';
    }

    public static function label(): string
    {
        return 'Mon bloc';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('titre')->label('Titre'),
            static::fullEditor('contenu'),
        ];
    }
}
```

Puis publiez la vue correspondante dans :
`resources/views/components/filament-static-pages/blocks/mon-block.blade.php`

Et déclarez le bloc dans la config :

```php
'blocks' => [
    MonBlock::class,
],
```

---

## Créer un sous-bloc personnalisé

Créez une classe dans `app/Filament/StaticPages/SubBlocks/` qui implémente `SubBlockContract` :

```php
namespace App\Filament\StaticPages\SubBlocks;

use CharlesStOlive\FilamentStaticPages\Blocks\SubBlocks\Contracts\SubBlockContract;
use Filament\Forms\Components\TextInput;

class MonSousBloc implements SubBlockContract
{
    public static function type(): string   { return 'mon-sous-bloc'; }
    public static function label(): string  { return 'Mon sous-bloc'; }
    public static function schema(): array  { return [TextInput::make('texte')]; }
    public static function view(): string
    {
        return 'components.filament-static-pages.blocks.sub.mon-sous-bloc';
    }
}
```

Publiez la vue dans :
`resources/views/components/filament-static-pages/blocks/sub/mon-sous-bloc.blade.php`

Déclarez le sous-bloc dans la config :

```php
'sub_blocks' => [
    MonSousBloc::class,
],
```

---

## CSS, JS & Tailwind v4

### B.O.

Les vues du plugin dans le B.O. (aperçu des blocs, widget du mode construction) ont leur propre feuille,
`resources/css/filament-static-pages.css` (classes `fi-sp-*`, couleurs des variables de Filament), déclarée par
`FilamentAsset` dans le service provider : le thème du panel de l'application n'a pas à scanner le plugin. Elle est
publiée dans `public/css/charlesstolive/filament-static-pages/` par `php artisan filament:assets` (lancé par
`filament:upgrade` à chaque `composer update`) : à committer avec les autres assets publiés si l'application les garde
dans git.

### Front

Le fichier `resources/css/filament-static-pages.css` publié contient les classes utilitaires front (boutons, animations, effets de masque).

Dans votre fichier CSS d'entrée principal (ex. `resources/css/front.css`) :

```css
/* Scan des vues du package pour les classes Tailwind */
@source "../../../vendor/charlesstolive/filament-static-pages/resources/views/**/*.blade.php";

@import "./sp/filament-static-pages.css";
```

> **Important** : `@source` doit être dans le fichier d'entrée racine déclaré dans `vite.config.js`, pas dans un fichier importé.

### JS front

Le dossier `resources/js/front/` publié contient l'app Alpine (animations, composants, FrontApp).

Dans votre `vite.config.js`, ajoutez l'entrée :

```js
input: [
    // ... vos entrées existantes
    'resources/js/front/index.js',
],
```

---

## Mode construction

Le widget `ConstructionModeWidget` (fourni directement par le plugin, namespace `CharlesStOlive\FilamentStaticPages\Filament\Widgets`) permet d'activer/désactiver le mode maintenance depuis le dashboard Filament.

Il s'appuie sur `AdminSettings::construction` (champ `array` avec `enabled`, `titre`, `description`).

Visible par tout le panel, sauf si l'application gère les permissions : le widget déclare
`$requiresPermission` et demande au Gate une ability au nom de sa classe. Avec filament-permission-manager,
il faut la permission `widgets.constructionmode.viewany` (créée par `permissions:sync`).

Pour intercepter les requêtes front en mode maintenance, ajoutez un middleware :

```php
// app/Http/Middleware/CheckConstructionMode.php
if ($settings->construction['enabled'] ?? false) {
    return redirect()->route('construction');
}
```

---

## Plugins RichEditor intégrés

| Plugin | Description |
|---|---|
| `PageLinkPlugin` | Lien vers une page interne publiée (liste déroulante auto-alimentée) ; l'adresse suit le préfixe des routes, et la langue de la page en multilingue |
| `OrderedListPlugin` | Liste ordonnée avec numéro de départ personnalisable |

Ces plugins sont automatiquement disponibles dans `HasPageBlockFields::fullEditor()` selon la config `rich_editor.plugins`.

---

## Licence

MIT
