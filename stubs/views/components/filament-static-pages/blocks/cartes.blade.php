@props(['block' => [], 'mode' => 'front', 'page' => null])

@php
    use CharlesStOlive\FilamentStaticPages\Support\Links;

    // Les textes par langue arrivent dans la langue de la page (BlockDataParser).
    $data = \CharlesStOlive\FilamentStaticPages\Support\BlockDataParser::fromBlockData($block['data'] ?? [], $mode, $page);
    $cartes = array_values(array_filter($data['cartes'] ?? [], 'is_array'));

    // Les classes en entier, pour que Tailwind les trouve dans ce fichier.
    $couleurs = [
        'primary' => ['bar' => 'bg-primary-500', 'icon' => 'bg-primary-100 text-primary-700', 'button' => 'bg-primary-600 hover:bg-primary-700 focus-visible:outline-primary-600'],
        'secondary' => ['bar' => 'bg-secondary-500', 'icon' => 'bg-secondary-100 text-secondary-700', 'button' => 'bg-secondary-600 hover:bg-secondary-700 focus-visible:outline-secondary-600'],
        'tertiary' => ['bar' => 'bg-tertiary-500', 'icon' => 'bg-tertiary-100 text-tertiary-800', 'button' => 'bg-tertiary-600 hover:bg-tertiary-700 focus-visible:outline-tertiary-600'],
    ];

    $colonnes = match (count($cartes)) {
        1 => 'max-w-xl',
        2 => 'max-w-5xl md:grid-cols-2',
        3 => 'max-w-6xl md:grid-cols-3',
        default => 'max-w-6xl md:grid-cols-2 xl:grid-cols-4',
    };
@endphp

<section @if ($data['anchor'] ?? null) id="{{ $data['anchor'] }}" @endif class="px-5 py-12 sm:px-8 lg:py-16">
    @if (($data['titre'] ?? null) || ($data['introduction'] ?? null))
        <div class="mx-auto mb-10 max-w-3xl text-center">
            @if ($data['titre'] ?? null)
                <h2 class="text-3xl font-bold text-gray-900 sm:text-4xl">{{ $data['titre'] }}</h2>
            @endif
            @if ($data['introduction'] ?? null)
                <p class="mt-4 text-lg text-gray-600">{{ $data['introduction'] }}</p>
            @endif
        </div>
    @endif

    <div class="mx-auto grid gap-6 {{ $colonnes }}">
        @forelse ($cartes as $carte)
            @php
                $couleur = $couleurs[$carte['couleur'] ?? 'primary'] ?? $couleurs['primary'];
                $href = Links::href($carte);
            @endphp

            <article class="relative flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1.5 {{ $couleur['bar'] }}" aria-hidden="true"></span>

                @if ($carte['icone'] ?? null)
                    <span class="mb-5 inline-flex size-12 items-center justify-center rounded-full {{ $couleur['icon'] }}">
                        <x-dynamic-component :component="$carte['icone']" class="size-6" aria-hidden="true" />
                    </span>
                @endif

                <h3 class="text-xl font-semibold text-gray-900">{{ $carte['titre'] ?? '' }}</h3>

                @if ($carte['texte'] ?? null)
                    <p class="mt-3 text-gray-600">{!! nl2br(e($carte['texte'])) !!}</p>
                @endif

                @if (($carte['bouton'] ?? null) && $href)
                    <div class="mt-auto pt-8">
                        <a href="{{ $href }}"
                            @if (Links::opensInNewTab($carte)) target="_blank" rel="noopener noreferrer" @endif
                            class="inline-flex items-center gap-2 rounded-lg px-5 py-3 text-sm font-semibold text-white shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 {{ $couleur['button'] }}">
                            {{ $carte['bouton'] }}
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                @endif
            </article>
        @empty
            @if ($mode === 'preview')
                <div class="rounded-lg border-2 border-dashed border-gray-300 p-8 text-center text-sm text-gray-400">
                    Ajoutez des cartes.
                </div>
            @endif
        @endforelse
    </div>
</section>
