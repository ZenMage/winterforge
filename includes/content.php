<?php
/**
 * Default page text. Edit these from /admin -> Page Text;
 * changes are saved in data/content.json and override what's here.
 *
 * type: 'line' = short text (single line breaks allowed)
 *       'text' = paragraphs (leave a blank line between paragraphs)
 */

if (!defined('WF_APP')) { http_response_code(403); exit; }

return [
    // ---- Home --------------------------------------------------------------
    'home_headline' => [
        'page' => 'Home', 'label' => 'Main headline', 'type' => 'line',
        'help' => 'Press Enter to choose where the line breaks.',
        'value' => "Iron, shaped by hand,\nmade to outlast the winter.",
    ],
    'home_lead' => [
        'page' => 'Home', 'label' => 'Intro paragraph', 'type' => 'text', 'help' => '',
        'value' => 'Every piece that leaves Winterforge is heated in the forge, worked on the anvil and finished by hand: cheese cutters, knives, fire pokers, tools, hooks, hardware and one-off commissions built to be used every day for generations.',
    ],
    'home_featured_intro' => [
        'page' => 'Home', 'label' => 'Featured ironwork intro', 'type' => 'text', 'help' => '',
        'value' => 'A few of the pieces regularly coming off the anvil. Each one is made to order, so no two are exactly alike.',
    ],
    'home_cta_title' => [
        'page' => 'Home', 'label' => 'Bottom banner heading', 'type' => 'line', 'help' => '',
        'value' => 'Have something in mind?',
    ],
    'home_cta_text' => [
        'page' => 'Home', 'label' => 'Bottom banner text', 'type' => 'text', 'help' => '',
        'value' => "Tell me what you're picturing — a cheese cutter for the cottage, a knife for the kitchen, a set of hooks for the mudroom — and I'll quote it.",
    ],

    // ---- Shop --------------------------------------------------------------
    'shop_intro' => [
        'page' => 'Shop', 'label' => 'Intro under the page title', 'type' => 'text', 'help' => '',
        'value' => "Made to order in small batches. Every piece is forged by hand, so expect honest hammer marks and slight differences — that's the point.",
    ],
    'shop_ordering' => [
        'page' => 'Shop', 'label' => 'How to order (box under the products)', 'type' => 'text',
        'help' => 'The tax and shipping notes from Settings are added after this.',
        'value' => "To order, send an enquiry with the piece, size and finish you'd like, and I'll confirm the price and timing.",
    ],

    // ---- Custom Work -------------------------------------------------------
    'custom_intro' => [
        'page' => 'Custom Work', 'label' => 'Intro under the page title', 'type' => 'text', 'help' => '',
        'value' => 'If you can picture it, it can probably be forged. Custom work is designed with you, sized to your space and made one piece at a time.',
    ],

    // ---- About -------------------------------------------------------------
    'about_tagline' => [
        'page' => 'About', 'label' => 'Line under the page title', 'type' => 'line', 'help' => '',
        'value' => 'Forged in Fire. Finished by hand. Built for Ontario winters.',
    ],
    'about_story' => [
        'page' => 'About', 'label' => 'Your story', 'type' => 'text',
        'help' => 'Leave a blank line between paragraphs. Tell people how you got into smithing and what you love to make.',
        'value' => "Winterforge lit its first fire in 2018 and has been turning bar stock into useful, lasting things ever since: cheese cutters, knives, fire pokers, tools and commissions for homes across Ontario.\n\nThe name says it all. When the snow is piled against the shop windows and the cold settles in, the forge is the warmest place around. That's when the best work happens.\n\nEverything here is made the traditional way: heated in the forge, worked on the anvil and finished by hand. No laser cutting, no mass production. Just iron, fire and time.",
    ],

    // ---- Contact -----------------------------------------------------------
    'contact_intro' => [
        'page' => 'Contact', 'label' => 'Intro beside the form', 'type' => 'text', 'help' => '',
        'value' => "Whether you're ordering from the shop, planning a custom piece or just have a question, send a note and I'll get back to you, usually within a couple of days. I'm often at the anvil.",
    ],
];
