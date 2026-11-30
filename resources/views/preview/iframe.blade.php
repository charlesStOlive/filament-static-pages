{{--
    L'aperçu d'un bloc dans le B.O. Multilingue : une bascule FR | EN au-dessus de l'aperçu ; le choix vaut pour tous
    les aperçus de la page (événement fsp-preview-locale) et pour ceux qui se redessinent ensuite. Le cadre et la
    bascule : resources/css/filament-static-pages.css (asset Filament du plugin).

    Filament rend l'aperçu inerte et pose dessus un calque qui ouvre la fenêtre du bloc : la bascule passe au-dessus
    (z-index) et reprend les clics pour elle seule.
--}}
<div class="fi-sp-preview"
    x-data="{
        urls: @js($urls),
        locale: @js($defaultLocale),
        init() {
            const chosen = window.__fspPreviewLocale;

            if (chosen && this.urls[chosen]) {
                this.locale = chosen;
            }
        },
        choose(locale) {
            window.__fspPreviewLocale = locale;
            window.dispatchEvent(new CustomEvent('fsp-preview-locale', { detail: locale }));
        },
    }"
    x-on:fsp-preview-locale.window="if (urls[$event.detail]) locale = $event.detail">
    @if (count($urls) > 1)
        <div class="fi-sp-preview-locales" role="group" aria-label="Langue de l’aperçu">
            <span class="fi-sp-preview-locales-label">Aperçu</span>
            @foreach (array_keys($urls) as $code)
                <button type="button" class="fi-sp-preview-locale"
                    x-on:click.stop="choose(@js($code))"
                    x-bind:class="{ 'fi-sp-preview-locale--active': locale === @js($code) }"
                    x-bind:aria-pressed="(locale === @js($code)).toString()">{{ strtoupper($code) }}</button>
            @endforeach
        </div>
    @endif

    <iframe id="{{ $frameId }}" src="{{ $urls[$defaultLocale] }}" x-bind:src="urls[locale]" class="fi-sp-preview-frame"
        style="height: 240px; min-height: 120px; overflow: hidden;" loading="lazy"
        sandbox="allow-scripts allow-same-origin"></iframe>
</div>

@once
    <script>
        window.__staticPagePreviewResizeListener ??= true;

        window.addEventListener('message', function(event) {
            const data = event.data || {};

            if (data.type !== 'static-page-preview:resize') {
                return;
            }

            if (!data.frameId) {
                return;
            }

            const iframe = document.getElementById(data.frameId);

            if (!iframe) {
                return;
            }

            // Sécurité : on accepte uniquement les messages venant de cette iframe précise.
            if (event.source !== iframe.contentWindow) {
                return;
            }

            const height = Math.max(120, Math.ceil(Number(data.height) || 0));

            iframe.style.height = height + 'px';
        });
    </script>
@endonce
