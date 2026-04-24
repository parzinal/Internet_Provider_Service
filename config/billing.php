<?php

declare(strict_types=1);

return [
    'default_due_day' => (int) env('BILLING_DEFAULT_DUE_DAY', 15),
    'default_free_cable_meters' => (float) env('BILLING_FREE_CABLE_METERS', 50),
    'default_extra_meter_rate' => (float) env('BILLING_EXTRA_METER_RATE', 10),
    'default_cable_fee' => (float) env('BILLING_CABLE_FEE', 150),
    'default_internet_fee' => (float) env('BILLING_INTERNET_FEE', 250),
    'default_reactivation_percentage' => (float) env('REACTIVATION_PERCENTAGE', 10),
];
