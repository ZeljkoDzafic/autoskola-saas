<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Support\SafeSvg;

/**
 * Vlastiti SVG crtezi znakova i shema raskrsnica za teme (ne kopije sluzbenih tablica ni tudjih slika). Oblici prate opšte poznata pravila
 * (trougao = opasnost, krug = zabrana/obaveza, osmougao = STOP, romb = glavni put, pravougaonik = obavještenje/dopunska tabla), bez natpisa
 * i brojeva (SafeSvg ne dozvoljava tekst). Pictogrami su pojednostavljeni i podlijezu strucnom pregledu prije objave.
 * Svaki crtez prolazi App\Support\SafeSvg (provjerava LessonGraphicsTest).
 */
final class LessonGraphics
{
    private const string RED = '#d3262f';

    private const string BLUE = '#1f57a6';

    private const string YELLOW = '#f5c400';

    private const string INK = '#1a1a1a';

    private const string ROAD = '#5d636b';

    /** @var array<string, list<string>> grupa => kljucevi */
    public const array SIGN_GROUPS = [
        'warning' => ['warning.general', 'warning.intersection', 'warning.curve_right'],
        'prohibition' => ['prohibition.closed_both', 'prohibition.no_entry', 'prohibition.no_overtaking', 'prohibition.no_parking', 'prohibition.no_stopping'],
        'mandatory' => ['mandatory.straight', 'mandatory.right', 'mandatory.roundabout'],
        'orders' => ['priority.stop', 'priority.yield', 'priority.main_road'],
        'info' => ['info.parking', 'info.one_way'],
        'panel' => ['panel.both_directions', 'panel.direction_right'],
    ];

    /** @var list<string> */
    public const array SCHEMES = ['scheme.right_hand_rule', 'scheme.priority_road', 'scheme.roundabout', 'scheme.left_turn', 'scheme.overtaking', 'scheme.stopping_distance'];

    /** @return list<string> */
    public static function signKeys(): array
    {
        return array_merge(...array_values(self::SIGN_GROUPS));
    }

    /** @return list<string> */
    public static function schemeKeys(): array
    {
        return self::SCHEMES;
    }

    public static function exists(string $key): bool
    {
        return in_array($key, self::signKeys(), true) || in_array($key, self::SCHEMES, true);
    }

    /** @return array<string, string> kljuc => naziv, za izbor u panelu */
    public static function options(bool $schemes): array
    {
        $out = [];
        foreach ($schemes ? self::SCHEMES : self::signKeys() as $key) {
            $out[$key] = self::label($key);
        }

        return $out;
    }

    public static function label(string $key): string
    {
        return (string) __('learning.graphics.'.$key);
    }

    /** SVG crtez za kljuc; prazan string za nepoznat kljuc ili ako crtez ne prodje SafeSvg (nikad se ne prikazuje nesiguran SVG). */
    public static function svg(string $key): string
    {
        $svg = match (true) {
            str_starts_with($key, 'scheme.') => self::scheme($key),
            default => self::sign($key),
        };

        return $svg !== '' && SafeSvg::isSafe($svg) ? $svg : '';
    }

    private static function wrap(string $key, string $viewBox, string $inner): string
    {
        $label = htmlspecialchars(self::label($key), ENT_QUOTES | ENT_XML1);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.$viewBox.'" role="img" aria-label="'.$label.'">'.$inner.'</svg>';
    }

    // --- Znakovi (viewBox 100x100) ---

    private static function sign(string $key): string
    {
        $body = match ($key) {
            'warning.general' => self::triangleUp('<rect x="46" y="36" width="8" height="26" rx="3" fill="'.self::INK.'"/><circle cx="50" cy="72" r="5" fill="'.self::INK.'"/>'),
            'warning.intersection' => self::triangleUp('<line x1="50" y1="38" x2="50" y2="78" stroke="'.self::INK.'" stroke-width="7"/><line x1="31" y1="60" x2="69" y2="60" stroke="'.self::INK.'" stroke-width="7"/>'),
            'warning.curve_right' => self::triangleUp('<path d="M42 80 V60 Q42 48 53 47 H60" fill="none" stroke="'.self::INK.'" stroke-width="7" stroke-linejoin="round"/><polygon points="58,38 72,47 58,56" fill="'.self::INK.'"/>'),
            'prohibition.closed_both' => self::ring('#ffffff', ''),
            'prohibition.no_entry' => self::ring(self::RED, '<rect x="24" y="44" width="52" height="12" rx="2" fill="#ffffff"/>'),
            'prohibition.no_overtaking' => self::ring('#ffffff', self::car(24, 46, self::RED).self::car(52, 46, self::INK)),
            'prohibition.no_parking' => self::ring(self::BLUE, '<line x1="27" y1="73" x2="73" y2="27" stroke="'.self::RED.'" stroke-width="9" stroke-linecap="round"/>'),
            'prohibition.no_stopping' => self::ring(self::BLUE, '<line x1="27" y1="73" x2="73" y2="27" stroke="'.self::RED.'" stroke-width="9" stroke-linecap="round"/><line x1="27" y1="27" x2="73" y2="73" stroke="'.self::RED.'" stroke-width="9" stroke-linecap="round"/>', true),
            'mandatory.straight' => self::disc('<rect x="45" y="46" width="10" height="30" fill="#ffffff"/><polygon points="50,20 68,48 32,48" fill="#ffffff"/>'),
            'mandatory.right' => self::disc('<path d="M38 78 V56 Q38 44 50 44 H58" fill="none" stroke="#ffffff" stroke-width="10" stroke-linejoin="round"/><polygon points="56,30 76,44 56,58" fill="#ffffff"/>'),
            'mandatory.roundabout' => self::disc(self::roundaboutArrows()),
            'priority.stop' => '<polygon points="'.self::octagon(50, 50, 46).'" fill="'.self::RED.'" stroke="#ffffff" stroke-width="3"/><polygon points="'.self::octagon(50, 50, 40).'" fill="none" stroke="#ffffff" stroke-width="2"/><rect x="24" y="44" width="52" height="12" rx="2" fill="#ffffff"/>',
            'priority.yield' => '<polygon points="6,14 94,14 50,90" fill="'.self::RED.'" stroke="'.self::RED.'" stroke-width="4" stroke-linejoin="round"/><polygon points="22,24 78,24 50,72" fill="#ffffff"/>',
            'priority.main_road' => '<polygon points="50,4 96,50 50,96 4,50" fill="#ffffff" stroke="'.self::INK.'" stroke-width="3" stroke-linejoin="round"/><polygon points="50,18 82,50 50,82 18,50" fill="'.self::YELLOW.'" stroke="'.self::INK.'" stroke-width="2" stroke-linejoin="round"/>',
            'info.parking' => '<rect x="6" y="6" width="88" height="88" rx="10" fill="'.self::BLUE.'"/><path d="M36 78 V24 H54 Q70 24 70 40 Q70 56 54 56 H46" fill="none" stroke="#ffffff" stroke-width="12" stroke-linejoin="round"/>',
            'info.one_way' => '<rect x="6" y="22" width="88" height="56" rx="8" fill="'.self::BLUE.'"/><rect x="18" y="45" width="42" height="10" fill="#ffffff"/><polygon points="58,32 84,50 58,68" fill="#ffffff"/>',
            'panel.both_directions' => '<rect x="6" y="28" width="88" height="44" rx="6" fill="#ffffff" stroke="'.self::INK.'" stroke-width="4"/><line x1="26" y1="50" x2="74" y2="50" stroke="'.self::INK.'" stroke-width="6"/><polygon points="14,50 30,38 30,62" fill="'.self::INK.'"/><polygon points="86,50 70,38 70,62" fill="'.self::INK.'"/>',
            'panel.direction_right' => '<rect x="6" y="28" width="88" height="44" rx="6" fill="#ffffff" stroke="'.self::INK.'" stroke-width="4"/><line x1="18" y1="50" x2="64" y2="50" stroke="'.self::INK.'" stroke-width="6"/><polygon points="86,50 66,36 66,64" fill="'.self::INK.'"/>',
            default => '',
        };

        return $body === '' ? '' : self::wrap($key, '0 0 100 100', $body);
    }

    private static function triangleUp(string $glyph): string
    {
        return '<polygon points="50,7 95,88 5,88" fill="#ffffff" stroke="'.self::RED.'" stroke-width="9" stroke-linejoin="round"/>'.$glyph;
    }

    /** Krug sa crvenim obodom; $fill je boja pozadine (bijela, plava ili crvena za zabranu ulaska). */
    private static function ring(string $fill, string $glyph, bool $blueGlyphSafe = false): string
    {
        return '<circle cx="50" cy="50" r="44" fill="'.$fill.'" stroke="'.self::RED.'" stroke-width="10"/>'.$glyph;
    }

    private static function disc(string $glyph): string
    {
        return '<circle cx="50" cy="50" r="46" fill="'.self::BLUE.'" stroke="#ffffff" stroke-width="3"/>'.$glyph;
    }

    private static function car(float $x, float $y, string $color): string
    {
        return '<rect x="'.$x.'" y="'.($y + 6).'" width="24" height="12" rx="4" fill="'.$color.'"/><path d="M'.($x + 5).' '.($y + 6).' L'.($x + 8).' '.$y.' H'.($x + 17).' L'.($x + 20).' '.($y + 6).' Z" fill="'.$color.'"/>';
    }

    private static function octagon(float $cx, float $cy, float $r): string
    {
        $points = [];
        for ($i = 0; $i < 8; $i++) {
            $angle = deg2rad(22.5 + $i * 45);
            $points[] = round($cx + $r * cos($angle), 1).','.round($cy + $r * sin($angle), 1);
        }

        return implode(' ', $points);
    }

    private static function roundaboutArrows(): string
    {
        $out = '';
        for ($i = 0; $i < 3; $i++) {
            $start = deg2rad($i * 120 + 20);
            $end = deg2rad($i * 120 + 90);
            $r = 22;
            $x1 = round(50 + $r * cos($start), 1);
            $y1 = round(50 + $r * sin($start), 1);
            $x2 = round(50 + $r * cos($end), 1);
            $y2 = round(50 + $r * sin($end), 1);
            // Smjer suprotan kazaljci na satu: luk ide od kraja ka pocetku, vrh strelice je na pocetku luka.
            $out .= '<path d="M'.$x2.' '.$y2.' A'.$r.' '.$r.' 0 0 0 '.$x1.' '.$y1.'" fill="none" stroke="#ffffff" stroke-width="7"/>';
            $tx = -sin($start);
            $ty = cos($start);
            $tip = [round($x1 - 9 * $tx, 1), round($y1 - 9 * $ty, 1)];
            $nx = cos($start);
            $ny = sin($start);
            $out .= '<polygon points="'.$tip[0].','.$tip[1].' '.round($x1 + 8 * $nx, 1).','.round($y1 + 8 * $ny, 1).' '.round($x1 - 8 * $nx, 1).','.round($y1 - 8 * $ny, 1).'" fill="#ffffff"/>';
        }

        return $out;
    }

    // --- Seme (viewBox 200x200, osim zaustavnog puta) ---

    private static function scheme(string $key): string
    {
        return match ($key) {
            'scheme.right_hand_rule' => self::wrap($key, '0 0 200 200', self::cross().self::vehicle(88, 150, 0, '#1f57a6').self::vehicle(150, 88, 270, '#e07b00').self::arrow(100, 132, 100, 112, '#1f57a6').self::arrow(132, 100, 112, 100, '#e07b00')),
            'scheme.priority_road' => self::wrap($key, '0 0 200 200', self::cross().'<line x1="0" y1="70" x2="200" y2="70" stroke="'.self::YELLOW.'" stroke-width="3"/><line x1="0" y1="130" x2="200" y2="130" stroke="'.self::YELLOW.'" stroke-width="3"/><polygon points="62,154 78,154 70,168" fill="#ffffff" stroke="'.self::RED.'" stroke-width="3"/>'.self::vehicle(12, 88, 90, '#1f57a6').self::vehicle(88, 156, 0, '#e07b00').self::arrow(44, 100, 70, 100, '#1f57a6')),
            'scheme.roundabout' => self::wrap($key, '0 0 200 200', self::roundabout()),
            'scheme.left_turn' => self::wrap($key, '0 0 200 200', self::cross().self::vehicle(106, 150, 0, '#1f57a6').self::vehicle(70, 22, 180, '#e07b00').'<path d="M116 140 V112 Q116 100 104 100 H84" fill="none" stroke="#1f57a6" stroke-width="3"/><polygon points="88,92 74,100 88,108" fill="#1f57a6"/>'.self::arrow(80, 60, 80, 90, '#e07b00')),
            'scheme.overtaking' => self::wrap($key, '0 0 200 200', self::straightRoad().self::vehicle(18, 112, 90, '#1f57a6').self::vehicle(70, 112, 90, '#8a8f98').self::vehicle(158, 68, 270, '#e07b00').'<path d="M44 124 Q70 124 74 100 Q78 88 110 88" fill="none" stroke="#1f57a6" stroke-width="3"/>'),
            'scheme.stopping_distance' => self::wrap($key, '0 0 240 80', '<rect x="8" y="30" width="224" height="20" rx="4" fill="'.self::ROAD.'"/><rect x="8" y="30" width="70" height="20" rx="4" fill="'.self::YELLOW.'"/><rect x="78" y="30" width="154" height="20" rx="4" fill="'.self::RED.'"/><rect x="8" y="12" width="30" height="12" rx="3" fill="'.self::BLUE.'"/><line x1="78" y1="22" x2="78" y2="58" stroke="'.self::INK.'" stroke-width="2"/><polygon points="232,40 220,32 220,48" fill="#ffffff"/>'),
            default => '',
        };
    }

    private static function cross(): string
    {
        $dash = '';
        for ($i = 0; $i < 5; $i++) {
            $p = 6 + $i * 20;
            if ($p < 68 || $p > 130) {
                $dash .= '<rect x="98.5" y="'.$p.'" width="3" height="10" fill="#ffffff"/><rect x="'.$p.'" y="98.5" width="10" height="3" fill="#ffffff"/>';
            }
        }

        return '<rect x="0" y="0" width="200" height="200" fill="#cfd6c9"/><rect x="70" y="0" width="60" height="200" fill="'.self::ROAD.'"/><rect x="0" y="70" width="200" height="60" fill="'.self::ROAD.'"/>'.$dash;
    }

    private static function straightRoad(): string
    {
        $dash = '';
        for ($i = 0; $i < 10; $i++) {
            $dash .= '<rect x="'.(4 + $i * 20).'" y="98.5" width="12" height="3" fill="#ffffff"/>';
        }

        return '<rect x="0" y="0" width="200" height="200" fill="#cfd6c9"/><rect x="0" y="60" width="200" height="80" fill="'.self::ROAD.'"/>'.$dash;
    }

    private static function roundabout(): string
    {
        return '<rect x="0" y="0" width="200" height="200" fill="#cfd6c9"/><rect x="82" y="0" width="36" height="200" fill="'.self::ROAD.'"/><rect x="0" y="82" width="200" height="36" fill="'.self::ROAD.'"/>'
            .'<circle cx="100" cy="100" r="46" fill="'.self::ROAD.'"/><circle cx="100" cy="100" r="22" fill="#6aa15c"/>'
            .'<path d="M146 100 A46 46 0 0 0 100 54" fill="none" stroke="#ffffff" stroke-width="3"/><polygon points="94,46 106,54 94,62" fill="#ffffff"/>'
            .self::vehicle(131, 76, 300, '#1f57a6').self::vehicle(88, 150, 0, '#e07b00').self::arrow(100, 142, 100, 128, '#e07b00');
    }

    /** Vozilo (vrh) kao zaobljeni pravougaonik sa trouglom smjera; $deg: 0 = prema gore, 90 = udesno, 180 = dolje, 270 = ulijevo. */
    private static function vehicle(float $x, float $y, int $deg, string $color): string
    {
        return '<g transform="rotate('.$deg.' '.($x + 12).' '.($y + 20).')"><rect x="'.$x.'" y="'.$y.'" width="24" height="40" rx="6" fill="'.$color.'" stroke="#ffffff" stroke-width="2"/><polygon points="'.($x + 12).','.($y + 5).' '.($x + 20).','.($y + 17).' '.($x + 4).','.($y + 17).'" fill="#ffffff"/></g>';
    }

    private static function arrow(float $x1, float $y1, float $x2, float $y2, string $color): string
    {
        $angle = atan2($y2 - $y1, $x2 - $x1);
        $a = [round($x2 + 7 * cos($angle), 1), round($y2 + 7 * sin($angle), 1)];
        $b = [round($x2 + 7 * cos($angle + 2.5), 1), round($y2 + 7 * sin($angle + 2.5), 1)];
        $c = [round($x2 + 7 * cos($angle - 2.5), 1), round($y2 + 7 * sin($angle - 2.5), 1)];

        return '<line x1="'.$x1.'" y1="'.$y1.'" x2="'.$x2.'" y2="'.$y2.'" stroke="'.$color.'" stroke-width="3"/><polygon points="'.$a[0].','.$a[1].' '.$b[0].','.$b[1].' '.$c[0].','.$c[1].'" fill="'.$color.'"/>';
    }
}
