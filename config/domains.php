<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Modular Domain & Subdomain Routing
    |--------------------------------------------------------------------------
    |
    | Leave each domain null locally to keep unified path-based routing at
    | /, /admin, /crm, and /portal. In production, set APP_*_DOMAIN in .env
    | to bind each domain module to its own subdomain automatically.
    |
    */

    'website' => env('APP_WEBSITE_DOMAIN'),
    'cms' => env('APP_CMS_DOMAIN'),
    'crm' => env('APP_CRM_DOMAIN'),
    'portal' => env('APP_PORTAL_DOMAIN'),

];
