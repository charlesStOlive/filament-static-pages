<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- CSS FRONT uniquement --}}
    <script>
        window.__previewMode = true
    </script>
    @livewireStyles
    @vite(['resources/css/front/front.css', 'resources/js/front/index.js'])
    @if (class_exists(\CharlesStOlive\FilamentUi\Colors\UiColors::class))
        <x-dynamic-component component="filament-ui::colors" />
    @endif

    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            background: white;
            overflow: hidden;
        }

        body {
            width: 100%;
        }
    </style>
</head>

{{-- Le composant Alpine racine du front (frontApp() du kit vitrine) ; null dans la config : aucun. --}}
@php($alpineRoot = config('filament-static-pages.front.alpine_root', 'frontApp()'))
<body @if ($alpineRoot) x-data="{{ $alpineRoot }}" @endif>
    @include($blockView, [
        'block' => $block,
        'mode' => $mode,
        'page' => $page,
    ])
    @livewireScripts
    <script>
        (() => {
            const frameId = @js($frameId);
            const parentOrigin = @js($parentOrigin);

            let lastHeight = 0;

            const getHeight = () => {
                const body = document.body;
                const html = document.documentElement;

                return Math.ceil(Math.max(
                    body.scrollHeight,
                    body.offsetHeight,
                    html.clientHeight,
                    html.scrollHeight,
                    html.offsetHeight
                ));
            };

            const sendHeight = () => {
                requestAnimationFrame(() => {
                    const height = getHeight();

                    if (Math.abs(height - lastHeight) < 2) {
                        return;
                    }

                    lastHeight = height;

                    window.parent.postMessage({
                        type: 'static-page-preview:resize',
                        frameId,
                        height,
                    }, parentOrigin);
                });
            };

            const observer = new ResizeObserver(sendHeight);

            observer.observe(document.documentElement);
            observer.observe(document.body);

            window.addEventListener('load', sendHeight);

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(sendHeight);
            }

            // Sécurise les cas images / polices / layout async.
            setTimeout(sendHeight, 50);
            setTimeout(sendHeight, 250);
            setTimeout(sendHeight, 750);
            setTimeout(sendHeight, 1500);

            sendHeight();
        })();
    </script>
</body>

</html>
