<?php

namespace Otomaties\CarmanClient;

use DOMDocument;
use DOMXPath;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Support\Facades\Cache;

/**
 * Svg icons are inlined, so their color can be changed with css. Inlined icons follow the text color.
 */
class Svg
{
    public const MIME_TYPE = 'image/svg+xml';

    /**
     * Inline markup of an svg attachment, null when the attachment isn't an svg
     */
    public static function inline(int $attachmentId): ?string
    {
        $file = get_attached_file($attachmentId);

        if (get_post_mime_type($attachmentId) !== self::MIME_TYPE || ! $file || ! is_readable($file)) {
            return null;
        }

        // Cache can't hold null, an empty string marks an svg that couldn't be sanitized
        return Cache::rememberForever(
            'carman-svg:'.$attachmentId.':'.filemtime($file),
            fn () => self::recolorable(self::sanitize((string) file_get_contents($file)) ?? '') ?? '',
        ) ?: null;
    }

    /**
     * Strip scripts, event handlers and remote references
     */
    public static function sanitize(string $svg): ?string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->minify(true);

        return $sanitizer->sanitize($svg) ?: null;
    }

    /**
     * Embedded styles would apply to the whole page once inlined (e.g. `.cls-1 { fill: #2e2e2e }`) and fixed
     * colors prevent changing the color, so both are replaced with currentColor
     */
    private static function recolorable(string $svg): ?string
    {
        $dom = new DOMDocument;

        if ($svg === '' || ! @$dom->loadXML($svg, LIBXML_NONET)) {
            return null;
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('svg', 'http://www.w3.org/2000/svg');

        foreach (iterator_to_array($xpath->query('//svg:style')) as $style) {
            $style->parentNode->removeChild($style);
        }

        foreach (iterator_to_array($xpath->query('//@class | //@style')) as $attribute) {
            $attribute->ownerElement->removeAttributeNode($attribute);
        }

        foreach (iterator_to_array($xpath->query('//@fill[. != "none"] | //@stroke[. != "none"]')) as $attribute) {
            $attribute->value = 'currentColor';
        }

        $root = $dom->documentElement;
        $root->removeAttribute('width');
        $root->setAttribute('height', '1em');
        $root->setAttribute('fill', 'currentColor');
        $root->setAttribute('aria-hidden', 'true');
        $root->setAttribute('focusable', 'false');
        $root->setAttribute('class', 'carman-icon');

        return $dom->saveXML($root) ?: null;
    }
}
