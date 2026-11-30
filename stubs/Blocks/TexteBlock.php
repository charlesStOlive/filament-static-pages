<?php

namespace App\Filament\StaticPages\Blocks;

use CharlesStOlive\FilamentStaticPages\Blocks\Concerns\HasPageBlockFields;
use CharlesStOlive\FilamentStaticPages\Blocks\PageBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/**
 * Un titre et un texte mis en forme : une page de mentions légales, une politique de confidentialité, une section
 * d'article. Textes par langue quand le multilingue est activé.
 */
class TexteBlock extends PageBlock
{
    use HasPageBlockFields;

    public static function type(): string
    {
        return 'texte';
    }

    public static function label(): string
    {
        return 'Texte';
    }

    public static function schema(): array
    {
        return [
            ...static::baseFields(),

            static::localized(TextInput::make('titre')->label('Titre')),

            Grid::make(2)->schema([
                Select::make('niveau_titre')
                    ->label('Niveau du titre')
                    ->options([
                        'h1' => 'Titre de la page (h1)',
                        'h2' => 'Titre de section (h2)',
                    ])
                    ->default('h2')
                    ->selectablePlaceholder(false),

                Select::make('largeur')
                    ->label('Largeur')
                    ->options([
                        'etroite' => 'Étroite (lecture)',
                        'large' => 'Large',
                    ])
                    ->default('etroite')
                    ->selectablePlaceholder(false),
            ]),

            static::fullEditor('content', 'Texte'),
        ];
    }
}
