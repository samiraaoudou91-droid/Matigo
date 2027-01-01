<?php
return [
    'token_expiration_minutes' => (int) env('MATIGO_TOKEN_EXPIRATION_MINUTES', 480),
    'login_max_attempts' => (int) env('MATIGO_LOGIN_MAX_ATTEMPTS', 5),
    'login_decay_seconds' => (int) env('MATIGO_LOGIN_DECAY_SECONDS', 60),
    'login_account_max_attempts' => (int) env('MATIGO_LOGIN_ACCOUNT_MAX_ATTEMPTS', 10),
    'login_account_decay_seconds' => (int) env('MATIGO_LOGIN_ACCOUNT_DECAY_SECONDS', 300),
    'login_ip_max_attempts' => (int) env('MATIGO_LOGIN_IP_MAX_ATTEMPTS', 30),
    'login_ip_decay_seconds' => (int) env('MATIGO_LOGIN_IP_DECAY_SECONDS', 60),
    'stock_receipt_allowed_statuses' => array_values(array_filter(array_map('trim', explode(',', (string) env('MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES', ''))))),
    'stock_demand_allowed_statuses' => array_values(array_filter(array_map('trim', explode(',', (string) env('MATIGO_STOCK_DEMAND_ALLOWED_STATUSES', ''))))),
    'document_max_kb' => (int) env('MATIGO_DOCUMENT_MAX_KB', 10240),
    'document_disk' => env('MATIGO_DOCUMENT_DISK', 'local'),
];
