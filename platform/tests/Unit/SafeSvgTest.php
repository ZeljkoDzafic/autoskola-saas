<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SafeSvg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SafeSvgTest extends TestCase
{
    private const string OK = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" role="img" aria-label="x"><title>x</title><defs><g id="a"><path d="M0 0L5 5"/></g></defs><use href="#a" transform="scale(2)"/><circle cx="5" cy="5" r="4" fill="#c8102e"/></svg>';

    public function test_plain_own_drawing_is_accepted(): void
    {
        $this->assertSame([], SafeSvg::problems(self::OK));
        $this->assertTrue(SafeSvg::isSafe(self::OK));
    }

    /** @return array<string, array{string}> */
    public static function unsafe(): array
    {
        $svg = static fn (string $inner, string $attrs = ''): string => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"'.$attrs.'>'.$inner.'</svg>';

        return [
            'script element' => [$svg('<script>alert(1)</script>')],
            'event handler' => [$svg('<circle cx="1" cy="1" r="1" onclick="alert(1)"/>')],
            'onload on root' => [$svg('', ' onload="alert(1)"')],
            'foreignObject' => [$svg('<foreignObject><div/></foreignObject>')],
            'external image' => [$svg('<image href="https://evil.example/x.png"/>')],
            'external use' => [$svg('<use href="https://evil.example/x.svg#a"/>')],
            'style element' => [$svg('<style>@import url(https://evil.example/a.css);</style>')],
            'style attribute' => [$svg('<circle cx="1" cy="1" r="1" style="fill:red"/>')],
            'javascript url' => [$svg('<g fill="javascript:alert(1)"/>')],
            'url() fill' => [$svg('<circle cx="1" cy="1" r="1" fill="url(https://evil.example/x)"/>')],
            'doctype entity' => ['<!DOCTYPE svg [<!ENTITY x "y">]>'.$svg('')],
            'no viewBox' => ['<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
            'not xml' => ['<svg'],
            'html' => ['<html><body></body></html>'],
            'empty' => [''],
        ];
    }

    #[DataProvider('unsafe')]
    public function test_unsafe_or_invalid_svg_is_rejected(string $svg): void
    {
        $this->assertFalse(SafeSvg::isSafe($svg));
    }
}
