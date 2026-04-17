<?php

/**
 * @return array<string, mixed>
 */
function payment_load_config(): array {
    $base = [
        'tripay' => [
            'api_key' => '',
            'private_key' => '',
            'merchant_code' => '',
            'production' => true,
        ],
        'watzap' => [
            'api_key' => '',
            'number_key' => '',
        ],
        /** Email teknis untuk request Tripay (wajib di API); bisa diganti di payment_config.local.php */
        'default_customer_email' => 'qurban@kolaboraksi.id',
    ];
    $localFile = dirname(__DIR__) . '/payment_config.local.php';
    if (is_file($localFile)) {
        $local = include $localFile;
        if (is_array($local)) {
            $base = array_replace_recursive($base, $local);
        }
    }
    return $base;
}

function payment_public_base_url(): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($dir === '/' || $dir === '') {
        $dir = '';
    }
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
