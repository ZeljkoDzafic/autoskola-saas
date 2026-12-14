<?php

/*
| Public "How it works" page (/kako-radi). Copy lives in lang/<locale>/how_it_works.php.
| See docs/HOW-IT-WORKS.md for how to replace a screenshot or change the video.
|
| Video: one product video per language, hosted on Wistia (public hashed IDs, not secrets). `ids` is
| keyed by video language (sr, en, sl, mk); an empty map means "Video coming soon" (no iframe, no
| script, no CSP header). `locale_map` picks the video language for a site locale (bs, hr and sr-Cyrl
| use the sr video); a locale not in the map uses `fallback`. The poster is a local file
| public/brand/video/<product>-<language>-poster.jpg, so nothing is requested from Wistia before the
| click. `music` is the track title in the CC BY 4.0 credit shown under the player (lang key video_music).
*/

return [
    'video' => [
        'provider' => 'wistia',
        'product' => 'vozacka',
        'ids' => [
            'sr' => '0co4cenc6t',
            'en' => 'gsgc6z9dmo',
            'sl' => 'hdqb2tdx50',
            'mk' => 'yr5njzuvjj',
        ],
        'locale_map' => [
            'sr' => 'sr', 'bs' => 'sr', 'hr' => 'sr',
            'en' => 'en', 'sl' => 'sl', 'mk' => 'mk',
        ],
        'fallback' => 'en',
        'poster' => ['width' => 960, 'height' => 540],
        'music' => 'Wallpaper',
        // Optional link to a transcript or subtitles (any https URL or site path), shown next to the video.
        'transcript' => env('HOW_IT_WORKS_TRANSCRIPT'),
    ],

    // Screenshots: public/brand/how-it-works/<name>-360.webp (scripts/how-it-works-optimize.mjs). They are
    // 360 px phone captures, so there is a single file per image; `width`/`height` are its real size.
    'images' => [
        'student' => [
            ['name' => 'student-directory', 'width' => 360, 'height' => 1010, 'widths' => [360], 'phone' => true],
            ['name' => 'student-learning', 'width' => 360, 'height' => 975, 'widths' => [360], 'phone' => true],
            ['name' => 'student-tests', 'width' => 360, 'height' => 1000, 'widths' => [360], 'phone' => true],
            ['name' => 'student-simulator', 'width' => 360, 'height' => 1000, 'widths' => [360], 'phone' => true],
            ['name' => 'student-booking', 'width' => 360, 'height' => 962, 'widths' => [360], 'phone' => true],
        ],
        'school' => [
            ['name' => 'school-candidates', 'width' => 360, 'height' => 780, 'widths' => [360], 'phone' => true],
            ['name' => 'school-series', 'width' => 360, 'height' => 1094, 'widths' => [360], 'phone' => true],
        ],
    ],
];
