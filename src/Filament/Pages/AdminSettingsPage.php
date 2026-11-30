<?php

namespace CharlesStOlive\FilamentStaticPages\Filament\Pages;

use BackedEnum;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class AdminSettingsPage extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static bool $requiresPermission = true;

    public static function getSettings(): string
    {
        return static::$settings ?? config('filament-static-pages.settings.class');
    }

    public static function canAccess(): bool
    {
        return ! Gate::has(static::class) || Gate::allows(static::class);
    }

    public function canEdit(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        parent::mount();
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        parent::save();
    }

    protected static ?string $navigationLabel = 'Paramètres CMS';

    public static function getNavigationGroup(): ?string
    {
        return config('filament-static-pages.filament.navigation_group', 'CMS');
    }

    protected static ?string $title = 'Paramètres du site';

    protected static ?int $navigationSort = 99;

    /**
     * Les sections du formulaire, dans l'ordre. Une application garde celles qui la concernent et ajoute les siennes en
     * redéfinissant cette méthode : `return [$this->appearanceSection(), $this->constructionSection()];`.
     *
     * @return array<int, Section>
     */
    protected function getFormSections(): array
    {
        return [
            $this->contactSection(),
            $this->appearanceSection(),
            $this->constructionSection(),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->getFormSections());
    }

    protected function contactSection(): Section
    {
        return Section::make('Informations de contact')
            ->description('Configurez les informations de contact de votre organisation')
            ->schema([
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->placeholder('admin@example.com'),

                TextInput::make('telephone')
                    ->label('Téléphone')
                    ->tel()
                    ->required()
                    ->placeholder('+33 1 23 45 67 89'),

                Textarea::make('adresse')
                    ->label('Adresse')
                    ->required()
                    ->rows(3),

                Textarea::make('horaire')
                    ->label('Horaires')
                    ->required()
                    ->rows(3),

                TextInput::make('mailRecepteur')
                    ->label('Email récepteur (formulaire de contact)')
                    ->email()
                    ->required(),
            ])
            ->columns(2);
    }

    protected function appearanceSection(): Section
    {
        return Section::make('Apparence')
            ->description('Personnalisez l\'apparence de votre site')
            ->schema([
                // Multilingue : un logo par langue (la langue par défaut quand une langue n'a pas le sien).
                Localization::field($this->logoUpload('logo', 'Logo')),

                Textarea::make('footerText')
                    ->label('Texte du footer')
                    ->required()
                    ->rows(2),
            ]);
    }

    /** Un envoi de logo (disque public, dossier logos), à envelopper par Localization::field() pour un logo par langue. */
    protected function logoUpload(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('logos')
            ->acceptedFileTypes(['image/png', 'image/jpg', 'image/jpeg', 'image/svg+xml', 'image/webp'])
            ->maxSize(2048);
    }

    protected function constructionSection(): Section
    {
        return Section::make('Mode maintenance')
            ->description('Lorsqu\'activé, seuls les administrateurs connectés voient le site')
            ->schema([
                Toggle::make('construction.activate')
                    ->label('Activer le mode maintenance')
                    ->live(),

                Group::make()
                    ->schema([
                        Localization::field(
                            TextInput::make('construction.titre')
                                ->label('Titre de la page de maintenance')
                                ->placeholder('Site en maintenance'),
                            requiredDefault: true,
                        ),

                        Localization::field(
                            Textarea::make('construction.description')
                                ->label('Description')
                                ->rows(3),
                            requiredDefault: true,
                        ),
                    ])
                    ->visible(fn (callable $get) => $get('construction.activate'))
                    ->columns(1),
            ]);
    }
}
