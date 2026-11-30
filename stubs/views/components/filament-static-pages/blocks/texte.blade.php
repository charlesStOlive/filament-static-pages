@props(['block' => [], 'mode' => 'front', 'page' => null])

@php
    // Les textes par langue arrivent dans la langue de la page (BlockDataParser), le texte en HTML.
    $data = \CharlesStOlive\FilamentStaticPages\Support\BlockDataParser::fromBlockData($block['data'] ?? [], $mode, $page);

    $heading = ($data['niveau_titre'] ?? 'h2') === 'h1' ? 'h1' : 'h2';
    $width = ($data['largeur'] ?? 'etroite') === 'large' ? 'max-w-6xl' : 'max-w-3xl';
@endphp

<section @if ($data['anchor'] ?? null) id="{{ $data['anchor'] }}" @endif class="bg-white px-5 py-12 sm:px-8 lg:py-16">
    <div class="mx-auto {{ $width }}">
        @if ($data['titre'] ?? null)
            <{{ $heading }} @class([
                'mb-8 font-bold text-gray-900',
                'text-3xl sm:text-4xl' => $heading === 'h1',
                'text-2xl sm:text-3xl' => $heading === 'h2',
            ])>{{ $data['titre'] }}</{{ $heading }}>
        @endif

        @if ($data['html_content'] ?? null)
            {{-- L'éditeur met un paragraphe dans chaque élément de liste : sans marge, les listes restent serrées. --}}
            <div class="prose max-w-none prose-headings:text-gray-900 prose-a:text-primary-600 hover:prose-a:text-primary-700 prose-li:my-1 [&_li>p]:my-0">
                {!! $data['html_content'] !!}
            </div>
        @elseif ($mode === 'preview')
            <div class="rounded-lg border-2 border-dashed border-gray-300 p-8 text-center text-sm text-gray-400">
                Le texte apparaîtra ici.
            </div>
        @endif
    </div>
</section>
