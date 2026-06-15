<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Access Point
    |--------------------------------------------------------------------------
    | PunchoutFrog hands finished UBL documents to a certified PEPPOL Access
    | Point for transmission. The driver selects the implementation:
    |   - log:  LoggingAccessPoint  (stub — logs only, never transmits)
    |   - http: HttpAccessPoint     (template for a real provider's REST API)
    */

    'access_point' => [
        'driver'   => env('PEPPOL_AP_DRIVER', 'log'),
        'provider' => env('PEPPOL_AP_PROVIDER', 'stub'),
        'base_url' => env('PEPPOL_AP_BASE_URL'),
        'api_key'  => env('PEPPOL_AP_API_KEY'),
    ],

];
