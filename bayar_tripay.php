<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/includes/payment_load.php';
require_once __DIR__ . '/includes/tripay.php';
require_once __DIR__ . '/includes/tripay_order_store.php';

function rupiah_bayar(int $n): string {
    return 'Rp' . number_format($n, 0, ',', '.');
}

$allowedTripayMethods = [
    'QRIS2', 'QRIS', 'QRISC', 'BSIVA', 'BNIVA', 'BRIVA', 'BCAVA', 'MANDIRIVA',
    'PERMATAVA', 'CIMBVA', 'MUAMALATVA', 'OCBCVA', 'DANAMONVA', 'OTHERBANKVA',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>405</title></head><body><p>Gunakan formulir dari halaman detail qurban.</p></body></html>';
    exit;
}

$qurban_programs = require __DIR__ . '/includes/qurban_programs.php';
$config = payment_load_config();
$tCfg = $config['tripay'];
$defaultEmail = (string)($config['default_customer_email'] ?? 'qurban@kolaboraksi.id');

$programId = isset($_POST['program']) ? trim((string)$_POST['program']) : '';
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
if ($qty < 1) {
    $qty = 1;
}
if ($qty > 20) {
    $qty = 20;
}
$tripayMethod = isset($_POST['tripay_method']) ? trim((string)$_POST['tripay_method']) : '';
$fullName = isset($_POST['full_name']) ? trim((string)$_POST['full_name']) : '';
$phone = isset($_POST['phone']) ? trim((string)$_POST['phone']) : '';
$doa = isset($_POST['doa']) ? trim((string)$_POST['doa']) : '';

$error = '';
if ($programId === '' || !isset($qurban_programs[$programId])) {
    $error = 'Program tidak valid.';
} elseif (!in_array($tripayMethod, $allowedTripayMethods, true)) {
    $error = 'Metode pembayaran Tripay tidak valid.';
} elseif ($fullName === '' || mb_strlen($fullName) < 2) {
    $error = 'Nama lengkap wajib diisi (minimal 2 karakter).';
} elseif ($phone === '') {
    $error = 'Nomor HP wajib diisi.';
} elseif (!preg_match('/^[0-9]{8,15}$/', $phone)) {
    $error = 'Format nomor HP tidak valid (8–15 digit angka).';
} elseif ($phone[0] === '0') {
    $error = 'Nomor HP jangan diawali angka 0. Contoh: 812345678910';
} elseif (mb_strlen($doa) > 90) {
    $error = 'Doa maksimal 90 karakter.';
}

$pekurbanNames = [];
for ($i = 1; $i <= $qty; $i++) {
    $pekurbanNames[$i] = isset($_POST['nama_hewan_' . $i])
        ? mb_substr(trim((string)$_POST['nama_hewan_' . $i]), 0, 80)
        : '';
}
if ($error === '') {
    foreach ($pekurbanNames as $i => $nm) {
        if ($nm === '') {
            $error = 'Data nama pekurban tidak lengkap. Ulangi dari langkah awal.';
            break;
        }
    }
}

$program = $qurban_programs[$programId] ?? null;
$amount = $program ? $qty * (int)$program['price_int'] : 0;
if ($error === '' && $amount < 10000) {
    $error = 'Nominal terlalu kecil untuk Tripay (minimal biasanya Rp 10.000).';
}

if ($error !== '') {
    http_response_code(400);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran — Error</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 420px; margin: 40px auto; padding: 16px; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 8px; }
        a { color: #0b6b61; font-weight: 600; }
    </style>
</head>
<body>
    <p class="err"><?php echo htmlspecialchars($error); ?></p>
    <p><a href="javascript:history.back()">← Kembali</a></p>
</body>
</html>
    <?php
    exit;
}

$merchantRef = 'QB-' . date('Ymd') . '-' . bin2hex(random_bytes(5));

$baseUrl = payment_public_base_url();
$callbackUrl = $baseUrl . '/tripay_callback.php';
$returnUrl = $baseUrl . '/detail_qurban.php?' . http_build_query([
    'program' => $programId,
    'step' => 'biodata',
    'qty' => $qty,
    'tripay_return' => '1',
]);

$orderItems = [
    [
        'sku' => (string)$programId,
        'name' => (string)$program['title'] . ' × ' . $qty,
        'price' => $amount,
        'quantity' => 1,
    ],
];

$payload = [
    'method' => $tripayMethod,
    'merchant_ref' => $merchantRef,
    'amount' => $amount,
    'customer_name' => $fullName,
    'customer_email' => $defaultEmail,
    'customer_phone' => tripay_format_phone_customer($phone),
    'order_items' => $orderItems,
    'callback_url' => $callbackUrl,
    'return_url' => $returnUrl,
    'expired_time' => time() + (24 * 60 * 60),
];

$orderRecord = [
    'merchant_ref' => $merchantRef,
    'program_id' => $programId,
    'qty' => $qty,
    'amount' => $amount,
    'full_name' => $fullName,
    'phone_raw' => $phone,
    'doa' => $doa,
    'tripay_method' => $tripayMethod,
    'pekurban' => $pekurbanNames,
    'status' => 'pending',
    'created_at' => date('c'),
];
tripay_order_save($merchantRef, $orderRecord);

$result = tripay_create_transaction($tCfg, $payload);

if (!$result['success']) {
    tripay_order_save($merchantRef, array_merge($orderRecord, [
        'status' => 'tripay_error',
        'error' => $result['message'] ?? '',
        'raw' => $result['raw'] ?? '',
    ]));
    http_response_code(502);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran — Gagal</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 420px; margin: 40px auto; padding: 16px; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 8px; font-size: 14px; }
        pre { white-space: pre-wrap; font-size: 11px; background: #f4f4f5; padding: 8px; border-radius: 6px; }
        a { color: #0b6b61; font-weight: 600; }
    </style>
</head>
<body>
    <h1>Gagal membuat tagihan</h1>
    <p class="err"><?php echo htmlspecialchars($result['message'] ?? 'Error'); ?></p>
    <p>Pastikan <strong>API Key</strong>, <strong>Private Key</strong>, dan <strong>Kode Merchant</strong> di <code>payment_config.local.php</code> sudah benar (Tripay Member → Merchant).</p>
    <p><a href="javascript:history.back()">← Kembali</a></p>
</body>
</html>
    <?php
    exit;
}

$data = $result['data'] ?? [];
$checkoutUrl = isset($data['checkout_url']) ? (string)$data['checkout_url'] : '';
$payCode = isset($data['pay_code']) ? (string)$data['pay_code'] : '';
$reference = isset($data['reference']) ? (string)$data['reference'] : '';
$instructions = isset($data['instructions']) && is_array($data['instructions']) ? $data['instructions'] : [];

tripay_order_save($merchantRef, array_merge($orderRecord, [
    'status' => 'unpaid',
    'tripay_reference' => $reference,
    'checkout_url' => $checkoutUrl,
    'pay_code' => $payCode,
    'tripay_response' => $data,
]));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Qurban</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Poppins', sans-serif; background: #f3f6f8; color: #1a1a1a; padding: 16px; padding-bottom: 32px; }
        .wrap { max-width: 440px; margin: 0 auto; }
        h1 { font-size: 18px; color: #0b5f56; margin: 0 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8ed; border-radius: 12px; padding: 14px; margin-bottom: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.04); }
        .total { font-size: 20px; font-weight: 700; color: #0f7a6e; }
        .ref { font-size: 12px; color: #64748b; word-break: break-all; }
        .btn { display: block; width: 100%; text-align: center; padding: 14px; border-radius: 10px; background: #0b6b61; color: #fff; font-weight: 700; text-decoration: none; margin-top: 10px; }
        .btn:hover { opacity: .95; }
        .paycode { font-size: 18px; font-weight: 700; letter-spacing: 1px; color: #0b5f56; }
        .instr { font-size: 13px; color: #334155; line-height: 1.5; }
        .instr ol { margin: 8px 0 0; padding-left: 18px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Menunggu pembayaran</h1>
    <div class="card">
        <p>Total tagihan</p>
        <div class="total"><?php echo htmlspecialchars(rupiah_bayar($amount)); ?></div>
        <p class="ref">Ref: <?php echo htmlspecialchars($merchantRef); ?><?php if ($reference !== ''): ?> · Tripay: <?php echo htmlspecialchars($reference); ?><?php endif; ?></p>
    </div>
    <?php if ($checkoutUrl !== ''): ?>
        <a class="btn" href="<?php echo htmlspecialchars($checkoutUrl); ?>">Bayar sekarang (Tripay)</a>
    <?php endif; ?>
    <?php if ($payCode !== ''): ?>
        <div class="card">
            <p style="margin:0 0 6px;font-size:13px;color:#64748b">Kode bayar / VA</p>
            <div class="paycode"><?php echo htmlspecialchars($payCode); ?></div>
        </div>
    <?php endif; ?>
    <?php foreach ($instructions as $block): ?>
        <?php
        $title = isset($block['title']) ? (string)$block['title'] : '';
        $steps = isset($block['steps']) && is_array($block['steps']) ? $block['steps'] : [];
        ?>
        <?php if ($title !== '' || $steps !== []): ?>
        <div class="card instr">
            <?php if ($title !== ''): ?><strong><?php echo htmlspecialchars($title); ?></strong><?php endif; ?>
            <?php if ($steps !== []): ?>
                <ol>
                    <?php foreach ($steps as $st): ?>
                        <li><?php echo $st; ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="card instr">
        Setelah pembayaran berhasil, Anda akan mendapat notifikasi WhatsApp otomatis. Anda juga dapat kembali ke halaman detail kapan saja.
    </div>
    <?php
    $backQ = ['program' => $programId, 'step' => 'biodata', 'qty' => $qty];
    for ($bi = 1; $bi <= $qty; $bi++) {
        $backQ['nama_hewan_' . $bi] = $pekurbanNames[$bi] ?? '';
    }
    ?>
    <p style="text-align:center"><a href="detail_qurban.php?<?php echo htmlspecialchars(http_build_query($backQ), ENT_QUOTES, 'UTF-8'); ?>">← Kembali ke detail</a></p>
</div>
</body>
</html>
