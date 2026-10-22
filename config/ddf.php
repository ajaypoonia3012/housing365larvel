<?php

return [
    /*
    |--------------------------------------------------------------------------
    | DDF® Module Feature Flags
    |--------------------------------------------------------------------------
    | All flags MUST default to false for pre-approval / pre-launch isolation.
    | Activating one flag must never silently activate others.
    */
    'enabled' => (bool) env('DDF_ENABLED', false),
    'publication_enabled' => (bool) env('DDF_PUBLICATION_ENABLED', false),
    'sync_enabled' => (bool) env('DDF_SYNC_ENABLED', false),
    'leads_enabled' => (bool) env('DDF_LEADS_ENABLED', false),
    'analytics_enabled' => (bool) env('DDF_ANALYTICS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | CREA DDF® API Endpoints & Credentials
    |--------------------------------------------------------------------------
    | Official CREA OData v4 / RESO Web API endpoints
    | Documentation: https://ddfapi-docs.realtor.ca/
    */
    'api_base_url' => env('DDF_API_BASE_URL', 'https://ddfapi.realtor.ca/odata/v1/'),
    'identity_url' => env('DDF_IDENTITY_URL', 'https://identity.crea.ca/connect/token'),
    'client_id' => env('DDF_CLIENT_ID', ''),
    'client_secret' => env('DDF_CLIENT_SECRET', ''),
    'scope' => env('DDF_SCOPE', 'DDFApi_Read'),

    /*
    |--------------------------------------------------------------------------
    | CREA Authorization & Compliance Configuration
    |--------------------------------------------------------------------------
    | Details of approved feed agreement (e.g. Real Estate Advertising Website)
    */
    'feed_type' => env('DDF_FEED_TYPE', 'National Shared Pool'),
    'brokerage_name' => env('DDF_DEFAULT_BROKERAGE_LABEL', 'Authorized DDF® Participant'),
    'rate_limit_per_minute' => (int) env('DDF_RATE_LIMIT_PER_MINUTE', 60),
    'request_timeout_seconds' => (int) env('DDF_REQUEST_TIMEOUT', 30),
    'connect_timeout_seconds' => (int) env('DDF_CONNECT_TIMEOUT', 10),
    'max_retries' => (int) env('DDF_MAX_RETRIES', 3),

    /*
    |--------------------------------------------------------------------------
    | Legal & Attribution Settings
    |--------------------------------------------------------------------------
    | Mandatory attribution strings required by CREA DDF® agreement
    */
    'attribution' => [
        'powered_by_text' => 'Powered by REALTOR.ca',
        'powered_by_url' => 'https://www.realtor.ca',
        'data_source_text' => 'Data provided by the Canadian Real Estate Association (CREA) Data Distribution Facility (DDF®).',
        'trademark_disclaimer' => 'The trademarks REALTOR®, REALTORS®, and the REALTOR® logo are controlled by The Canadian Real Estate Association (CREA) and identify real estate professionals who are members of CREA. The trademarks MLS®, Multiple Listing Service® and the associated logos are owned by CREA and identify the quality of services provided by real estate professionals who are members of CREA.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Internal Reconciliation Safety Thresholds
    |--------------------------------------------------------------------------
    | Internal safety guard (not an official CREA rule) to protect against
    | mass-unpublishing if an upstream feed response is truncated or partial.
    */
    'reconciliation' => [
        'min_records_for_anomaly_check' => (int) env('DDF_RECONCILE_MIN_RECORDS', 10),
        'max_allowed_drop_ratio' => (float) env('DDF_RECONCILE_MAX_DROP_RATIO', 0.50), // Abort if master set drops by >50%
    ],
];
