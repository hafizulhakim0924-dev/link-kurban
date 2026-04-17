<?php

/**
 * Normalisasi ke format internasional 62xxxxxxxxxxx (tanpa +).
 */
function watzap_normalize_phone(string $raw): string {
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '') {
        return '';
    }
    if (strpos($d, '62') === 0) {
        return $d;
    }
    if (strpos($d, '0') === 0) {
        return '62' . substr($d, 1);
    }
    if (strpos($d, '8') === 0) {
        return '62' . $d;
    }
    return '62' . $d;
}

/**
 * Kirim pesan teks lewat Watzap WABA API.
 *
 * @param array{api_key?:string, number_key?:string} $cfg
 * @return array{ok:bool, message:string, http:int, raw:string}
 */
function watzap_send_text(array $cfg, string $phone62, string $message): array {
    $apiKey = (string)($cfg['api_key'] ?? '');
    $numberKey = (string)($cfg['number_key'] ?? '');
    if ($apiKey === '' || $numberKey === '') {
        return ['ok' => false, 'message' => 'Watzap: api_key / number_key kosong', 'http' => 0, 'raw' => ''];
    }

    $payload = [
        'api_key' => $apiKey,
        'number_key' => $numberKey,
        'phone_no' => $phone62,
        'message' => $message,
    ];

    $url = 'https://api.watzap.id/v1/waba_send_message';
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
        ],
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = (string)curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode($raw, true);
    $st = is_array($json) ? ($json['status'] ?? null) : null;
    $ok = is_array($json) && (
        $st === '200' || $st === 200
        || ($json['ack'] ?? '') === 'successfully'
        || !empty($json['success'])
    );
    if (!$ok && is_array($json) && isset($json['message'])) {
        return ['ok' => false, 'message' => (string)$json['message'], 'http' => $http, 'raw' => $raw];
    }
    if (!$ok) {
        return ['ok' => false, 'message' => 'Watzap: respons tidak dikenali', 'http' => $http, 'raw' => $raw];
    }
    return ['ok' => true, 'message' => 'OK', 'http' => $http, 'raw' => $raw];
}
