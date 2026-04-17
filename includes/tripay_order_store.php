<?php

function tripay_order_storage_dir(): string {
    $d = dirname(__DIR__) . '/data/tripay_orders';
    if (!is_dir($d)) {
        @mkdir($d, 0755, true);
    }
    return $d;
}

function tripay_order_safe_ref(string $merchantRef): string {
    return preg_replace('/[^a-zA-Z0-9_-]/', '', $merchantRef);
}

/**
 * @param array<string, mixed> $data
 */
function tripay_order_save(string $merchantRef, array $data): void {
    $safe = tripay_order_safe_ref($merchantRef);
    if ($safe === '') {
        return;
    }
    $path = tripay_order_storage_dir() . '/' . $safe . '.json';
    file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

/**
 * @return array<string, mixed>|null
 */
function tripay_order_load(string $merchantRef): ?array {
    $safe = tripay_order_safe_ref($merchantRef);
    if ($safe === '') {
        return null;
    }
    $path = tripay_order_storage_dir() . '/' . $safe . '.json';
    if (!is_file($path)) {
        return null;
    }
    $j = json_decode((string)file_get_contents($path), true);
    return is_array($j) ? $j : null;
}

function tripay_format_phone_customer(string $raw): string {
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '') {
        return '';
    }
    if (strpos($d, '62') === 0) {
        return '0' . substr($d, 2);
    }
    if (strpos($d, '8') === 0) {
        return '0' . $d;
    }
    if (strpos($d, '0') === 0) {
        return $d;
    }
    return $d;
}
