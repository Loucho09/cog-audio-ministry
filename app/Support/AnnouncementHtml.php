<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The formatted announcement message (admin rich editor). Everything that is saved or shown goes through clean():
 * an allowlist of tags and attributes (Symfony HtmlSanitizer: no script, no event attributes, no javascript: links,
 * no data: images), then only a few CSS declarations survive in style="" (alignment, image size, the picked text colour).
 * plain() is the text version kept in `body` for emails, phone pushes, excerpts and the homepage.
 */
final class AnnouncementHtml
{
    /** Longest cleaned HTML that is saved (the column is a MEDIUMTEXT; images are links, never inline data). */
    public const MAX_HTML = 60000;

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $safe = self::sanitizer()->sanitize($html);
        // An image whose source was refused (data:, javascript:) is left without one: drop it.
        $safe = preg_replace('~<img(?![^>]*\ssrc=)[^>]*>~i', '', $safe) ?? '';

        return trim(self::filterStyles($safe));
    }

    /** Plain text: one line per paragraph, list item or line break; tags removed. */
    public static function plain(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $text = preg_replace('~<br\s*/?>~i', "\n", $html) ?? $html;
        $text = preg_replace('~</li>~i', "\n", $text) ?? $text;
        $text = preg_replace('~</(p|div|h[1-6]|ul|ol|blockquote)>~i', "\n\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/ *\n */", "\n", $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    /** An older plain-text message as editor HTML: one paragraph per block, line breaks kept. */
    public static function fromPlain(?string $text): string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        $blocks = preg_split("/\R{2,}/", $text) ?: [];

        return implode('', array_map(fn (string $block) => '<p>'.preg_replace('/\R/', '<br>', e(trim($block))).'</p>', $blocks));
    }

    /** What members see: the cleaned rich message, or the plain message with its line breaks. */
    public static function render(?string $html, ?string $plain): HtmlString
    {
        $clean = self::clean($html);

        return new HtmlString($clean !== '' ? $clean : nl2br(e((string) $plain), false));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('p', ['style'])
            ->allowElement('div', ['class', 'style'])
            ->allowElement('h2', ['style'])
            ->allowElement('h3', ['style'])
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('small')
            ->allowElement('mark')
            ->allowElement('span', ['class', 'style', 'data-color'])
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li', ['style'])
            ->allowElement('blockquote')
            ->allowElement('a', ['href'])
            ->allowElement('img', ['src', 'alt', 'width', 'height', 'style', 'data-id'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(self::MAX_HTML * 2);

        return new HtmlSanitizer($config);
    }

    /** Keeps only the CSS the editor writes, with safe values; drops every other class. */
    private static function filterStyles(string $html): string
    {
        if (! str_contains($html, 'style=') && ! str_contains($html, 'class=')) {
            return $html;
        }

        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="an-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ((new DOMXPath($doc))->query('//*[@style or @class]') ?: [] as $node) {
            if (! $node instanceof DOMElement || $node->getAttribute('id') === 'an-root') {
                continue;
            }

            if ($node->hasAttribute('class')) {
                $allowed = ['span' => 'color', 'div' => 'lead'][$node->tagName] ?? null;
                $classes = array_intersect(preg_split('/\s+/', $node->getAttribute('class')) ?: [], [$allowed]);
                $classes === [] ? $node->removeAttribute('class') : $node->setAttribute('class', implode(' ', $classes));
            }

            if ($node->hasAttribute('style')) {
                $style = self::safeStyle($node->tagName, $node->getAttribute('style'));
                $style === '' ? $node->removeAttribute('style') : $node->setAttribute('style', $style);
            }
        }

        $root = $doc->getElementById('an-root') ?? $doc->documentElement;
        $out = '';

        foreach ($root?->childNodes ?? [] as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function safeStyle(string $tag, string $style): string
    {
        $color = '/^(#[0-9a-f]{3,8}|(rgb|rgba|hsl|hsla|oklch|oklab)\([0-9a-z.,%\s\/+-]{1,60}\))$/i';
        $length = '/^\d{1,4}(\.\d{1,3})?(px|%)?$/';
        $kept = [];

        foreach (explode(';', $style) as $declaration) {
            [$property, $value] = array_map('trim', explode(':', $declaration, 2) + [1 => '']);
            $property = strtolower($property);

            $ok = match (true) {
                $property === 'text-align' => in_array(strtolower($value), ['left', 'center', 'right', 'justify', 'start', 'end'], true),
                in_array($property, ['--color', '--dark-color'], true) => $tag === 'span' && preg_match($color, $value) === 1,
                in_array($property, ['width', 'height'], true) => $tag === 'img' && preg_match($length, $value) === 1,
                default => false,
            };

            if ($ok) {
                $kept[] = $property.': '.$value;
            }
        }

        return implode('; ', $kept);
    }
}
