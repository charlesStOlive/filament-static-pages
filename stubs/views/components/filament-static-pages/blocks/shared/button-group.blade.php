@props([
    'boutons' => [],
    'class' => '',
])

@if (!empty($boutons))
    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center {{ $class }}">
        @foreach ($boutons as $bouton)
            @php
                // Page du site, page de l'application ou URL externe, dans la langue de la page affichée.
                $href = \CharlesStOlive\FilamentStaticPages\Support\Links::href($bouton) ?? '#';
                $newTab = \CharlesStOlive\FilamentStaticPages\Support\Links::opensInNewTab($bouton);
            @endphp

            <a href="{{ $href }}"
                @if ($newTab) target="_blank" rel="noopener noreferrer" @endif
                class="btn-base text-white bg-{{ $bouton['couleur'] ?? 'primary' }}-500">
                {{ $bouton['texte'] ?? 'Bouton' }}
            </a>
        @endforeach
    </div>
@endif
