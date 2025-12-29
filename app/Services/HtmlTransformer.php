<?php

namespace App\Services;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMException;

class HtmlTransformer
{
    public const DEFAULT_ALLOWED_ATTRIBUTES = [
        'class',
        'src',
        'href',
        'style',
        'target',
        'rel',
    ];

    public const DEFAULT_BLOCKED_ELEMENTS = [
        'button',
        'embed',
        'form',
        'iframe',
        'input',
        'link',
        'object',
        'script',
        'style',
    ];

    /**
     * Strips unsafe elements and attributes from the given HTML.
     *
     * @throws DOMException
     */
    public static function filter(string $html): string
    {
        $unwrap = !str_starts_with($html, '<html>');

        $document = static::load($html, $unwrap, true);

        static::filterElements($document, static::DEFAULT_BLOCKED_ELEMENTS);
        static::filterAttributes($document, static::DEFAULT_ALLOWED_ATTRIBUTES);

        return static::toString($document, $unwrap);
    }

    public static function filterAttributes(DOMDocument $document, array $allowedAttributes): void
    {
        $nodes = $document->getElementsByTagName('*');

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement)
                continue;

            foreach ($node->attributes as $attr) {
                if (!$attr instanceof DOMAttr)
                    continue;

                if (!in_array($attr->name, $allowedAttributes))
                    $node->removeAttribute($attr->name);
                else if ($attr->name === 'href')
                    if (preg_match('/^\s*javascript:/i', $attr->nodeValue))
                        $node->removeAttribute($attr->name);
            }
        }
    }

    public static function filterElements(DOMDocument $document, array $blockedElements): void
    {
        foreach ($blockedElements as $tagName) {
            $nodes = $document->getElementsByTagName($tagName);

            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                $node->parentNode->removeChild($node);
            }
        }
    }

    /**
     * @param bool $prefixHack Whether to insert an element to prevent text nodes from being wrapped.
     */
    public static function load(string $html, bool $prefixHack = false, bool $utf8 = true): DOMDocument
    {
        $document = new DOMDocument();

        if ($prefixHack) $html = '<a/>' . $html;
        if ($utf8) $html = '<meta charset="utf-8">' . $html;

        $useErrors = \libxml_use_internal_errors(true);

        $document->loadHTML($html, LIBXML_HTML_NODEFDTD);

        \libxml_clear_errors();
        \libxml_use_internal_errors($useErrors);

        return $document;
    }

    /**
     * Stringifies a DOM document.
     *
     * @param bool $unwrap Whether to remove wrapping elements added by DOMDocument::loadHTML.
     */
    public static function toString(DOMDocument $document, bool $unwrap = false): string
    {
        $html = $document->saveHTML();

        if ($unwrap) {
            $offset = strpos($html, '<body>') + 6;
            $offset += substr($html, $offset, 7) === '<a></a>' ? 7 : 0;
            $length = strrpos($html, '</body>') - strlen($html);

            $html = substr($html, $offset, $length);
        }

        return $html;
    }
}
