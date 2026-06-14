<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brokered session lifetime
    |--------------------------------------------------------------------------
    | How long a brokered punch-out session stays valid between the procurement
    | system's setup request and the storefront's checkout, in minutes.
    */

    'session_lifetime' => (int) env('PUNCHOUT_SESSION_LIFETIME', 120),

    /*
    |--------------------------------------------------------------------------
    | Defaults applied when a line item omits a value
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'oci_unit'          => 'EA',   // OCI NEW_ITEM-UNIT
        'peppol_unit_code'  => 'C62',  // UN/ECE rec 20 unit (each)
        'vat_code'          => 'S',    // UN/ECE 5305 standard rate
    ],

];
