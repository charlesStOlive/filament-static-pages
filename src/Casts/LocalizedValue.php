<?php

namespace CharlesStOlive\FilamentStaticPages\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Une colonne texte qui garde une chaîne (une seule langue) ou un tableau par langue en JSON
 * (`{"fr": "…", "en": "…"}`, multilingue activé).
 *
 * Une chaîne écrite avant le passage au multilingue se relit comme une chaîne : rien n'est perdu, et le champ par
 * langue du B.O. (filament-front-localization) la reprend comme valeur de la langue par défaut.
 */
class LocalizedValue implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (! is_string($value) || ! str_starts_with(ltrim($value), '{')) {
            return $value;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
