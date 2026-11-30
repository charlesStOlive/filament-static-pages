<?php

namespace CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Schemas;

use CharlesStOlive\FilamentStaticPages\Blocks\PageBlockRegistry;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Toute la largeur : le formulaire a deux colonnes par défaut, la grille n'en aurait qu'une.
                Grid::make(4)->columnSpanFull()->schema([
                    Section::make('Contenu')
                        ->schema([
                            Builder::make('contents')
                                ->label('Blocs de contenu')
                                ->blockPreviews()
                                ->collapsible()
                                ->cloneable()
                                ->grow()
                                ->blockNumbers(false)
                                ->editAction(
                                    fn($action) => $action
                                        ->modalWidth(Width::SevenExtraLarge)
                                        ->modalSubmitActionLabel('Voir les modifications')
                                )
                                ->extraItemActions([
                                    Action::make('toggleVisibility')
                                        ->icon('heroicon-o-eye-slash')
                                        ->label('Basculer la visibilité')
                                        ->action(function (array $arguments, Builder $component): void {
                                            $state = $component->getState();
                                            $itemId = $arguments['item'];

                                            $currentValue = $state[$itemId]['data']['is_hidden'] ?? false;
                                            $state[$itemId]['data']['is_hidden'] = ! $currentValue;

                                            $component->state($state);
                                        }),
                                ])
                                ->blocks(app(PageBlockRegistry::class)->filamentBlocks()),
                        ])
                        ->columnSpan(3),

                    Section::make('Détails de la page')
                        ->schema([
                            Localization::field(
                                TextInput::make('titre')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, $state, $set, Field $component) {
                                        // À la création, le slug suit le titre (celui de la langue par défaut en
                                        // multilingue : le slug est commun aux langues).
                                        if ($operation !== 'create' || ! self::isDefaultLocaleField($component)) {
                                            return;
                                        }

                                        $set('slug', Str::slug((string) $state));
                                    }),
                                requiredDefault: true,
                            ),

                            TextInput::make('slug')
                                ->required()
                                ->suffixAction(self::getPreviewAction()),

                            Select::make('status')
                                ->label('Statut')
                                ->options([
                                    'draft' => 'Brouillon',
                                    'published' => 'Publié',
                                    'archived' => 'Archivé',
                                ])
                                ->default('draft'),

                            Toggle::make('is_homepage')
                                ->label('Page d’accueil')
                                ->helperText('Une seule page peut être définie comme page d’accueil'),

                            Toggle::make('is_in_header')
                                ->label('Afficher dans le header'),

                            Toggle::make('is_in_footer')
                                ->label('Afficher dans le footer'),

                            Toggle::make('has_form')
                                ->label('Afficher le formulaire de contact'),

                            Localization::field(
                                Textarea::make('meta_description')
                                    ->label('Description SEO')
                                    ->rows(3)
                                    ->maxLength(160)
                            ),

                            Localization::field(
                                TextInput::make('meta_keywords')
                                    ->label('Mots-clés SEO')
                            ),

                            DateTimePicker::make('published_at')
                                ->label('Date de publication'),
                        ])
                        ->footerActions([
                            Action::make('save')
                                ->label('Sauvegarder')
                                ->button()
                                ->color('success')
                                ->action(fn(EditRecord $livewire) => $livewire->save()),
                            ...self::getPagePreviewActions(),
                        ])
                        // Multilingue : une pastille [FR] [EN] dans l'en-tête choisit la langue de tous les champs.
                        ->when(Localization::enabled(), fn (Section $section) => $section->localized())
                        ->columnSpan(1),
                ]),
            ]);
    }

    /** Le champ du titre de la langue par défaut (ou le seul, sans multilingue). */
    protected static function isDefaultLocaleField(Field $component): bool
    {
        if (! Localization::enabled()) {
            return true;
        }

        return str_ends_with((string) $component->getStatePath(isAbsolute: false), '.'.Localization::defaultLocale());
    }

    /**
     * « Prévisualiser la page » : un bouton par langue en multilingue (la page publiée, dans cette langue), un seul sinon.
     *
     * @return array<int, Action>
     */
    public static function getPagePreviewActions(): array
    {
        $locales = Localization::enabled() ? Localization::codes() : [null];

        return array_map(
            fn (?string $locale): Action => self::getPreviewAction($locale)
                ->label($locale ? 'Prévisualiser ('.strtoupper($locale).')' : 'Prévisualiser la page')
                ->button()
                ->color('info')
                ->size('sm'),
            $locales,
        );
    }

    /** La page publiée dans un nouvel onglet, dans une langue (la langue par défaut sans elle). */
    public static function getPreviewAction(?string $locale = null): Action
    {
        return Action::make($locale ? "preview_{$locale}" : 'preview')
            ->icon('heroicon-o-eye')
            ->tooltip('Prévisualiser la page')
            ->url(
                fn ($get) => $get('slug')
                    ? Localization::route(config('filament-static-pages.route.name', 'page'), ['slug' => $get('slug')], locale: $locale ?? Localization::defaultLocale())
                    : null
            )
            ->openUrlInNewTab()
            ->color('gray')
            ->disabled(fn ($get) => $get('status') !== 'published');
    }
}
