<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/**
 * Callback Tripay gabungan:
 * 1) Donasi (aplikasi lama): `tripay_config.php` + tabel `donations` / `payment_logs` / `campaigns`.
 * 2) Qurban KolaborAksi: file order di `data/tripay_orders/` + notifikasi Watzap.
 *
 * Private key: utamakan `TRIPAY_PRIVATE_KEY` dari `tripay_config.php` agar sama dengan app donasi.
 * Jika tidak ada, dipakai `payment_config.local.php` (mode qurban saja).
 */

if (is_file(__DIR__ . '/tripay_config.php')) {
    require_once __DIR__ . '/tripay_config.php';
}

require_once __DIR__ . '/includes/tripay.php';
require_once __DIR__ . '/includes/tripay_order_store.php';
require_once __DIR__ . '/includes/watzap.php';

$privateKey = '';
if (defined('TRIPAY_PRIVATE_KEY') && (string)constant('TRIPAY_PRIVATE_KEY') !== '') {
    $privateKey = (string)constant('TRIPAY_PRIVATE_KEY');
} else {
    require_once __DIR__ . '/includes/payment_load.php';
    $mergedPaymentCfg = payment_load_config();
    $privateKey = (string)($mergedPaymentCfg['tripay']['private_key'] ?? '');
}

$callbackSignature = isset($_SERVER['HTTP_X_CALLBACK_SIGNATURE']) ? (string)$_SERVER['HTTP_X_CALLBACK_SIGNATURE'] : '';
$json = file_get_contents('php://input');

file_put_contents(
    __DIR__ . '/callback_log.txt',
    date('Y-m-d H:i:s') . "\n"
    . 'Signature: ' . $callbackSignature . "\n"
    . 'Data: ' . $json . "\n\n",
    FILE_APPEND
);

if ($callbackSignature === '' || $json === '') {
    http_response_code(400);
    exit('Invalid request');
}

if ($privateKey === '') {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Tripay private key tidak dikonfigurasi']);
    exit;
}

if (!tripay_verify_callback_signature($json, $callbackSignature, $privateKey)) {
    http_response_code(403);
    exit('Invalid signature');
}

$data = json_decode($json, true);
if (!is_array($data)) {
    http_response_code(400);
    exit('Invalid JSON data');
}

$tripay_reference = isset($data['reference']) ? (string)$data['reference'] : '';
$merchant_ref = isset($data['merchant_ref']) ? (string)$data['merchant_ref'] : '';
$status = isset($data['status']) ? (string)$data['status'] : '';

// --- Aplikasi donasi (callback lama) ---
$donationHandled = false;
if (function_exists('getDBConnection')) {
    $conn = getDBConnection();
    if ($conn instanceof mysqli) {
        $log_sql = 'INSERT INTO payment_logs (tripay_reference, event_type, status, payload) VALUES (?, ?, ?, ?)';
        $log_stmt = $conn->prepare($log_sql);
        if ($log_stmt !== false) {
            $event_type = 'payment_status';
            $log_stmt->bind_param('ssss', $tripay_reference, $event_type, $status, $json);
            $log_stmt->execute();
            $log_stmt->close();
        }

        $sql = 'SELECT * FROM donations WHERE tripay_reference = ?';
        $stmt = $conn->prepare($sql);
        if ($stmt !== false) {
            $stmt->bind_param('s', $tripay_reference);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result !== false && $result->num_rows > 0) {
                $donation = $result->fetch_assoc();
                $donation_id = (int)$donation['id'];
                $campaign_id = (int)$donation['campaign_id'];
                $stmt->close();

                $new_status = '';
                $paid_at = null;

                switch ($status) {
                    case 'PAID':
                        $new_status = 'PAID';
                        $paid_at = date('Y-m-d H:i:s');

                        $update_campaign_sql = 'UPDATE campaigns SET donasi_terkumpul = donasi_terkumpul + ? WHERE id = ?';
                        $update_stmt = $conn->prepare($update_campaign_sql);
                        if ($update_stmt !== false) {
                            $donation_amount = (int)$donation['amount'];
                            $update_stmt->bind_param('ii', $donation_amount, $campaign_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                        break;
                    case 'EXPIRED':
                        $new_status = 'EXPIRED';
                        break;
                    case 'FAILED':
                        $new_status = 'FAILED';
                        break;
                    case 'UNPAID':
                    default:
                        $new_status = 'UNPAID';
                        break;
                }

                if ($new_status !== '') {
                    if ($paid_at !== null) {
                        $update_sql = 'UPDATE donations SET status = ?, paid_at = ? WHERE id = ?';
                        $update_stmt = $conn->prepare($update_sql);
                        if ($update_stmt !== false) {
                            $update_stmt->bind_param('ssi', $new_status, $paid_at, $donation_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                    } else {
                        $update_sql = 'UPDATE donations SET status = ? WHERE id = ?';
                        $update_stmt = $conn->prepare($update_sql);
                        if ($update_stmt !== false) {
                            $update_stmt->bind_param('si', $new_status, $donation_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                    }
                }

                if ($new_status === 'PAID') {
                    // sendThankYouNotification($donation['donor_email'], $donation['donor_phone'], $donation);
                }

                $conn->close();
                $donationHandled = true;
            } else {
                $stmt->close();
                $conn->close();
            }
        } else {
            $conn->close();
        }
    }
}

if ($donationHandled) {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

// --- Qurban (merchant_ref / file order) ---
if ($merchant_ref === '') {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

$order = tripay_order_load($merchant_ref);
if ($order === null) {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

if (($order['status'] ?? '') === 'paid') {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

if ($status === 'PAID' && ($order['status'] ?? '') !== 'paid') {
    $order['status'] = 'paid';
    $order['paid_at'] = date('c');
    $order['callback_data'] = $data;
    tripay_order_save($merchant_ref, $order);

    if (!isset($mergedPaymentCfg)) {
        require_once __DIR__ . '/includes/payment_load.php';
        $mergedPaymentCfg = payment_load_config();
    }
    $wCfg = $mergedPaymentCfg['watzap'];
    $phone = (string)($order['phone_raw'] ?? '');
    $wa = watzap_normalize_phone($phone);
    $nama = (string)($order['full_name'] ?? '');
    $amount = (int)($order['amount'] ?? 0);
    $msg = "Assalamualaikum {$nama},\n\n"
        . 'Pembayaran qurban Anda *telah diterima* (Tripay).' . "\n"
        . 'Ref: ' . $merchant_ref . "\n"
        . 'Nominal: Rp' . number_format($amount, 0, ',', '.') . "\n\n"
        . 'Terima kasih. Tim KolaborAksi akan menghubungi Anda jika diperlukan.';

    if ($wa !== '') {
        watzap_send_text($wCfg, $wa, $msg);
    }
}

http_response_code(200);
echo json_encode(['success' => true]);
