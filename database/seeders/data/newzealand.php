<?php

/*
 * Go New Zealand Tours catalogue base, used by CatalogSeeder: the three tour types and the 14 locations that have tours
 * on gonewzealandtours.com (the live site's /location/* pages are plain package lists with no text, so the destinations
 * carry names only). Everything else (packages, pages, posts, team, reviews) comes from `php artisan source:import`.
 */

return [
    // slug => [name, icon, summary (home card text, copied), inclusions (the card tick list, one per line)]
    'tour_types' => [
        'self-drive' => ['Self Drive', 'car',
            'For independent travelers, our self-drive tours are the ideal choice. Enjoy a personalized itinerary, your own rental car, and pre-booked accommodations for a seamless adventure.',
            "Rental Car\nFlexible Pace\n3–4 Star Hotels\nCurated Activities"],
        'chauffeur-driven' => ['Chauffeur Driven', 'steering',
            'For those who crave comfort and luxury, our chauffeur-driven tours provide a stress-free way to explore New Zealand. Sit back, relax, and let us take care of everything.',
            "Private Chauffeur\nIncluded Transfers\n3–4 Star Hotels\nCurated Activities"],
        'coach-tours' => ['Coach Tours', 'bus',
            'Perfect for those who prefer to unwind and let someone else take the wheel. Travel in comfort on modern, air-conditioned coaches, with professional drivers handling the details.',
            "Coach Travel\nTour Leader\n3–4 Star Hotels\nCurated Activities"],
    ],

    // slug => name (alphabetical order is how the site lists them)
    'destinations' => [
        'auckland' => 'Auckland', 'bay-of-islands' => 'Bay of Islands', 'bay-of-plenty' => 'Bay of Plenty', 'rotorua' => 'Rotorua',
        'waikato' => 'Waikato', 'hawkes-bay' => 'Hawke’s Bay', 'gisborne' => 'Gisborne', 'wellington' => 'Wellington',
        'picton' => 'Picton', 'kaikoura' => 'Kaikōura', 'christchurch' => 'Christchurch', 'canterbury' => 'Canterbury',
        'aoraki' => 'Aoraki', 'abel-tasman' => 'Abel Tasman',
    ],
];
