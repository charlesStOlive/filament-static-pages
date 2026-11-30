<?php

namespace CharlesStOlive\FilamentStaticPages\Models;

use CharlesStOlive\FilamentStaticPages\Casts\LocalizedValue;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'titre',
        'meta_data',
        'contents',
        'statics',
        'key_word',
        'slug',
        'status',
        'is_homepage',
        'is_in_header',
        'is_in_footer',
        'has_form',
        'meta_description',
        'meta_keywords',
        'published_at',
        'order',
    ];

    /**
     * titre, meta_description et meta_keywords : une chaîne, ou un tableau par langue quand le multilingue est activé
     * (Support\Localization). Pour l'affichage, localizedTitle() & co. rendent la langue en cours.
     */
    protected $casts = [
        'titre' => LocalizedValue::class,
        'meta_description' => LocalizedValue::class,
        'meta_keywords' => LocalizedValue::class,
        'meta_data' => 'array',
        'contents' => 'array',
        'statics' => 'array',
        'is_homepage' => 'boolean',
        'is_in_header' => 'boolean',
        'is_in_footer' => 'boolean',
        'has_form' => 'boolean',
        'published_at' => 'datetime',
        'order' => 'integer',
    ];

    /** Le titre dans une langue (la langue en cours par défaut), la langue par défaut quand elle est vide. */
    public function localizedTitle(?string $locale = null): string
    {
        return Localization::text($this->titre, $locale);
    }

    public function localizedMetaDescription(?string $locale = null): ?string
    {
        return Localization::text($this->meta_description, $locale) ?: null;
    }

    public function localizedMetaKeywords(?string $locale = null): ?string
    {
        return Localization::text($this->meta_keywords, $locale) ?: null;
    }

    /** L'adresse publique de la page dans une langue (la langue en cours par défaut). */
    public function url(?string $locale = null): string
    {
        return Localization::route(config('filament-static-pages.route.name', 'page'), ['slug' => $this->slug], locale: $locale);
    }

    public function getTable(): string
    {
        return config('filament-static-pages.table_name', 'cms_pages');
    }

    protected static function booted(): void
    {
        static::saving(function (self $page): void {
            if (! $page->is_homepage) {
                return;
            }

            static::query()
                ->whereKeyNot($page->getKey())
                ->update([
                    'is_homepage' => false,
                ]);
        });
    }
}
