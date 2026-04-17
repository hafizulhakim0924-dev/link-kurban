<?php

/**
 * Signature transaksi tertutup (closed payment): merchant_code + merchant_ref + amount
 */
function tripay_signature_closed(string $merchantCode, string $merchantRef, int $amount, string $privateKey): string {
    return hash_hmac('sha256', $merchantCode . $merchantRef . $amount, $privateKey);
}

/**
 * @param array<string, mixed> $orderItems Tripay order_items (array of items)
 * @return array{success:bool, data?:array, message?:string, raw:string}
 */
function tripay_create_transaction(array $tripayCfg, array $payload): array {
    $apiKey = (string)($tripayCfg['api_key'] ?? '');
    $privateKey = (string)($tripayCfg['private_key'] ?? '');
    $merchantCode = (string)($tripayCfg['merchant_code'] ?? '');
    $production = !empty($tripayCfg['production']);
    $base = $production ? 'https://tripay.co.id/api' : 'https://tripay.co.id/api-sandbox';

    if ($apiKey === '' || $privateKey === '' || $merchantCode === '') {
        return ['success' => false, 'message' => 'Tripay: api_key, private_key, dan merchant_code wajib diisi di payment_config.local.php', 'raw' => ''];
    }

    $merchantRef = (string)$payload['merchant_ref'];
    $amount = (int)$payload['amount'];
    $payload['signature'] = tripay_signature_closed($merchantCode, $merchantRef, $amount, $privateKey);

    $url = $base . '/transaction/create';
    $body = http_build_query($payload);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_TIMEOUT => 60,
    ]);
    $raw = (string)curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err !== '') {
        return ['success' => false, 'message' => 'Tripay: ' . $err, 'raw' => $raw];
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        return ['success' => false, 'message' => 'Respons Tripay tidak valid.', 'raw' => $raw];
    }
    if (empty($json['success'])) {
        return ['success' => false, 'message' => (string)($json['message'] ?? 'Transaksi gagal'), 'raw' => $raw];
    }
    return ['success' => true, 'data' => $json['data'] ?? [], 'raw' => $raw];
}

/**
 * Verifikasi callback Tripay (body JSON mentah).
 */
function tripay_verify_callback_signature(string $rawJson, string $callbackSignature, string $privateKey): bool {
    $expected = hash_hmac('sha256', $rawJson, $privateKey);
    return hash_equals($expected, $callbackSignature);
}
