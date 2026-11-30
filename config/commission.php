<?php

return [
    'default_seller_rate' => (float) env('SELLER_COMMISSION_RATE', 10),
    'default_rider_rate_percent' => (float) env('RIDER_COMMISSION_RATE_PERCENT', 10),
];
