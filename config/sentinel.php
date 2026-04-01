<?php

return [
    'retention_days' => (int) env('SENTINEL_RETENTION_DAYS', 30),
    'threshold_per_hour' => 10,
];
