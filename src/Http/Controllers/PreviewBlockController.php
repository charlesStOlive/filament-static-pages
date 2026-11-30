<?php

namespace CharlesStOlive\FilamentStaticPages\Http\Controllers;

use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\PageResource;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

class PreviewBlockController
{
    public function __invoke(Request $request, string $key)
    {
        abort_unless(PageResource::canViewAny(), 403);

        $payload = Cache::get("static-page-preview-block:{$key}");

        abort_unless($payload, 404);

        // Multilingue : l'aperçu dans la langue demandée (les champs par langue, les textes de la vue, <html lang>).
        if (Localization::enabled() && in_array($locale = $request->query('locale'), Localization::codes(), true)) {
            App::setLocale($locale);
        }

        return response()
            ->view('filament-static-pages::preview.document', [
                'blockView' => $payload['view'],
                'block' => [
                    'type' => $payload['type'],
                    'data' => $payload['data'],
                ],
                'mode' => 'preview',
                'page' => null,
                'frameId' => $payload['frame_id'],
                'parentOrigin' => $request->getSchemeAndHttpHost(),
            ])
            ->header('X-Robots-Tag', 'noindex');
    }
}
