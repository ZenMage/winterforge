<?php
/**
 * Site photos that can be replaced from /admin -> Site Photos.
 * 'default' is the built-in image; uploads are saved in data/images.json.
 */

if (!defined('WF_APP')) { http_response_code(403); exit; }

return [
    'hero' => [
        'label'   => 'Home page banner',
        'help'    => 'The big image at the top of the home page. Wide landscape photo, at least 2000 px wide.',
        'default' => 'assets/img/hero-banner.jpg',
        'max'     => 2400,
    ],
    'forge' => [
        'label'   => 'Forge photo',
        'help'    => 'Home page "From fire to finish" section, the About page header and the Custom Work banner.',
        'default' => 'assets/img/forge.jpg',
        'max'     => 1600,
    ],
    'anvil' => [
        'label'   => 'Anvil photo',
        'help'    => 'Background for the "Have something in mind?" banners and the Custom Work header.',
        'default' => 'assets/img/anvil.jpg',
        'max'     => 1600,
    ],
    'workshop' => [
        'label'   => 'Workbench photo',
        'help'    => 'Header background on the Shop and Contact pages.',
        'default' => 'assets/img/workshop-table.jpg',
        'max'     => 2000,
    ],
    'about' => [
        'label'   => 'About page photo',
        'help'    => 'Beside your story on the About page. A photo of you at the anvil works great here.',
        'default' => 'assets/img/winter-window.jpg',
        'max'     => 1400,
    ],
];
