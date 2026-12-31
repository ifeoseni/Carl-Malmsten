<?php

/*
| Atmosphere photographs made with Gemini by "php artisan site:images". A slot shows only
| once its files exist. Carl's portrait is a real photograph and is never generated.
*/
$style = 'Natural landscape photography, soft low light, calm muted palette of forest green, warm bronze and ivory, realistic detail. Set in Kelowna, British Columbia, Canada: the Okanagan Valley with Okanagan Lake, dry grassy benches and ponderosa pines. No faces, no text, no signs, no logos, no watermarks.';

return [
    'dir' => 'images/scenes',

    'slots' => [
        'individual' => [
            'file' => 'individual-counselling-kelowna-lakeshore-path',
            'alt' => 'A quiet path beside a lake among pine trees',
            'prompt' => "A quiet gravel path following the shore of a calm Okanagan lake at early morning, ponderosa pines, hills across the water. $style",
        ],
        'couples' => [
            'file' => 'couples-counselling-kelowna-two-chairs-on-dock',
            'alt' => 'Two wooden chairs side by side on a dock facing a lake',
            'prompt' => "Two empty wooden Adirondack chairs side by side on a small dock facing Okanagan Lake at dusk, soft hills beyond. $style",
        ],
        'men' => [
            'file' => 'mens-counselling-kelowna-mountain-trail',
            'alt' => 'A walker seen from far behind on a trail above a forested valley',
            'prompt' => "A single walker seen small and from behind on a ridge trail above a forested Okanagan valley and lake, morning mist. $style",
        ],
        'about' => [
            'file' => 'about-counselling-kelowna-still-lake-morning',
            'alt' => 'Still water and pine branches on a lake at first light',
            'prompt' => "Still water of Okanagan Lake at first light, ponderosa pine branches framing one side, faint hills reflected, a sense of quiet and clarity. Main subject centred. $style",
        ],
        'fees' => [
            'file' => 'counselling-appointments-kelowna-footbridge-path',
            'alt' => 'A wooden boardwalk leading through grass toward a lake',
            'prompt' => "A simple wooden boardwalk leading through dry golden grass toward Okanagan Lake, inviting and open, soft morning light. Main subject centred. $style",
        ],
        'approach' => [
            'file' => 'functional-integrative-counselling-okanagan-valley',
            'alt' => 'Evening light across a lake valley and forested hills',
            'prompt' => "A wide view over an Okanagan valley with a long lake, forested and grassy hills in layers, evening light. $style",
        ],
    ],
];
