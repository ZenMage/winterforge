<?php
/**
 * Starting product catalogue.
 *
 * Once you save anything in /admin -> Products, the shop is read from
 * data/products.json instead and this file is no longer used.
 *
 * Fields:
 *   slug      short id, letters/numbers/dashes (used for the enquiry link)
 *   name      product name
 *   category  used for the filter buttons on the Shop page
 *   price     a number (e.g. 45) or null to show "Price on request"
 *   from      true to show "From $45" for items with size/finish options
 *   image     path from the site root, e.g. uploads/products/abc.jpg
 *   summary   one or two sentences
 *   featured  true to show on the home page (up to 3)
 *   visible   false to hide from the site without deleting
 */

if (!defined('WF_APP')) { http_response_code(403); exit; }

return [
    [
        'slug' => 'cheese-cutters', 'name' => 'Cheese Cutters', 'category' => 'Kitchen',
        'price' => null, 'from' => false, 'image' => 'assets/img/placeholder.jpg',
        'summary' => 'Hand-forged cheese cutters with twisted and scrolled handles. A kitchen tool and a conversation piece.',
        'featured' => false, 'visible' => true,
    ],
    [
        'slug' => 'knives', 'name' => 'Hand-Forged Knives', 'category' => 'Knives',
        'price' => null, 'from' => false, 'image' => 'assets/img/placeholder.jpg',
        'summary' => 'Kitchen, utility and outdoor knives, forged, ground and heat-treated by hand in the shop.',
        'featured' => false, 'visible' => true,
    ],
    [
        'slug' => 'fire-pokers', 'name' => 'Fire Pokers', 'category' => 'Hearth',
        'price' => null, 'from' => false, 'image' => 'assets/img/placeholder.jpg',
        'summary' => 'Twisted and scrolled fire pokers built for the woodstove, fireplace or campfire.',
        'featured' => false, 'visible' => true,
    ],
    [
        'slug' => 'forged-tools', 'name' => 'Forged Tools', 'category' => 'Tools',
        'price' => null, 'from' => false, 'image' => 'assets/img/products/tools.jpg',
        'summary' => 'Hand-forged tools for the shop, garden and forge: tongs, punches, chisels and more.',
        'featured' => true, 'visible' => true,
    ],
    [
        'slug' => 'wall-hooks', 'name' => 'Scroll Wall Hooks', 'category' => 'Home',
        'price' => null, 'from' => false, 'image' => 'assets/img/products/hooks.jpg',
        'summary' => 'Hand-forged coat and utility hooks with scrolled ends. Sold singly or as matched sets.',
        'featured' => true, 'visible' => true,
    ],
    [
        'slug' => 'fireplace-tools', 'name' => 'Fireplace Tool Sets', 'category' => 'Hearth',
        'price' => null, 'from' => false, 'image' => 'assets/img/products/fireplace.jpg',
        'summary' => 'Poker, shovel, brush and stand, forged to last as long as the hearth.',
        'featured' => true, 'visible' => true,
    ],
    [
        'slug' => 'door-hardware', 'name' => 'Door & Gate Hardware', 'category' => 'Hardware',
        'price' => null, 'from' => false, 'image' => 'assets/img/products/hardware.jpg',
        'summary' => 'Strap hinges, pulls, latches and brackets made to fit your door, gate or cabinet.',
        'featured' => false, 'visible' => true,
    ],
    [
        'slug' => 'kitchen-camp', 'name' => 'Kitchen & Camp Tools', 'category' => 'Kitchen',
        'price' => null, 'from' => false, 'image' => 'assets/img/placeholder.jpg',
        'summary' => 'Pot hooks, trivets, roasting forks and bottle openers for the kitchen or campfire.',
        'featured' => false, 'visible' => true,
    ],
    [
        'slug' => 'custom', 'name' => 'Custom Commission', 'category' => 'Custom',
        'price' => null, 'from' => false, 'image' => 'assets/img/products/custom.jpg',
        'summary' => 'Railings, signs, gifts, restoration pieces — if it can be forged, let’s talk.',
        'featured' => false, 'visible' => true,
    ],
];
