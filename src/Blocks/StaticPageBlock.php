<?php

namespace CharlesStOlive\FilamentStaticPages\Blocks;

use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Forms\Components\Builder\Block;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class StaticPageBlock extends Block
{
    public function renderPreview(array $data): View
    {
        $key = (string) Str::uuid();
        $frameId = 'static-page-preview-'.Str::uuid()->toString();

        Cache::put(
            "static-page-preview-block:{$key}",
            [
                'type' => $this->getName(),
                'view' => $this->evaluate($this->preview),
                'data' => $data,
                'frame_id' => $frameId,
            ],
            now()->addMinutes(10),
        );

        // Une adresse par langue (multilingue) : l'aperçu se bascule de FR à EN sans requête au B.O.
        $locales = Localization::enabled() ? Localization::codes() : [null];
        $urls = [];

        foreach ($locales as $locale) {
            $urls[$locale ?? 'default'] = URL::temporarySignedRoute(
                'filament-static-pages.preview.block',
                now()->addMinutes(10),
                array_filter(['key' => $key, 'locale' => $locale]),
            );
        }

        return view('filament-static-pages::preview.iframe', [
            'frameId' => $frameId,
            'urls' => $urls,
            // D'abord dans la langue du B.O. (celle du compte), si la page l'a.
            'defaultLocale' => array_key_exists(Localization::currentLocale(), $urls) ? Localization::currentLocale() : array_key_first($urls),
        ]);
    }
}
