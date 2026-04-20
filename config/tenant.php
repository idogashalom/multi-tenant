<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Parent domain for subdomain routing
    |--------------------------------------------------------------------------
    |
    | When the request host is "{subdomain}.{parent_domain}", the subdomain
    | is resolved against the tenants.subdomain column.
    |
    */
    'parent_domain' => env('TENANT_PARENT_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Synthetic domain suffix for API-only tenants
    |--------------------------------------------------------------------------
    |
    | New tenants created via the mobile onboarding API receive a domain value
    | of "{subdomain}.{synthetic_domain}" so the central tenants.domain column
    | stays unique even when DNS is not configured yet.
    |
    */
    'synthetic_domain' => env('TENANT_SYNTHETIC_DOMAIN', 'povrate.local'),

];
