<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/** Strogi pregled vlastitih SVG slika pitanja: bijela lista elemenata i atributa, bez skripti, stilova, vanjskih veza i DOCTYPE-a. */
final class SafeSvg
{
    private const int MAX_BYTES = 200_000;

    private const array ELEMENTS = ['svg', 'title', 'desc', 'defs', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'use'];

    private const array ATTRIBUTES = [
        'xmlns', 'viewBox', 'width', 'height', 'role', 'aria-label', 'id', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'points',
        'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'transform', 'color', 'opacity', 'fill-rule', 'href',
    ];

    /** @return list<string> razlozi odbijanja; prazna lista znaci da je slika ispravna i sigurna */
    public static function problems(string $svg): array
    {
        if ($svg === '' || strlen($svg) > self::MAX_BYTES) {
            return ['velicina'];
        }
        if (preg_match('/<!(DOCTYPE|ENTITY)|<\?(?!xml )|<!\[CDATA\[/i', $svg) === 1) {
            return ['doctype_ili_instrukcija'];
        }
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->documentElement;
        if (! $loaded || ! $root instanceof DOMElement || $root->localName !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg') {
            return ['nije_svg'];
        }
        if (! $root->hasAttribute('viewBox')) {
            return ['bez_viewbox'];
        }

        $problems = [];
        self::checkAttributes($root, $problems);
        self::walk($root, $problems);

        return array_values(array_unique($problems));
    }

    public static function isSafe(string $svg): bool
    {
        return self::problems($svg) === [];
    }

    /** @param  list<string>  $problems */
    private static function walk(DOMNode $node, array &$problems): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                if (! in_array($child->localName, self::ELEMENTS, true) || $child->namespaceURI !== 'http://www.w3.org/2000/svg') {
                    $problems[] = 'element:'.$child->nodeName;

                    continue;
                }
                self::checkAttributes($child, $problems);
                self::walk($child, $problems);
            }
        }
    }

    /** @param  list<string>  $problems */
    private static function checkAttributes(DOMElement $element, array &$problems): void
    {
        foreach ($element->attributes ?? [] as $attribute) {
            $name = $attribute->nodeName;
            $value = $attribute->nodeValue ?? '';
            if (! in_array($name, self::ATTRIBUTES, true)) {
                $problems[] = 'atribut:'.$name;

                continue;
            }
            if (preg_match('/url\s*\(|javascript:|data:|@import|expression\s*\(/i', $value) === 1) {
                $problems[] = 'vrijednost:'.$name;
            }
            if ($name === 'href' && ! str_starts_with($value, '#')) {
                $problems[] = 'vanjska_veza';
            }
        }
    }
}
