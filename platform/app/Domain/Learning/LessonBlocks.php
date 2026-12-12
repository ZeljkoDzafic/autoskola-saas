<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Support\SafeSvg;

/**
 * Blokovi sadrzaja teme u Filament Builder obliku [{type, data}]: naslov, tekst, lista, slika (vlastiti SVG ili PNG),
 * znak i shema (iz LessonGraphics), okvir "zapamti" i bilješka za pregled ("verify"). Provjera blokova je uslov za objavu;
 * oznaka [PROVJERA] (ili blok "verify") blokira odobravanje i objavu dok je stručnjak ne ukloni.
 */
final class LessonBlocks
{
    public const array TYPES = ['heading', 'text', 'list', 'image', 'sign', 'scheme', 'remember', 'verify'];

    public const string MARKER = '[PROVJERA';

    /**
     * @param  array<array-key, mixed>  $blocks
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function normalize(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            if (is_array($block) && is_string($block['type'] ?? null) && is_array($block['data'] ?? null)) {
                /** @var array<string, mixed> $data */
                $data = $block['data'];
                $out[] = ['type' => $block['type'], 'data' => $data];
            }
        }

        return $out;
    }

    /**
     * Razlozi zbog kojih sadrzaj nije za objavu (prazna lista = ispravan oblik i siguran SVG).
     *
     * @param  array<array-key, mixed>  $blocks
     * @return list<string>
     */
    public static function problems(array $blocks): array
    {
        $problems = [];
        $blocks = self::normalize($blocks);
        if ($blocks === []) {
            return ['empty'];
        }
        foreach ($blocks as $index => $block) {
            $label = '#'.($index + 1).' '.$block['type'];
            $data = $block['data'];
            if (! in_array($block['type'], self::TYPES, true)) {
                $problems[] = $label.': unknown_type';

                continue;
            }
            switch ($block['type']) {
                case 'heading':
                case 'text':
                case 'remember':
                case 'list':
                    if (self::text($data, $block['type'] === 'heading' ? 'text' : ($block['type'] === 'list' ? 'items' : 'body')) === '') {
                        $problems[] = $label.': empty';
                    }
                    break;
                case 'image':
                    $svg = is_string($data['svg'] ?? null) ? trim($data['svg']) : '';
                    $src = is_string($data['src'] ?? null) ? trim($data['src']) : '';
                    if ($svg === '' && $src === '') {
                        $problems[] = $label.': no_image';
                    } elseif ($svg !== '' && ! SafeSvg::isSafe($svg)) {
                        $problems[] = $label.': unsafe_svg';
                    }
                    if (self::text($data, 'alt') === '') {
                        $problems[] = $label.': alt_required';
                    }
                    break;
                case 'sign':
                case 'scheme':
                    $key = is_string($data['key'] ?? null) ? $data['key'] : '';
                    if (! LessonGraphics::exists($key) || LessonGraphics::svg($key) === '') {
                        $problems[] = $label.': unknown_graphic';
                    }
                    break;
            }
        }

        return $problems;
    }

    /**
     * Blokovi za mobilnu aplikaciju: znak i shema nose i gotov SVG, sirov SVG slike samo ako je siguran, "verify" blokovi se nikad ne salju.
     *
     * @param  array<array-key, mixed>  $blocks
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function forApi(array $blocks): array
    {
        $out = [];
        foreach (self::normalize($blocks) as $block) {
            $data = $block['data'];
            if ($block['type'] === 'verify') {
                continue;
            }
            if (in_array($block['type'], ['sign', 'scheme'], true)) {
                $data['svg'] = LessonGraphics::svg(is_string($data['key'] ?? null) ? $data['key'] : '');
            } elseif ($block['type'] === 'image') {
                $svg = is_string($data['svg'] ?? null) ? $data['svg'] : '';
                $data['svg'] = $svg !== '' && SafeSvg::isSafe($svg) ? $svg : null;
            }
            $out[] = ['type' => $block['type'], 'data' => $data];
        }

        return $out;
    }

    /** @param  array<array-key, mixed>  $blocks */
    public static function containsVerificationMarker(?string $title, ?string $summary, array $blocks): bool
    {
        foreach (self::normalize($blocks) as $block) {
            if ($block['type'] === 'verify') {
                return true;
            }
        }

        return stripos(($title ?? '')."\n".($summary ?? '')."\n".self::plainText($blocks), self::MARKER) !== false;
    }

    /** @param  array<array-key, mixed>  $blocks */
    public static function plainText(array $blocks): string
    {
        $parts = [];
        foreach (self::normalize($blocks) as $block) {
            array_walk_recursive($block['data'], static function (mixed $value, mixed $key) use (&$parts): void {
                if (is_string($value) && ! in_array($key, ['svg', 'src', 'key'], true)) {
                    $parts[] = $value;
                }
            });
        }

        return implode("\n", $parts);
    }

    /** @param  array<string, mixed>  $data */
    private static function text(array $data, string $field): string
    {
        $value = $data[$field] ?? '';
        if (is_array($value)) {
            $value = implode("\n", array_map(static fn (mixed $v): string => is_string($v) ? $v : '', $value));
        }

        return is_string($value) ? trim($value) : '';
    }
}
