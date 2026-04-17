<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/payment_load.php';
require_once __DIR__ . '/includes/tripay.php';
require_once __DIR__ . '/includes/tripay_order_store.php';
require_once __DIR__ . '/includes/watzap.php';

$raw = file_get_contents('php://input');
$callbackSignature = isset($_SERVER['HTTP_X_CALLBACK_SIGNATURE']) ? (string)$_SERVER['HTTP_X_CALLBACK_SIGNATURE'] : '';

$config = payment_load_config();
$privateKey = (string)($config['tripay']['private_key'] ?? '');

if ($raw === '' || $privateKey === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!tripay_verify_callback_signature($raw, $callbackSignature, $privateKey)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

$merchantRef = isset($data['merchant_ref']) ? (string)$data['merchant_ref'] : '';
$status = isset($data['status']) ? (string)$data['status'] : '';

if ($merchantRef === '') {
    echo json_encode(['success' => true]);
    exit;
}

$order = tripay_order_load($merchantRef);
if ($order === null) {
    echo json_encode(['success' => true]);
    exit;
}

if (($order['status'] ?? '') === 'paid') {
    echo json_encode(['success' => true]);
    exit;
}

if ($status === 'PAID' && ($order['status'] ?? '') !== 'paid') {
    $order['status'] = 'paid';
    $order['paid_at'] = date('c');
    $order['callback_data'] = $data;
    tripay_order_save($merchantRef, $order);

    $wCfg = $config['watzap'];
    $phone = (string)($order['phone_raw'] ?? '');
    $wa = watzap_normalize_phone($phone);
    $nama = (string)($order['full_name'] ?? '');
    $amount = (int)($order['amount'] ?? 0);
    $msg = "Assalamualaikum {$nama},\n\n"
        . 'Pembayaran qurban Anda *telah diterima* (Tripay).' . "\n"
        . 'Ref: ' . $merchantRef . "\n"
        . 'Nominal: Rp' . number_format($amount, 0, ',', '.') . "\n\n"
        . 'Terima kasih. Tim KolaborAksi akan menghubungi Anda jika diperlukan.';

    if ($wa !== '') {
        watzap_send_text($wCfg, $wa, $msg);
    }
}

echo json_encode(['success' => true]);
