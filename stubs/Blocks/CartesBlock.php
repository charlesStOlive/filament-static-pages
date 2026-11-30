<?php

namespace App\Filament\StaticPages\Blocks;

use CharlesStOlive\FilamentStaticPages\Blocks\Concerns\HasPageBlockFields;
use CharlesStOlive\FilamentStaticPages\Blocks\PageBlock;
use CharlesStOlive\FilamentStaticPages\Support\Links;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/**
 * Des cartes côte à côte, chacune avec un titre, un texte et un bouton : les accès d'une page d'accueil (« Vous êtes
 * bénévole… », « Vous êtes parrain… »), des offres, des services. Le bouton mène à une page du site, une page de
 * l'application (filament-static-pages.links.routes) ou une adresse externe.
 */
class CartesBlock extends PageBlock
{
    use HasPageBlockFields;

    public static function type(): string
    {
        return 'cartes';
    }

    public static function label(): string
    {
        return 'Cartes';
    }

    /** @return array<string, string> les icônes proposées (Heroicons) */
    public static function icons(): array
    {
        return [
            'heroicon-o-user-group' => 'Équipe',
            'heroicon-o-heart' => 'Cœur',
            'heroicon-o-lock-closed' => 'Cadenas',
            'heroicon-o-user-circle' => 'Compte',
            'heroicon-o-globe-alt' => 'Monde',
            'heroicon-o-envelope' => 'Courrier',
            'heroicon-o-academic-cap' => 'École',
        ];
    }

    public static function schema(): array
    {
        return [
            ...static::baseFields(),

            static::localized(TextInput::make('titre')->label('Titre de la section')),
            static::localized(Textarea::make('introduction')->label('Introduction')->rows(2)),

            Repeater::make('cartes')
                ->label('Cartes')
                ->schema([
                    static::localized(TextInput::make('titre')->label('Titre'), requiredDefault: true),
                    static::localized(Textarea::make('texte')->label('Texte')->rows(3)),

                    Grid::make(2)->schema([
                        Select::make('icone')
                            ->label('Icône')
                            ->options(static::icons())
                            ->placeholder('Aucune'),

                        Select::make('couleur')
                            ->label('Couleur')
                            ->options([
                                'primary' => 'Primaire',
                                'secondary' => 'Secondaire',
                                'tertiary' => 'Tertiaire',
                            ])
                            ->default('primary')
                            ->selectablePlaceholder(false),
                    ]),

                    static::localized(TextInput::make('bouton')->label('Texte du bouton')),

                    Section::make('Lien du bouton')
                        ->schema(Links::fields(withSamePage: false))
                        ->columns(2)
                        ->compact(),
                ])
                ->minItems(1)
                ->maxItems(4)
                ->defaultItems(2)
                ->collapsible()
                ->cloneable()
                ->addActionLabel('Ajouter une carte')
                ->itemLabel(fn (array $state): ?string => Localization::text($state['titre'] ?? null) ?: null),
        ];
    }
}
