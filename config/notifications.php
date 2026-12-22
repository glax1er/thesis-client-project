<?php

return [
    'sms' => ['driver' => env('NOTIFY_SMS_DRIVER', 'log')],
    'week_warning' => ['day_offset' => 28, 'percent_threshold' => 75, 'min_counted_items' => 2],
];
