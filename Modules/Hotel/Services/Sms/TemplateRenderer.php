<?php

namespace Modules\Hotel\Services\Sms;

/**
 * Fills {placeholders} in a template and counts SMS parts.
 *
 * Plain English text fits 160 characters in one SMS (153 per part when
 * split); text with Bangla or other Unicode letters fits 70 (67 per part).
 */
class TemplateRenderer
{
    /**
     * @param  array<string, scalar|null>  $variables
     */
    public function render(string $body, array $variables): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn (array $match) => array_key_exists($match[1], $variables)
            ? (string) $variables[$match[1]]
            : $match[0], $body);
    }

    /**
     * @return array{characters: int, parts: int, unicode: bool}
     */
    public function measure(string $message): array
    {
        $unicode = preg_match('/[^\x0A\x0D\x20-\x7E]/u', $message) === 1;
        $characters = mb_strlen($message);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return [
            'characters' => $characters,
            'parts' => $characters === 0 ? 0 : ($characters <= $single ? 1 : (int) ceil($characters / $multi)),
            'unicode' => $unicode,
        ];
    }
}
