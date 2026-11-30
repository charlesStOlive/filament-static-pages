<?php

namespace CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages;

use BackedEnum;
use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Pages\CreatePage;
use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Pages\EditPage;
use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Pages\ListPages;
use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Schemas\PageForm;
use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\Tables\PagesTable;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class PageResource extends Resource
{
    protected static ?string $permissionPrefix = 'cms.page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'titre';

    /** Le titre d'une page (fil d'Ariane, en-tête), dans la langue du B.O. quand il est par langue. */
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record ? (Localization::text($record->titre) ?: $record->slug) : parent::getRecordTitle($record);
    }

    public static function getModel(): string
    {
        return config('filament-static-pages.model');
    }

    public static function getNavigationGroup(): ?string
    {
        return config('filament-static-pages.filament.navigation_group', 'CMS');
    }

    public static function getNavigationLabel(): string
    {
        return config('filament-static-pages.filament.navigation_label', 'Pages');
    }

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
