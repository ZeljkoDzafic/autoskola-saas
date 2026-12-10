<?php

return [
    'not_official' => 'Наведете извор и лиценца. Vozačka не тврди дека прашањата се официјални.',
    'source' => [
        'unspecified' => 'Изворот не е наведен',
        'label' => 'Извор: :name',
        'license' => 'Лиценца: :name',
        'version' => 'верзија :name',
    ],
    'fields' => [
        'source_type' => 'Вид на извор',
        'source_name' => 'Назив на извор',
        'license_name' => 'Лиценца',
        'source_version' => 'Верзија',
        'source_url' => 'Врска до изворот',
        'source_checked_on' => 'Изворот е проверен',
    ],
    'types' => [
        'school_own' => 'Прашања на школата',
        'licensed' => 'Лиценцирана',
        'open_license' => 'Отворена лиценца',
    ],
    'import' => [
        'action' => 'Увоз CSV',
        'help' => 'CSV заглавие: area,question_text,explanation,option_a,option_b,option_c,option_d,correct. Сè или ништо. Банката мора да има наведен извор.',
        'file' => 'CSV датотека',
        'done' => 'Увезени прашања: :count',
        'failed' => 'Увозот не е извршен, ништо не е запишано',
        'line' => 'Ред :line',
        'errors' => [
            'source_missing' => 'Банката нема наведен извор',
            'too_large' => 'Датотеката е преголема',
            'unreadable' => 'Датотеката не може да се прочита',
            'header' => 'Неважечко заглавие',
            'empty' => 'Празна датотека',
            'too_many_rows' => 'Премногу редови (најмногу 2000)',
            'area' => 'Областа е задолжителна',
            'question_text' => 'Текстот на прашањето е задолжителен',
            'options_min' => 'Потребни се најмалку две опции',
            'options_gap' => 'Опција D без опција C',
            'option_length' => 'Опцијата е предолга',
            'explanation' => 'Објаснувањето е предолго',
            'correct' => 'Точниот одговор мора да биде a-d',
            'correct_empty' => 'Точната опција е празна',
        ],
    ],
];
