<?php
/**
 * Salin file ini menjadi payment_config.local.php dan isi credential.
 * Jangan commit payment_config.local.php ke repositori publik.
 */
return [
    'tripay' => [
        // Tripay Member > Merchant > API
        'api_key' => '',
        'private_key' => '',
        'merchant_code' => '',
        // true = production, false = sandbox
        'production' => true,
    ],
    'watzap' => [
        'api_key' => '',
        'number_key' => '',
    ],
];
