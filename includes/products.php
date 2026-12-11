<?php
/**
 * Shop catalogue.
 *
 * Add, remove or edit items here. Fields:
 *   slug      short id, letters/dashes only (used for the enquiry link)
 *   name      product name
 *   category  used for the filter buttons on the Shop page
 *   price     a number (e.g. 45 or 45.00) or null to show "Price on request"
 *   from      true to show "From $45" for items with size/finish options
 *   image     path under assets/img/ — replace with your own photos
 *   summary   one or two sentences
 *
 * NOTE: the photos below are cropped from the brand banner as placeholders.
 * Swap in real photos of your work (about 800x600, JPG) when you have them.
 */

if (!defined('WF_APP')) { http_response_code(403); exit; }

return [
    [
        'slug'     => 'wall-hooks',
        'name'     => 'Scroll Wall Hooks',
        'category' => 'Home',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/hooks.jpg',
        'summary'  => 'Hand-forged coat and utility hooks with scrolled ends. Sold singly or as matched sets.',
    ],
    [
        'slug'     => 'candle-holders',
        'name'     => 'Twisted Candle Holders',
        'category' => 'Home',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/candle.jpg',
        'summary'  => 'Basket-twist candlesticks finished in beeswax. Taper and pillar sizes.',
    ],
    [
        'slug'     => 'fireplace-tools',
        'name'     => 'Fireplace Tool Sets',
        'category' => 'Hearth',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/fireplace.jpg',
        'summary'  => 'Poker, shovel, brush and stand, forged to last as long as the hearth.',
    ],
    [
        'slug'     => 'door-hardware',
        'name'     => 'Door & Gate Hardware',
        'category' => 'Hardware',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/hardware.jpg',
        'summary'  => 'Strap hinges, pulls, latches and brackets made to fit your door, gate or cabinet.',
    ],
    [
        'slug'     => 'kitchen-hearth',
        'name'     => 'Kitchen & Camp Tools',
        'category' => 'Hearth',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/tools.jpg',
        'summary'  => 'Pot hooks, trivets, roasting forks and bottle openers for kitchen or campfire.',
    ],
    [
        'slug'     => 'custom',
        'name'     => 'Custom Commission',
        'category' => 'Custom',
        'price'    => null,
        'from'     => false,
        'image'    => 'products/custom.jpg',
        'summary'  => 'Railings, signs, gifts, restoration pieces — if it can be forged, let’s talk.',
    ],
];
