<?php
/**
 * Winterforge site settings.
 * Edit the values below — everything on the site reads from here.
 */

if (!defined('WF_APP')) { http_response_code(403); exit; }

return [
    // ---- Business identity ------------------------------------------------
    'business_name' => 'Winterforge',
    'tagline'       => 'Handcrafted Ironwork',
    'motto'         => 'Forged in Fire',
    'established'   => 2018,
    'owner_name'    => '',                       // e.g. 'John Smith' — shown on the About page if set
    'region'        => 'Ontario, Canada',        // shown publicly; keep general if you work from home
    'site_url'      => 'https://www.winterforge.com',

    // ---- Contact ----------------------------------------------------------
    // Where contact-form messages are delivered.
    'contact_to'    => 'info@winterforge.com',
    // "From" address for form emails. Must be a mailbox on YOUR domain or cPanel
    // mail servers (and Gmail) will reject/spam it. Create it in cPanel > Email Accounts.
    'mail_from'     => 'noreply@winterforge.com',
    'public_email'  => 'info@winterforge.com',   // shown on the site; '' to hide
    'phone'         => '',                       // e.g. '705-555-0123'; '' to hide

    // ---- Social (leave '' to hide) ---------------------------------------
    'instagram'     => '',
    'facebook'      => '',
    'etsy'          => '',

    // ---- Shop notes -------------------------------------------------------
    'currency'      => 'CAD',
    'shipping_note' => 'Shipping across Canada, or arrange local pickup in Ontario.',
    'tax_note'      => 'Prices in Canadian dollars. HST added where applicable.',
];
