<?php

/* Public "How it works" page (/kako-radi). Machine-prepared translation: needs native-speaker review. */

return [
    'meta_title' => ':brand: how it works, steps for candidates and driving schools',
    'meta_description' => 'Step by step: how a candidate finds a driving school, learns the theory, practises on mock tests and the simulator and books a lesson, and how the school manages candidates and series of lessons. With screens from the demo environment.',
    'og_image_alt' => ':brand',
    'eyebrow' => 'How it works',
    'title' => 'From enrolment to the exam, step by step',
    'lead' => ':brand has two entrances: a portal for candidates and a workspace for the driving school. Pick yours and see what the work looks like, with screens from the demo environment.',
    'demo_note' => 'All screens are from the demo environment with made-up data, captured on a phone.',
    'jump_label' => 'Choose an audience',
    'step' => 'Step :n',
    'audience_student' => 'For candidates',
    'audience_school' => 'For driving schools',
    'student' => [
        'title' => 'For candidates',
        'lead' => 'The driving school directory and the demo test are public. Learning, mock tests, the simulator and booking are in the candidate portal.',
        'steps' => [
            [
                'title' => 'Find a driving school',
                'text' => 'The directory lists active driving schools. You search by name, city and category, filter by the lowest published price and choose the order, including "Near me". You can try a demo test of a few questions without signing in.',
                'alt' => 'Driving school directory with search by name, city and category and a price filter',
            ],
            [
                'title' => 'Learn the theory in short topics',
                'text' => 'The theory is split into short topics. You mark a topic as read and can take a short quiz to check your knowledge.',
                'alt' => 'Candidate portal: learning by topic',
            ],
            [
                'title' => 'Mock tests and progress',
                'text' => 'Mock tests start from the portal. Questions you get wrong come back at intervals (1, 3, 7, 14 and 30 days), the repeat reminder is optional and contains no questions or results, and once there is enough data an estimate of readiness for the theory exam is shown.',
                'alt' => 'Mock tests page: my progress, repeating mistakes, reminder and readiness for the theory exam',
            ],
            [
                'title' => 'Driving simulator as practice',
                'text' => 'The simulator opens in the portal with a one-time code. It shows practice recommendations, assigned scenarios, your sessions and the most common violations. The simulator is practice and a supplement to real driving, not a replacement, and does not guarantee passing the exam.',
                'alt' => 'Driving simulator in the portal: practice recommendations, assigned scenarios and latest sessions',
            ],
            [
                'title' => 'Book a lesson or send a request',
                'text' => 'If the school turns on self-booking, you pick the driving lesson yourself; otherwise you send a request to the school. You can get reminders by SMS, Viber or Telegram, only with your consent, and unsubscribe at any time.',
                'alt' => 'Booking a driving lesson in the portal: a note that the school has not enabled self-booking and the reminder channels',
            ],
        ],
    ],
    'school' => [
        'title' => 'For a driving school',
        'lead' => 'Staff work in the Practice OS workspace: candidates, instructors, vehicles and lessons in one place.',
        'steps' => [
            [
                'title' => 'Candidate records',
                'text' => 'Candidates are on one list, with adding and editing. Alongside it you keep enrolments, instructors, vehicles, deadlines and exam requirements.',
                'alt' => 'Candidate list in the school workspace with an Add candidate button',
            ],
            [
                'title' => 'Series of driving lessons',
                'text' => 'Several weekly lessons are created in one step: you pick the candidate, instructor, vehicle, days of the week, first date, time, duration and number of weeks. Lessons that clash with other lessons, exams or lectures are skipped and listed in the report.',
                'alt' => 'New series form: candidate, instructor, vehicle, days of the week, time, duration and number of weeks',
            ],
        ],
    ],
    'video_heading' => 'Watch it in a minute',
    'video_title' => 'Video: how :brand works',
    'video_soon' => 'Video coming soon',
    'video_soon_text' => 'The video guide is being prepared. Until then, follow the steps above.',
    'video_play' => 'Play video: :title',
    'video_privacy' => 'The video loads only when you click. Until then nothing is sent to YouTube.',
    'video_privacy_wistia' => 'The video loads only when you click. Until then nothing is sent to Wistia.',
    'video_transcript' => 'Video transcript',
    'video_noscript' => 'Open the video on YouTube',
    'video_noscript_wistia' => 'Open the video on Wistia',
    'video_music' => 'Music: ":track" (shortened) Kevin MacLeod (incompetech.com), CC BY 4.0',
    'cta_title' => 'Ready to start?',
    'cta_lead' => 'Candidates sign in to the portal, and school staff to the workspace.',
    'cta_student' => 'Candidate sign-in',
    'cta_directory' => 'Driving school directory',
    'cta_demo' => 'Try the demo test',
    'cta_school' => 'Staff sign-in',
    'cta_pricing' => 'Pricing',
    'faq_title' => 'Frequently asked questions',
    'faq' => [
        [
            'q' => 'Can I try it without an account?',
            'a' => 'The driving school directory and the demo test are public: the demo test has a few questions and works without signing in, and the result and explanations open after a free registration.',
        ],
        [
            'q' => 'Does the simulator replace driving or guarantee the exam?',
            'a' => 'No. The simulator is practice and a supplement to real driving. The result does not guarantee passing the exam, and the scoring rules are illustrative until the school confirms them.',
        ],
        [
            'q' => 'How does a driving school join?',
            'a' => 'Staff sign in to the Practice OS workspace. A school can appear in the public directory, and a school profile can also be claimed or corrected through the form on the profile.',
        ],
        [
            'q' => 'Can I export or delete my data?',
            'a' => 'Yes. The candidate portal has a Privacy page for exporting and deleting data, and you can also send a request without signing in through the public form.',
        ],
        [
            'q' => 'Which languages is the site available in?',
            'a' => 'In Serbian, Bosnian, Croatian, Slovenian, Macedonian and English. You change the language in the page header.',
        ],
    ],
    'languages' => 'Languages',
];
