<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Water Billing Rate
    |--------------------------------------------------------------------------
    | Amount charged per consumption unit on meter readings. Adjust per your
    | municipality's tariff structure. Kept as a config (not hard-coded) so
    | finance/water HODs can update it without a code deploy.
    */
    'rate' => env('METER_RATE_PER_UNIT', 2.50),

];
