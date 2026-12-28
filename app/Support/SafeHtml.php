<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class SafeHtml
{
    /** @var array<string, array<int, string>> */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'div' => [], 'section' => [], 'span' => [],
    ];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="safe-html-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('safe-html-root');
        if (! $root instanceof DOMElement) {
            return '';
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeChildren(DOMNode $node): void
    {
        for ($child = $node->firstChild; $child !== null;) {
            $next = $child->nextSibling;

            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (! isset(self::ALLOWED[$tag]) || in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta'], true)) {
                    // Unwrap harmless formatting wrappers; drop dangerous containers entirely.
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'noscript', 'svg', 'math'], true)) {
                        $node->removeChild($child);
                    } else {
                        while ($child->firstChild !== null) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                    }

                    $child = $next;

                    continue;
                }

                foreach (iterator_to_array($child->attributes) as $attribute) {
                    $attrName = strtolower($attribute->name);
                    if (! in_array($attrName, self::ALLOWED[$tag], true)) {
                        $child->removeAttributeNode($attribute);
                    }
                }

                self::sanitizeAttributeValues($child, $tag);
                self::sanitizeChildren($child);
            }

            $child = $next;
        }
    }

    private static function sanitizeAttributeValues(DOMElement $element, string $tag): void
    {
        if ($tag === 'a' && $element->hasAttribute('href')) {
            $href = trim($element->getAttribute('href'));
            if (! preg_match('/^(https?:\/\/|mailto:|tel:|\/|#)/i', $href) || str_starts_with($href, '//')) {
                $element->removeAttribute('href');
            }
            if ($element->getAttribute('target') === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }

        if ($tag === 'img' && $element->hasAttribute('src')) {
            $src = trim($element->getAttribute('src'));
            if (! str_starts_with($src, '/storage/') && ! preg_match('/^https:\/\//i', $src)) {
                $element->removeAttribute('src');
            }
        }
    }
}
