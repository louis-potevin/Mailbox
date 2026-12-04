<?php

declare(strict_types=1);

/*
 * English seed content — the base and the fallback for every other language.
 * Keys match the ids in SeedData. Keep the structure; translate only the words.
 */

return [
    'folders' => [
        'projects' => 'Projects',
        'projects_sub' => 'Projects/Mailbox',
        'invoices' => 'Invoices',
        'trips' => 'Travel',
    ],

    'labels' => [
        'family' => 'Family',
        'work' => 'Work',
        'topay' => 'To pay',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'The Morning Courier',
            'subject' => 'Your Monday press review',
            'text' => "Hello,\n\nOn the agenda today: winter is arriving earlier than expected, a new museum opens in Bordeaux, and our tips for getting ready for the holidays.\n\nEnjoy the read!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Your e-ticket Paris → Angoulême',
            'text' => "Hello,\n\nHere is your e-ticket for the Paris Montparnasse → Angoulême journey.\nDeparture Friday 6 December at 5:52 PM, coach 12, seat 64.\n\nShow this ticket on board, on your phone or printed.\n\nHave a good trip!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Your November bill',
            'text' => "Hello,\n\nYour November bill for €9.99 is available.\nIt will be charged to your account on 5 December.\n\nThe Clear Mobile team",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'New sign-in on Linux',
            'text' => "We noticed a new sign-in to your account from Firefox on Linux, in France.\n\nIf this was you, you can ignore this message. If not, change your password right away.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Weekly digest: 3 pages updated',
            'text' => "Here is what happened in your workspace this week:\n\n- Product plan was edited by Hugo\n- Roadmap Q1 has 4 new comments\n- Meeting notes (Monday) was created",
        ],
        'librairie' => [
            'from' => 'The Central Bookshop',
            'subject' => 'Your order no. 48213 is ready',
            'text' => "Hello,\n\nYour order has arrived in store:\n- “The Art of Simplicity”, Dominique Loreau\n- “Clean Code”, Robert C. Martin\n\nYou can collect it Tuesday to Saturday, 10 AM to 7 PM.",
        ],
        'meteo' => [
            'from' => 'Angoulême Weather',
            'subject' => 'Yellow alert: strong wind',
            'text' => "Yellow wind alert in Charente from this evening at 8 PM.\nGusts expected up to 80 km/h. Take care on the road.",
        ],
        'banque' => [
            'from' => 'My Bank',
            'subject' => 'Your account statement is available',
            'text' => "Hello,\n\nYour account statement for November is available in your online space and attached.",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Dark mode done right: 7 lessons',
            'text' => 'This week: how to design a dark mode that is not just inverted colours, why contrast ratios matter, and a free icon set.',
        ],
        'photos' => [
            'from' => 'My Photos',
            'subject' => 'Your memories from a year ago',
            'text' => 'A year ago, you were in the mountains. Relive the moment with your photos from last 30 November.',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => 'Airline',
            'subject' => 'Booking confirmation – Lisbon',
            'text' => "Your flight to Lisbon is confirmed.\nOutbound: 14 February, 7:35 AM. Return: 18 February, 7:10 PM.\nBooking reference: QX7P2L.",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Offers',
            'subject' => 'You have WON a phone!!! Click fast',
            'text' => 'Congratulations! You have been selected. Click this link within 24h to claim your gift: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Security Service',
            'subject' => 'Your account will be suspended',
            'text' => 'We have detected unusual activity. Confirm your information within 48h to avoid the suspension of your account.',
        ],
        'oldforum' => [
            'from' => 'Old Forum',
            'subject' => 'We miss you!',
            'text' => 'It has been a while since you visited the forum. Here are the most popular topics of the week.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Quarterly report – final version',
            'text' => "Hi Bob,\n\nHere is the final version of the quarterly report, with the figures we talked about on Monday. The main changes are in the revenue section and in next year's forecast.\n\nCould you take a last look before Friday? If it's good for you, I'll send it to the board.\n\nThanks!\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Quarterly report – final version',
            'text' => "Thanks Alice, it's very clear.\n\nJust one note: on page 4, the third-quarter total doesn't match the table in the appendix. Could you check?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Quarterly report – final version',
            'text' => "Good catch, it was a rounding error in the appendix. It's fixed, I'll send it to the board tonight.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Dinner on Saturday?',
            'text' => "Hi there!\n\nWe were thinking of going to the little Italian place near the station on Saturday evening, around 8 PM. Are you free?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Design review notes',
            'text' => "Hi Camille,\n\nOverall the three-pane layout works well. A few notes:\n- the compact density is a bit tight on mobile;\n- labels would be clearer coloured in the list;\n- the “New message” button should stay visible when scrolling.\n\nShall we talk tomorrow?\nBob",
        ],
        'hike' => [
            'subject' => 'Photos from the hike',
            'text' => 'Here are the photos from the hike, the one from the summit is my favourite!',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Welcome to Mailbox',
            'text' => "Hello everyone,\n\nYour new mailbox is ready. You can choose your theme in Settings › Appearance, and the server keeps your messages fully private.\n\nIf you have any trouble, just reply to this message.\n\nThe administrator",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Notice to leave',
            'text' => "Dear Sir or Madam,\n\nI am writing to inform you of my intention to leave the flat…",
        ],
        'gifts' => [
            'subject' => 'Gift ideas',
            'text' => "For Léa's birthday, we could…",
        ],
    ],

    'compose' => [
        'subject' => 'Saturday',
        'text' => 'Hi Camille, Saturday at 8 is perfect. Shall I book for four?',
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'The Morning Courier',
            'image_alt' => 'Top story',
            'weather_label' => 'Weather',
            'weather_text' => 'Angoulême: 6°C, showers',
            'agenda_label' => "What's on",
            'agenda_text' => 'Christmas market from Saturday',
            'footer' => 'You receive this message because you are subscribed.',
            'unsubscribe' => 'Unsubscribe',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Dark mode done right',
            'cta' => 'Read the article',
        ],
    ],
];
