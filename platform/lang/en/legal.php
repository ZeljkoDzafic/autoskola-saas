<?php

// STROJNI PRIJEVOD (machine translation) iz srpskog originala; nije pravno pregledan. Mjerodavan je pravni pregled srpskog teksta [ČEKA PRAVNI PREGLED].

return [
    'banner_title' => 'Draft document, not legally reviewed',
    'banner_text' => 'This text is a working draft and must not be treated as a final legal document. Parts marked :pending await a lawyer.',
    'nav_label' => 'Legal information',
    'nav' => [
        'terms' => 'Terms of use',
        'privacy' => 'Privacy policy',
        'cookies' => 'Cookie policy',
        'dpa' => 'Data processing',
        'imprint' => 'Legal information',
        'request' => 'Data request',
    ],
    'footer_label' => 'Legal',
    'languages' => 'Languages',
    'version_line' => 'Document version: :version (draft). Updated: :date.',
    'register_accept' => 'I accept the :terms and confirm that I have read the :privacy.',
    'register_accept_terms' => 'terms of use',
    'register_accept_privacy' => 'privacy policy',
    'register_required' => 'To continue you must accept the terms of use and the privacy policy.',
    'register_version' => 'Document version: :version.',
    'admin_warning' => 'The legal texts are a draft and have not been legally reviewed (LEGAL_REVIEWED=false). Do not launch publicly until a lawyer approves the texts.',
    'processors' => [
        'head' => ['Name', 'Purpose', 'Data categories', 'Processing location', 'Role'],
        'type_processor' => 'Sub-processor',
        'type_authority' => 'Recipient by law (public authority)',
        'none' => 'No additional services are enabled.',
        'note' => 'This list is generated from the services that are actually enabled and configured in this installation; disabled channels and providers are not listed. Processing locations are assumptions to be confirmed before publication and attached to the processing agreement :pending',
    ],
    'cookies' => [
        'head' => ['Name', 'Purpose', 'Duration', 'Type'],
        'session' => [
            'purpose' => 'Keeps you signed in (staff, owner) and remembers the display language.',
            'type' => 'Strictly necessary (session)',
        ],
        'xsrf' => [
            'purpose' => 'Protects forms from forged requests (CSRF).',
            'type' => 'Strictly necessary (security)',
        ],
        'lang' => [
            'purpose' => 'Remembers the selected display language (set only once you pick a language).',
            'type' => 'Functional',
        ],
        'demo' => [
            'purpose' => 'Links the anonymous demo test to your browser (valid 7 days, only when a demo test is started).',
            'type' => 'Functional (demo test)',
        ],
    ],
    'company' => [
        'name' => 'Name',
        'address' => 'Address',
        'id_number' => 'Company ID (JIB)',
        'vat_number' => 'VAT number',
        'registration' => 'Registration',
        'representative' => 'Responsible person',
        'email' => 'E-mail',
        'phone' => 'Phone',
        'privacy_email' => 'Data protection and requests contact',
    ],
    'request' => [
        'kind' => 'Type of request',
        'kinds' => [
            'access' => 'Access to my data',
            'rectification' => 'Rectification',
            'erasure' => 'Erasure',
            'objection' => 'Objection to processing',
            'other' => 'Other',
        ],
        'name' => 'Full name',
        'contact' => 'E-mail for the reply',
        'details' => 'Describe your request (no health data and no passwords)',
        'submit' => 'Send request',
        'sent' => 'Your request has been sent. The reply will arrive at the e-mail address you gave.',
        'no_email' => 'The contact address for requests is not configured yet (LEGAL_PRIVACY_EMAIL). Until then, contact the person named on the Legal information page :pending',
    ],
    'inventory' => [
        'head' => ['Data category', 'Purpose', 'Legal basis', 'Retention'],
        'rows' => [
            [
                'Learner: name, e-mail, phone, national ID (JMBG), date of birth, medical-certificate file, enrolment, driving lessons, skill ratings, exams, invoices and payments',
                'Training records and running the school (the school is the controller)',
                'Performance of a contract with the learner, the school\'s legal obligations :pending',
                'Set by driving-school and accounting law :pending; a learner account is anonymised :grace days after a confirmed request; inactive learners: proposed :inactive_months months (unconfirmed) :pending',
            ],
            [
                'Register book and training records',
                'The school\'s statutory records',
                'School\'s legal obligation :pending',
                'Not deleted on request until a lawyer confirms the period :pending',
            ],
            [
                'Minor learner and parent/guardian: parent name, relationship, consent basis, e-mail (optional), secret link for progress view',
                'Parent progress view (read-only)',
                'Consent of parent/guardian and learner :pending',
                'The link is valid at most :guardian_days days (default :guardian_default_days) and ends on revocation, expiry or adulthood; expired links are reviewed after :guardian_months months',
            ],
            [
                'Simulator results: session, scenario, duration, points, violations (type, time, position on the road, free-text note up to 200 characters), pass/fail',
                'Training and assessment of simulator driving',
                'Performance of a contract (the school is the controller) :pending',
                'With the learner record :pending',
            ],
            [
                'Leaderboard: pseudonym and score (only with consent)',
                'Learner motivation',
                'Consent',
                'Until consent is withdrawn :pending',
            ],
            [
                'Consent for exam messages (exam_messages) with text version and time; linked channels (Telegram, Viber, phone)',
                'Exam notifications and reminders',
                'Consent',
                'Until withdrawn; message log :msg_months months; channel linking codes :code_months month',
            ],
            [
                'Demo-test account: e-mail, password (hashed), demo test answers, optional marketing consent, record of acceptance of the terms (version and time)',
                'Free demo test and access to the result',
                'Performance of a contract; marketing only with consent :pending',
                'Until the account is deleted (/zahtjev-za-podatke/brisanje) :pending',
            ],
            [
                'School staff account: name, e-mail, roles, second factor (e-mail code, optional TOTP)',
                'Access to the school panel',
                'Performance of a contract with the school, legitimate interest (security)',
                'Duration of the contract; afterwards :pending',
            ],
            [
                'Access log (audit): who, what and when; no passwords or tokens',
                'Security and proof of access',
                'Legitimate interest, legal obligations :pending',
                'Append-only; period not defined in code :pending',
            ],
            [
                'Public school profile in the directory: name, city, municipality, address, phone, e-mail, website, categories; learner reviews and gallery of claimed profiles',
                'Public directory of driving schools',
                'Legitimate interest :pending',
                'Until correction or removal; a removal request is handled within :days days :pending',
            ],
            [
                'Account deletion/export requests (row without personal data)',
                'Proof the request was handled',
                'Legal obligation / legitimate interest :pending',
                ':request_months months',
            ],
        ],
    ],
    'sub' => [
        'hetzner' => [
            'name' => 'Hetzner Online GmbH',
            'purpose' => 'Server and database hosting',
            'data' => 'All application data',
            'location' => 'Germany or Finland (depends on the deployment region) [VERIFY location]',
        ],
        'cloudflare' => [
            'name' => 'Cloudflare, Inc.',
            'purpose' => 'DNS, proxy and traffic protection',
            'data' => 'IP address, technical traffic data',
            'location' => 'Global network, USA [VERIFY location]',
        ],
        'brevo' => [
            'name' => 'Brevo (Sendinblue SAS)',
            'purpose' => 'E-mail delivery (sign-in codes, notifications)',
            'data' => 'E-mail address, message content',
            'location' => 'France, EU [VERIFY location]',
        ],
        'resend' => [
            'name' => 'Resend, Inc.',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'USA (EU region possible) [VERIFY location]',
        ],
        'mailjet' => [
            'name' => 'Mailjet (Sinch)',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'France, EU [VERIFY location]',
        ],
        'sendpulse' => [
            'name' => 'SendPulse',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'mailtrap' => [
            'name' => 'Mailtrap',
            'purpose' => 'E-mail delivery (production account)',
            'data' => 'E-mail address, message content',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'smtp_other' => [
            'name' => 'SMTP provider (configured in the environment)',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'Depends on the provider [VERIFY location]',
        ],
        'telegram' => [
            'name' => 'Telegram Messenger',
            'purpose' => 'Messages through the Telegram bot (only with a linked account)',
            'data' => 'Telegram ID, message content',
            'location' => 'Several regions [VERIFY location]',
        ],
        'viber' => [
            'name' => 'Viber Media S.à r.l. (Rakuten)',
            'purpose' => 'Messages through the Viber account (only with a linked account)',
            'data' => 'Viber ID, message content',
            'location' => 'Luxembourg, Japan [VERIFY location]',
        ],
        'infobip' => [
            'name' => 'Infobip',
            'purpose' => 'SMS messages',
            'data' => 'Phone number, message text',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'fiscal_fbi' => [
            'name' => 'Tax Administration of FBiH (fiscalisation)',
            'purpose' => 'Fiscal receipts (received by law; the school sends them through a local fiscal device or an authorised servicer)',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'BiH',
        ],
        'fiscal_rs' => [
            'name' => 'Tax Administration of Republika Srpska (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'BiH',
        ],
        'fiscal_serbia' => [
            'name' => 'Tax Administration of Serbia (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'Serbia',
        ],
        'fiscal_mk' => [
            'name' => 'Public Revenue Office of North Macedonia (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'North Macedonia',
        ],
        'monri' => [
            'name' => 'Monri Payments',
            'purpose' => 'Card payments of tuition (only if the school enabled online payment)',
            'data' => 'Amount, order reference, payment details entered by the payer',
            'location' => 'Not confirmed [VERIFY location]',
        ],
    ],
    'pages' => [
        'terms' => [
            'title' => 'Terms of use',
            'lead' => 'Terms for using the Vozačka platform (driving schools, learners, public directory, demo test). Working draft; clauses marked :pending are written and confirmed by a lawyer.',
            'sections' => [
                [
                    'h' => '1. Who we are and what we offer',
                    'p' => [
                        'The platform is published by :company (details on the Legal information page). Vozačka is software for driving schools (learner records, lessons, exams, invoices, driving simulator), a portal for learners and a public directory of driving schools.',
                        'The platform is not a driving school and does not issue licences: the school provides training and you sit the exam before the competent authority. The demo test and practice are study aids and do not guarantee an exam result.',
                    ],
                ],
                [
                    'h' => '2. Account and sign-in',
                    'p' => [
                        'The school opens learner and staff accounts. Staff sign in with a second factor (e-mail code, optionally TOTP). The demo test can be taken without an account; the result is unlocked by free registration with e-mail confirmation. Keep your credentials safe; you are responsible for activity on your account.',
                    ],
                ],
                [
                    'h' => '3. Driving schools (business users)',
                    'p' => [
                        'The school is the controller of its learners\' data and is responsible for lawful processing, keeping legally required records, informing learners, parental consent for minor learners and the accuracy of the data entered. The platform acts as processor in that relationship; see Data processing. :pending',
                    ],
                ],
                [
                    'h' => '4. Lessons and cancellation',
                    'p' => [
                        'Rules for driving lessons, cancellation and payment are set by the school. The platform only enables booking and record keeping.',
                    ],
                ],
                [
                    'h' => '5. Payments and invoices',
                    'p' => [
                        'Online payment exists only if the school enabled a payment provider; card payments are then processed through the provider in the sub-processor list. Refunds, instalments, consumer rights and fiscal receipts depend on the school and applicable law. :pending',
                    ],
                ],
                [
                    'h' => '6. Driving simulator',
                    'p' => [
                        'The simulator records driving results (points, violations, duration) and shows them to the learner and the school. A simulator result is not an official driving assessment. Simulator data is described in the Privacy policy.',
                    ],
                ],
                [
                    'h' => '7. Public directory and reviews',
                    'p' => [
                        'The directory contains publicly available business data of schools. A profile that the school has not claimed is marked as unconfirmed. A school can claim the profile or request correction or removal. You can report content (reviews, gallery) on the Report content page. Rules for public content and moderation await a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '8. Prohibited use',
                    'p' => [
                        'Unauthorised access, circumventing protections, entering other people\'s data without authority, impersonation, automated data harvesting and any use contrary to law are prohibited.',
                    ],
                ],
                [
                    'h' => '9. Minors',
                    'p' => [
                        'Conditions for minors using the platform and the required consent of a parent or guardian are determined with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '10. Prices and subscription for schools',
                    'p' => [
                        'Prices, trial period, cancellation and refunds for schools are set by contract or offer. :pending',
                    ],
                ],
                [
                    'h' => '11. Liability and limits',
                    'p' => [
                        'Limits of liability, service availability and responsibility for fiscal and other errors are settled by a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '12. Changes to the terms',
                    'p' => [
                        'We may change the terms; the current version is :version. We notify users of material changes. :pending',
                    ],
                ],
                [
                    'h' => '13. Governing law and jurisdiction',
                    'p' => [
                        'Governing law, competent court and consumer rules are determined with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '14. Contact',
                    'p' => [
                        'The publisher\'s details and contact are on the Legal information page.',
                    ],
                ],
            ],
        ],
        'privacy' => [
            'title' => 'Privacy policy',
            'lead' => 'How Vozačka processes personal data of learners, school staff and visitors. Working draft; clauses marked :pending are confirmed by a lawyer.',
            'sections' => [
                [
                    'h' => '1. Controller and processor',
                    'p' => [
                        'For learner data kept by a school (enrolment, lessons, exams, invoices, register book, simulator results), the driving school is the controller and :company is the processor acting on the school\'s instructions.',
                        'For staff accounts, security logs, subscription billing, the demo test, the public directory (unclaimed profiles) and the learner portal (account), :company is the controller. The role boundary for the portal and directory awaits a lawyer. :pending',
                        'Data protection contact: :email.',
                    ],
                ],
                [
                    'h' => '2. What data we process',
                    'p' => [
                        'The table lists categories, purpose, legal basis and retention. Bases and periods are proposals; periods taken from the code are given as numbers, the rest awaits a lawyer.',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Purposes and legal bases',
                    'p' => [
                        'Purposes are keeping training records and delivering training, sign-in and security, lessons, exam notifications (with consent), billing, the public directory, the demo test and, with consent, marketing. The legal basis per purpose is in the table. :pending',
                        'As an assumption for the lawyer we name the new Law on Personal Data Protection of BiH (Official Gazette of BiH 12/25), aligned with the GDPR :verify. It is not confirmed whether it replaces the earlier law :pending',
                    ],
                ],
                [
                    'h' => '4. Special categories and sensitive data',
                    'p' => [
                        'The platform stores the learner\'s national ID (JMBG), date of birth and a medical-certificate file (data about fitness to drive). Whether and when a special regime applies to them is determined by a lawyer. :pending',
                        'When a learner account is deleted, the medical-certificate file is deleted and the national ID and date of birth are removed from the learner record.',
                    ],
                ],
                [
                    'h' => '5. Minor learners and parent view',
                    'p' => [
                        'A school may issue a parent or guardian a secret link (/roditelj/{token}) only for a minor learner (under 18 with a recorded date of birth), with a recorded consent (written on file or in person at the school). The link is read-only, needs no sign-in, is valid at most :guardian_days days (default :guardian_default_days) and ends on revocation, expiry or the learner reaching adulthood.',
                        'Optional deadline e-mails to the parent are sent only with a recorded e-mail address and consent, without naming the type of deadline.',
                        'The age of majority per country, the age threshold for information-society services (assumed 16 under Law 12/25 :verify), the legal basis for parent access and parental consent for a minor\'s account await a lawyer. :pending',
                        'Leaderboard and public content: minors do not take part in the leaderboard until the owner and a lawyer decide otherwise.',
                    ],
                ],
                [
                    'h' => '6. Driving simulator',
                    'p' => [
                        'The simulator sends a session result to the server: session ID, scenario, duration, points, violations (type, time, position on the road, points and a free-text note up to 200 characters) and whether the drive was passed. The note is free text and may contain personal data; schools should not enter any. Results are visible to the learner and their school; export and deletion of the account cover simulator data.',
                        'The leaderboard uses a pseudonym, only with explicit participation, and is shown only when there are at least :min_leaderboard participants (in a small group a pseudonym can be recognisable).',
                        'Whether the simulator sends drive recordings or telemetry off the device is not confirmed in this repository and must be checked before publication :pending :verify.',
                    ],
                ],
                [
                    'h' => '7. Exam messages and channels',
                    'p' => [
                        'Exam messages (exam_messages) are sent only with the learner\'s consent, with the text version and time recorded (the setting is on by default; whether that is acceptable as a service message or requires explicit consent awaits a lawyer :pending). Channels (e-mail, SMS, Viber, Telegram) are off until the school enables them and they are configured; Viber and Telegram require the learner to link the account. The message log is kept for :msg_months months.',
                    ],
                ],
                [
                    'h' => '8. Recipients and sub-processors',
                    'p' => [
                        'The list is generated from the services enabled and configured in this installation.',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '9. Transfers outside BiH',
                    'p' => [
                        'Some sub-processors operate outside BiH and the EEA. The transfer mechanism and conditions are set with a lawyer and attached to the processing agreement. :pending',
                    ],
                ],
                [
                    'h' => '10. Retention',
                    'p' => [
                        'Periods are given in the table in section 2. The retention period of the register book and training records is not confirmed; therefore register entries are not deleted on a learner\'s request until a lawyer confirms the period. :pending',
                    ],
                ],
                [
                    'h' => '11. Your rights',
                    'p' => [
                        'You have the right of access, rectification, erasure, restriction, portability and objection, and the right to withdraw consent.',
                        'A learner can export their data, request deletion (with a :grace-day withdrawal period), withdraw consent for messages and leave the leaderboard in the portal (Privacy). Without signing in: /zahtjev-za-podatke/izvoz and /zahtjev-za-podatke/brisanje (the confirmation link is valid :link_hours h and can be used once).',
                        'Send other requests through the Data request page or to :email. The internal response period is :days days :verify.',
                    ],
                ],
                [
                    'h' => '12. Automated decisions',
                    'p' => [
                        'The platform makes no automated decisions with legal effect. Exam-readiness and risk indicators are an aid to school staff, not a decision.',
                    ],
                ],
                [
                    'h' => '13. Public directory and unclaimed profiles',
                    'p' => [
                        'The directory of driving schools contains publicly available business data (name, address, phone, e-mail, website, categories). For profiles the school has not claimed, the data source and legal basis (legitimate interest) await a lawyer. :pending',
                        'Correction or removal: every unclaimed profile has a correction/removal link (/profil/{profile}/ukloni); an administrator reviews the request. You can also write to :email. Response period: :days days :verify. Report inappropriate content on the Report content page.',
                        'Directory reviews are given by learners of the school; published reviews are public. Author anonymity and moderation rules await a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '14. Cookies',
                    'p' => [
                        'We use only necessary and functional cookies; there are no analytics or marketing cookies. Details are in the Cookie policy.',
                    ],
                ],
                [
                    'h' => '15. Security',
                    'p' => [
                        'Measures include per-school data isolation at the database level (RLS), a second factor for staff, an immutable access log, hashed passwords and secret links, and limits on attempts. No measure guarantees complete security.',
                    ],
                ],
                [
                    'h' => '16. Complaint to the supervisory authority',
                    'p' => [
                        'You may lodge a complaint with the competent supervisory authority (Personal Data Protection Agency in BiH) :verify.',
                    ],
                ],
                [
                    'h' => '17. Changes and version',
                    'p' => [
                        'The current document version is :version. We notify users of material changes. :pending',
                    ],
                ],
            ],
        ],
        'cookies' => [
            'title' => 'Cookie policy',
            'lead' => 'Which cookies Vozačka uses. There is no analytics or marketing, so there is no consent banner.',
            'sections' => [
                [
                    'h' => '1. What we use',
                    'p' => [
                        'The table is generated from the application settings (session name and duration). The application uses neither browser local storage nor service workers.',
                    ],
                    'block' => 'cookies',
                ],
                [
                    'h' => '2. Analytics and marketing',
                    'p' => [
                        'We do not use analytics or marketing cookies and do not embed third-party tracking tools. This information is therefore enough, without a banner. If that changes, we will add a banner and consent log before introducing them. :pending',
                    ],
                ],
                [
                    'h' => '3. How to manage',
                    'p' => [
                        'Necessary cookies cannot be switched off without losing sign-in. You can clear cookies in your browser settings.',
                    ],
                ],
            ],
        ],
        'dpa' => [
            'title' => 'Data processing (processor)',
            'lead' => 'Public notice of the processing relationship: the driving school is the controller, :company is the processor. This is not a signed contract; a signed data processing agreement (DPA) can be requested at :email. Working draft.',
            'sections' => [
                [
                    'h' => '1. Subject, duration, nature and purpose',
                    'p' => [
                        'The platform processes the school\'s data about learners, staff and training to keep records, schedule, bill, run the simulator and communicate, for the term of the contract with the school. :pending',
                    ],
                ],
                [
                    'h' => '2. Types of data and categories of data subjects',
                    'p' => [
                        'Categories of data and persons are in the table (learners, minor learners and parents, school staff).',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Controller\'s instructions',
                    'p' => [
                        'The processor processes data only on the school\'s documented instructions and does not use it for its own purposes.',
                    ],
                ],
                [
                    'h' => '4. Confidentiality',
                    'p' => ['Staff with access are bound to confidentiality. :pending'],
                ],
                [
                    'h' => '5. Security measures',
                    'p' => [
                        'Per-school data isolation at the database level (RLS), roles and permissions, a second factor for staff, an immutable access log, hashed passwords, limits on attempts. The full description of measures awaits a lawyer and technical review. :pending',
                    ],
                ],
                [
                    'h' => '6. Sub-processors',
                    'p' => [
                        'The list below is generated from the services enabled in this installation. Schools are notified of changes and have a right to object. :pending',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '7. Transfers outside BiH',
                    'p' => [
                        'Conditions and the mechanism for transfers to sub-processors outside BiH and the EEA are set with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '8. Assistance to the controller',
                    'p' => [
                        'The processor assists the school with data subject requests, impact assessments and breaches. A learner can export or request deletion of their account data.',
                    ],
                ],
                [
                    'h' => '9. Personal data breach',
                    'p' => [
                        'The processor notifies the school of a breach without undue delay and in time for the controller to notify the supervisory authority within the legal deadline (assumed 72 h :verify). :pending',
                    ],
                ],
                [
                    'h' => '10. Audit and inspection',
                    'p' => [
                        'The school may request information necessary to demonstrate compliance. The audit procedure awaits a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '11. Return and deletion on termination',
                    'p' => [
                        'On termination, data is returned or deleted under the contract; periods and legal retention (register book, training records) await a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '12. Liability and governing law',
                    'p' => ['Awaiting a lawyer. :pending'],
                ],
            ],
        ],
        'imprint' => [
            'title' => 'Legal information',
            'lead' => 'Publisher details for the Vozačka platform. Values come from environment settings (LEGAL_COMPANY_*); unfilled fields show [POPUNITI] (to be filled).',
            'sections' => [
                [
                    'h' => 'Publisher',
                    'block' => 'company',
                ],
                [
                    'h' => 'Data protection supervisory authority',
                    'p' => ['Personal Data Protection Agency in BiH :verify. :pending'],
                ],
            ],
        ],
        'request' => [
            'title' => 'Data request',
            'lead' => 'Exercising your rights: access, rectification, erasure, objection. Requests go to the data protection contact.',
            'sections' => [
                [
                    'h' => 'Quick routes',
                    'ul' => [
                        'Export account data without signing in: /zahtjev-za-podatke/izvoz (confirmed by a link sent by e-mail).',
                        'Delete the account without signing in: /zahtjev-za-podatke/brisanje (confirmed by a link, withdrawal period :grace days).',
                        'Signed-in learner: portal, Privacy section (export, deletion, consent for messages).',
                        'School directory: correct or remove a profile with the link on the profile itself; report inappropriate content on the Report content page.',
                    ],
                ],
                [
                    'h' => 'Other requests',
                    'p' => [
                        'If your request concerns a record at a school, the school is the controller and may direct you to submit it to them; we will forward it when needed. Internal response period: :days days :verify. The request is sent by e-mail and is not stored in the database.',
                    ],
                    'block' => 'request_form',
                ],
            ],
        ],
    ],
];
